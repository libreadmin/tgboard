<?php

namespace App\Http\Controllers\Admin;


use App\Models\BotSetting;
use App\Models\Task\GroupChatFileRecord;
use App\Models\Task\GroupMemberExport;
use App\Models\Task\GroupMessageExport;
use App\Process\GroupMemberExportTaskProcess;
use App\Process\GroupMessageExportTaskProcess;
use App\Process\TgBotProcess;
use App\Process\TgUserProcess;
use danog\MadelineProto\Exception;
use danog\MadelineProto\RemoteUrl;
use danog\MadelineProto\Settings;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Inertia\Inertia;
use Inertia\Response;

class DialogController extends BaseController
{
    /**
     * all chats for the bot
     *
     * @param $type
     * @param $id
     * @param Settings $settings
     * @return Response
     * @throws Exception
     */
    public function chats($type, $id)
    {
        if ($type == 'bot') {
            $MadelineProto = build_bot_api($id);
        } else {
            $MadelineProto = build_user_api($id);
        }
        $data = [];
        $dialogs = $MadelineProto->getDialogIds();
        foreach (array_slice($dialogs, 0, 100) as $pear) {
            try {
                $data[] = $MadelineProto->getInfo($pear);
            } catch (\Throwable $e) {

            }
        }

        $memberExport = GroupMemberExport::where('account_id', $id)->where('process_status', GroupMemberExport::STATUS_RUNNING)->first();
        $messageExport = GroupMessageExport::where('account_id', $id)->where('process_status', GroupMemberExport::STATUS_RUNNING)->first();

        return Inertia::render('Dialog/Chats', [
            'info' => $MadelineProto->getSelf() ?: [],
            'type' => $type,
            'id' => $id,
            'data' => $data,
            'total_chat' => count($dialogs),
            'active' => 'chats',
            'member_export' => $memberExport ? $memberExport->dialog_id : '',
            'message_export' => $messageExport ? $messageExport->dialog_id : '',
        ]);
    }

    /**
     * @param $type
     * @param $id
     * @param Settings $settings
     * @throws Exception
     */
    public function setting($type, $id)
    {
        if ($type == 'bot') {
            $madelineProto = build_bot_api($id);
        } else {
            $madelineProto = build_user_api($id);
        }

        $dialogs = $madelineProto->getDialogIds();
        return Inertia::render('Dialog/Setting', [
            'info' => $madelineProto->getSelf() ?: [],
            'type' => $type,
            'id' => $id,
            'active' => 'setting',
            'dialog_ids' => $dialogs,
            'total_chat' => count($dialogs),
            'data' => $type == 'bot' ? BotSetting::where('bot_id', $id)->get()->pluck('data', 'key') : null
        ]);
    }

    /**
     * @param $type
     * @param $id
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function saveSetting($type, $id, Request $request)
    {
        if ($type == 'bot') {
            $model = BotSetting::where('bot_id', $id)->where('key', $request->key)->firstOrNew();
            $model->bot_id = $id;
            $model->key = $request->key;
            $model->data = $request->data;
        } else {
            return response()->json([
                'code' => 1,
                'msg' => '保存失败',
                'data' => null
            ]);
        }

        if ($model->save()) {
            return response()->json([
                'code' => 0,
                'msg' => '保存成功',
                'data' => $model
            ]);
        } else {
            return response()->json([
                'code' => 1,
                'msg' => '保存失败',
                'data' => null
            ]);
        }
    }

    /**
     * @param $type
     * @param $id
     * @param $dialog_id
     * @return Response
     * @throws Exception
     * @throws BindingResolutionException
     */
    public function room($type, $id, $dialog_id)
    {
        $history = [];
        if ($type == 'bot') {
            $MadelineProto = build_bot_api($id);
        } else {
            $MadelineProto = build_user_api($id);
            $messages = $MadelineProto->messages->getHistory(peer: $dialog_id);
            foreach ($messages['users'] as $item) {
                $users[$item['id']] = $item;
            }
            foreach (array_reverse($messages['messages']) as $item) {
                if ($item['_'] == 'message') {
                    if (isset($item['from_id']) && isset($users[$item['from_id']])) {
                        $user = $users[$item['from_id']];
                        $msg = [
                            'account_id' => (int)$id,
                            'chat_id' => $item['peer_id'],
                            'sender_id' => $item['from_id'],
                            'sender_name' => $user['first_name'] ?? '',
                            'message' => $item['message'],
                            'date' => date("Y-m-d H:i:s", $item['date'])
                        ];

                    } else {
                        $msg = [
                            'account_id' => $id,
                            'chat_id' => $item['peer_id'],
                            'sender_id' => $item['from_id'] ?? '',
                            'sender_name' => '',
                            'message' => $item['message'],
                            'send_time' => date("Y-m-d H:i:s", $item['date'])
                        ];
                    }

                    $history[] = $msg;
                }
            }
        }

        return Inertia::render('Dialog/Room', [
            'type' => $type,
            'id' => $id,
            'dialog_id' => $dialog_id,
            'history' => $history,
            'account' => $MadelineProto->getSelf(),
            'room' => $MadelineProto->getInfo($dialog_id),
            'export_process' => GroupMessageExport::getStatus($id, $dialog_id),
            'export_member_process' => GroupMemberExport::getStatus($id, $dialog_id)
        ]);
    }

