<?php

namespace App\Console\Commands\Telegram\Task;

use App\Models\Account;
use App\Models\Task\GroupChatFile;
use App\Models\Task\GroupChatFileRecord;
use danog\MadelineProto\API;
use danog\MadelineProto\Exception;
use danog\MadelineProto\RemoteUrl;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * @usage php artisan telegram:task:group-chat {id}
 */
class GroupChatTask extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:task:group-chat {id}';

    /**
     * The console command description.
     *
     * @link https://core.telegram.org/api/updates
     * @var string
     */
    protected $description = 'send message to chat';

    /**
     * Execute the console command.
     * @throws Exception
     */
    public function handle()
    {
        $id = $this->argument('id');
        $groupChatFile = GroupChatFile::find($id);

        if (GroupChatFileRecord::where('file_id', $groupChatFile->id)->where('is_send', 0)->count() == 0) {
            $groupChatFile->process_status = GroupChatFile::STATUS_END;
            $groupChatFile->save();
            return 0;
        }

        $target_chat = $groupChatFile->group;
        $groupChatFile->process_id = getmypid();
        $groupChatFile->process_status = GroupChatFile::STATUS_RUNNING;
        $groupChatFile->save();

        $start_time = microtime(true); // Start time
        $account_ids = $groupChatFile->account_ids;
        $accounts = [];
        foreach ($groupChatFile->account_ids as $v) {
            $account = Account::where('status', 1)->where('account_id', $v)->first();
            $api = build_user_api($account->account_id);
            if ($api->getAuthorization() === API::LOGGED_IN) {
                $accounts[$account->account_id] = $api;
            } else {
                $this->error(sprintf("account is not login: %s", $account->account_id));
                return 1;
            }
        }
        $groupChatFile->start_time = now();
        $groupChatFile->save();

        do {
            $current_hour = (int) date("G");
            if ($current_hour >= $groupChatFile->start_hour && $current_hour <= $groupChatFile->end_hour) {
                $items = GroupChatFileRecord::where('file_id', $groupChatFile->id)->where('is_send', 0)->limit(100)->get();
                foreach ($items as $item) {
                    if (empty($account_ids)) {
                        $item->error = "NO_VALID_ACCOUNT";
                        $groupChatFile->process_status = GroupChatFile::STATUS_EXIT;
                        $groupChatFile->save();
                        return 0;
                    }
                    $account_id = $account_ids[$item->id % count($account_ids)];
                    $item->account_id = $account_id;
                    /* @var $api API */
                    $api = $accounts[$item->account_id];
                    $this->info(sprintf("[%s] Send %s To %s [task=%s]", date('Y-m-d H:i:s'), $item->content, $target_chat, $id));
                    try {
                        switch ($item->message_type) {
                            case GroupChatFileRecord::MESSAGE_DOCUMENT:
                                $api->sendDocument($target_chat, new RemoteUrl($item->content));
                                break;
                            case GroupChatFileRecord::MESSAGE_AUDIO:
                                $api->sendAudio($target_chat, new RemoteUrl($item->content));
                                break;
                            case GroupChatFileRecord::MESSAGE_GIF:
                                $api->sendGif($target_chat, new RemoteUrl($item->content));
                                break;
                            case GroupChatFileRecord::MESSAGE_PHOTO:
                                $api->sendPhoto($target_chat, new RemoteUrl($item->content));
                                break;
                            case GroupChatFileRecord::MESSAGE_STICKER:
                                $api->sendSticker($target_chat, new RemoteUrl($item->content), mime($item->content));
                                break;
                            case GroupChatFileRecord::MESSAGE_VIDEO:
                                $api->sendVideo($target_chat, new RemoteUrl($item->content));
                                break;
                            default:
                                $api->messages->setTyping(action: ['_' => 'sendMessageTypingAction'], peer: $target_chat);
                                $length = strlen($item->content);
                                usleep(max(floor(($length / 3) * 1000), 3000));
                                $api->sendMessage($target_chat, $item->content);
                        }
                        $item->is_send = 1;
                    } catch (\Throwable $e) {
                        $item->is_send = 99;
                        $item->error = $e->getMessage();
                        if ($item->error === 'PEER_FLOOD') {
                            $account_ids = array_diff($account_ids, [$item->account_id]);
                        }
                        $msg = sprintf('[%s] Fail send [%s]. Error: %s [task=%s]', date("Y-m-d H:i:s"), $item->content, $e->getMessage(), $id);
                        Log::error($msg);
                        $this->error($msg);
                    }

                    $item->send_time = now();
                    $item->save();
                    sleep(rand(intval($groupChatFile->interval_start), intval($groupChatFile->interval_end)));
                }
            } else {
                // 未到执行时间，休眠10分钟
                sleep(600);
            }

            if(GroupChatFileRecord::where('file_id', $groupChatFile->id)->where('is_send', 0)->count() == 0) {
                break;
            }
        } while (true);

        $end_time = microtime(true);
        $groupChatFile->end_time = now();
        $groupChatFile->execute_time = $end_time - $start_time;
        $groupChatFile->process_status = GroupChatFile::STATUS_END;
        $groupChatFile->save();
        $this->info('task finished');
        return 0;
    }
}
