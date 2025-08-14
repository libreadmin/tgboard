<?php

namespace App\Console\Commands\Telegram\Task;

use App\Models\Account;
use App\Models\Task\GroupChatFile;
use App\Models\Task\GroupInviteFile;
use App\Models\Task\GroupInviteFileRecord;
use danog\MadelineProto\API;
use danog\MadelineProto\Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * @usage php artisan telegram:task:group-invite {id}
 */
class GroupInviteTask extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:task:group-invite {id}';

    /**
     * The console command description.
     *
     * @link https://core.telegram.org/api/updates
     * @var string
     */
    protected $description = 'invite user to group';

    /**
     * Execute the console command.
     * @throws Exception
     */
    public function handle()
    {
        $id = $this->argument('id');
        $inviteChatFile = GroupInviteFile::find($id);
        $target_chat = $inviteChatFile->group;
        if (GroupInviteFileRecord::where('file_id', $inviteChatFile->id)->where('status', 0)->count() == 0) {
            $inviteChatFile->process_status = GroupInviteFile::STATUS_END;
            $inviteChatFile->save();
            return 0;
        }

        $inviteChatFile->process_id = getmypid();
        $inviteChatFile->process_status = GroupInviteFile::STATUS_RUNNING;
        $inviteChatFile->save();

        $start_time = microtime(true); // Start time

        $account_ids = $inviteChatFile->account_ids;
        $accounts = [];
        foreach ($inviteChatFile->account_ids as $v) {
            $account = Account::where('status', 1)->where('account_id', $v)->first();
            $api = build_user_api($account->account_id);
            if ($api->getAuthorization() === API::LOGGED_IN) {
                $accounts[$account->account_id] = $api;
            } else {
                $this->error(sprintf("account is not login: %s", $account->account_id));
                return 1;
            }
        }
        $inviteChatFile->start_time = now();
        $inviteChatFile->save();

        do {
            $current_hour = (int) date("G");
            if ($current_hour >= $inviteChatFile->start_hour && $current_hour <= $inviteChatFile->end_hour) {
                $items = GroupInviteFileRecord::where('file_id', $inviteChatFile->id)->where('status', 0)->limit(100)->get();
                foreach ($items as $item) {
                    if (empty($account_ids)) {
                        $item->error = "NO_VALID_ACCOUNT";
                        $inviteChatFile->process_status = GroupInviteFile::STATUS_EXIT;
                        $inviteChatFile->save();
                        return 0;
                    }
                    $account_id = $account_ids[$item->id % count($account_ids)];
                    $item->account_id = $account_id;
                    $this->info(sprintf("[%s] Inviting User %s To %s [task=%s]", date('Y-m-d H:i:s'), $item->invite_account, $target_chat, $id));
                    /* @var $api API */
                    $api = $accounts[$item->account_id];
                    try {
                        $res = $api->channels->inviteToChannel(channel: $inviteChatFile->group, users: [$item->invite_account]);
                        if (empty($res['missing_invitees'])) {
                            $item->status = 1;
                            $this->info(sprintf("[%s] Success Invite User %s", date('Y-m-d H:i:s'), $item->invite_account));
                        } else {
                            $item->status = 99;
                            $item->error = "MISSING_INVITEE";
                            $this->error(sprintf("[%s] Fail Invite User %s", date('Y-m-d H:i:s'), $item->invite_account));
                        }
                    } catch (\Throwable $e) {
                        $item->status = 99;
                        $item->error = $e->getMessage();
                        if ($item->error === 'PEER_FLOOD') {
                            $account_ids = array_diff($account_ids, [$item->account_id]);
                        }
                        $msg = sprintf('[%s] Fail Invite User [%s] To Group %s. Error: %s [task=%s]', date("Y-m-d H:i:s"), $item->invite_account, $target_chat, $e->getMessage(), $id);
                        Log::error($msg);
                        $this->error($msg);
                    }

                    $item->run_time = now();
                    $item->save();
                    sleep(rand(intval($inviteChatFile->interval_start), intval($inviteChatFile->interval_end)));
                }
            } else {
                // 未到执行时间，休眠10分钟
                sleep(600);
            }

            if(GroupInviteFileRecord::where('file_id', $inviteChatFile->id)->where('status', 0)->count() == 0) {
                break;
            }
        } while (true);

        $end_time = microtime(true);
        $inviteChatFile->end_time = now();
        $inviteChatFile->execute_time = $end_time - $start_time;
        $inviteChatFile->process_status = GroupInviteFile::STATUS_END;
        $inviteChatFile->save();
        $this->info('task finished');
        return 0;
    }
}