    /**
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function start($type, $id) {
        if ($type == 'bot') {
            $is_start = TgBotProcess::start($id);
        } else {
            $is_start = TgUserProcess::start($id);
        }
        return response()->json([
            'code' =>  $is_start ? 0 : 1,
            'msg' => $is_start ? "ok" : "failed",
            'data' => null
        ]);
    }

    /**
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function stop($type, $id) {
        if ($type == 'bot') {
            $is_stop = TgBotProcess::stop($id);
        } else {
            $is_stop = TgUserProcess::stop($id);

        }
        return response()->json([
            'code' =>  $is_stop ? 0 : 1,
            'msg' => $is_stop ? "ok" : "failed",
            'data' => null
        ]);
    }

    /**
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function isRunning($type, $id) {
        if ($type == 'bot') {
            $is_running = TgBotProcess::isRuning($id);
        } else {
            $is_running = TgUserProcess::isRuning($id);
        }
        return response()->json([
            'code' =>  $is_running ? 0 : 1,
            'msg' => $is_running ? "ok" : "failed",
            'data' => null
        ]);
    }

    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function sendMessage(Request $request, $type, $id)
    {
        if (empty($request->contact)) {
            return response()->json([
                'code' => 1,
                'msg' => 'contact required',
                'data' => null
            ]);
        }

        if (empty($request->body)) {
            return response()->json([
                'code' => 1,
                'msg' => 'body required',
                'data' => null
            ]);
        }

        if ($type == 'bot') {
            $MadelineProto = build_bot_api($id);
        } else {
            $MadelineProto = build_user_api($id);
        }
        try {
            switch ($request->input('type', '')) {
                case GroupChatFileRecord::MESSAGE_DOCUMENT:
                    $MadelineProto->sendDocument($request->contact, new RemoteUrl($request->body));
                    break;
                case GroupChatFileRecord::MESSAGE_AUDIO:
                    $MadelineProto->sendAudio($request->contact, new RemoteUrl($request->body));
                    break;
                case GroupChatFileRecord::MESSAGE_GIF:
                    $MadelineProto->sendGif($request->contact, new RemoteUrl($request->body));
                    break;
                case GroupChatFileRecord::MESSAGE_PHOTO:
                    $MadelineProto->sendPhoto($request->contact, new RemoteUrl($request->body));
                    break;
                case GroupChatFileRecord::MESSAGE_VIDEO:
                    $MadelineProto->sendVideo($request->contact, new RemoteUrl($request->body));
                    break;
                case GroupChatFileRecord::MESSAGE_STICKER:
                    $MadelineProto->sendSticker($request->contact, new RemoteUrl($request->body), mime($request->body));
                    break;
                default:
                    $MadelineProto->sendMessage($request->contact, $request->body);
            }

            return response()->json([
                'code' => 0,
                'msg' => 'ok',
                'data' => null
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 1,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }

    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @param $dialog_id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function inviteUsers(Request $request, $type, $id, $dialog_id)
    {
        if ($type == 'bot') {
            return response()->json([
                'code' => 1,
                'msg' => 'bot not support this method',
                'data' => null
            ]);
        }

        if (empty($request->peer)) {
            return response()->json([
                'code' => 1,
                'msg' => 'peer required',
                'data' => null
            ]);
        }

        try {
            $madelineProto = build_user_api($id);
            $res = $madelineProto->channels->inviteToChannel(channel: $dialog_id, users: [$request->peer]);

            if (empty($res['missing_invitees'])) {
                return response()->json([
                    'code' => 0,
                    'msg' => 'ok',
                    'data' => $res
                ]);
            } else {
                return response()->json([
                    'code' => 1,
                    'msg' => 'not permit',
                    'data' => $res
                ]);
            }
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 1,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }


    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function join(Request $request, $type, $id)
    {
        if ($type == 'bot') {
            return response()->json([
                'code' => 1,
                'msg' => 'bot not support this method',
                'data' => null
            ]);
        }

        if (empty($request->peer)) {
            return response()->json([
                'code' => 1,
                'msg' => 'peer required',
                'data' => null
            ]);
        }

        try {
            $madelineProto = build_user_api($id);
            $res = $madelineProto->channels->joinChannel(channel: $request->peer);
            return response()->json([
                'code' => 0,
                'msg' => 'ok',
                'data' => $res
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 1,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }

    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function exportMessage($type, $id, $dialog_id)
    {
        if ($type == 'bot') {
            return response()->json([
                'code' => 1,
                'msg' => 'bot not support this method',
                'data' => null
            ]);
        }

        if (GroupMessageExport::where('account_id', $id)
            ->where('process_status', GroupMessageExport::STATUS_RUNNING)->count()) {
            return response()->json([
                'code' => 1,
                'msg' => '有任务正在执行中',
                'data' => null
            ]);
        }

        $model = new GroupMessageExport();
        $model->account_id = $id;
        $model->dialog_id = $dialog_id;
        $model->save();
        try {
            GroupMessageExportTaskProcess::build($model->id)->run();
            $model->process_status = GroupMessageExport::STATUS_RUNNING;
            $model->save();
            return response()->json(['code' => 0, 'msg' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 0, 'msg' => '启动失败']);
        }
    }

    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function stopExportMessage($type, $id, $dialog_id)
    {
        if ($type == 'bot') {
            return response()->json([
                'code' => 1,
                'msg' => 'bot not support this method',
                'data' => null
            ]);
        }
        $model = GroupMessageExport::where('account_id', $id)
            ->where('dialog_id', $dialog_id)
            ->where('process_status', GroupMessageExport::STATUS_RUNNING)->first();

        if (empty($model)) {
            return response()->json(['code' => 0, 'msg' => 'ok']);
        }
        $model->process_status = GroupMessageExport::STATUS_EXIT;
        $model->save();
        try {
            GroupMessageExportTaskProcess::build($model->id)->stop();
            return response()->json(['code' => 0, 'msg' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 1, 'msg' => 'failed']);
        }
    }

     /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function checkExportProcess($type, $id, $dialog_id)
    {
        if ($type == 'bot') {
            return response()->json([
                'code' => 1,
                'msg' => 'bot not support this method',
                'data' => null
            ]);
        }

        return response()->json([
            'code' => 0,
            'msg' => 'ok',
            'data' => GroupMessageExport::getStatus($id, $dialog_id)
        ]);
    }


    /**
     * 启动导出用户成员功能
     * @param $type
     * @param $id
     * @param $dialog_id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function exportMembers($type, $id, $dialog_id) {
        if (GroupMemberExport::where('account_id', $id)
            ->where('process_status', GroupMemberExport::STATUS_RUNNING)->count()) {
            return response()->json([
                'code' => 1,
                'msg' => '有任务正在执行中',
                'data' => null
            ]);
        }

        if ($type == 'bot') {
            $madelineProto = build_bot_api($id);
        } else {
            $madelineProto = build_user_api($id);
        }
        $full_chat = $madelineProto->getFullInfo($dialog_id);
        if (!($full_chat['full']['can_view_participants'])) {
            return response()->json(['code' => 1, 'msg' => '不允许导出']);
        }

        $model = new GroupMemberExport();
        $model->account_id = $id;
        $model->dialog_id = $dialog_id;
        $model->save();
        try {
            GroupMemberExportTaskProcess::build($model->id)->run();
            $model->process_status = GroupMemberExport::STATUS_RUNNING;
            $model->save();
            return response()->json(['code' => 0, 'msg' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 0, 'msg' => '启动失败']);
        }
    }

    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function stopExportMembers($type, $id, $dialog_id)
    {
        if ($type == 'bot') {
            return response()->json([
                'code' => 1,
                'msg' => 'bot not support this method',
                'data' => null
            ]);
        }
        $model = GroupMemberExport::where('account_id', $id)
            ->where('dialog_id', $dialog_id)
            ->where('process_status', GroupMemberExport::STATUS_RUNNING)->first();

        if (empty($model)) {
            return response()->json(['code' => 0, 'msg' => 'ok']);
        }
        $model->process_status = GroupMemberExport::STATUS_EXIT;
        $model->save();
        try {
            GroupMemberExportTaskProcess::build($model->id)->stop();
            return response()->json(['code' => 0, 'msg' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 1, 'msg' => 'failed']);
        }
    }

    /**
     * @param Request $request
     * @param $type
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     * @throws BindingResolutionException
     * @throws Exception
     */
    public function checkExportMemberProcess(Request $request, $type, $id, $dialog_id)
    {
        return response()->json([
            'code' => 0,
            'msg' => 'ok',
            'data' => GroupMemberExport::getStatus($id, $dialog_id)
        ]);
    }
}
