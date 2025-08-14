<?php

namespace App\Http\Controllers\Admin;


use App\Models\Bot;
use App\Process\TgBotProcess;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class BotController extends BaseController
{
    public function index(Request $request)
    {
        $query = Bot::orderBy('id', 'DESC');

        if ($bot_id = $request->input('bot_id')) {
            $query->where('bot_id', $bot_id);
        }

        $first_name = $request->input('first_name');
        if (!is_null($first_name)) {
            $query->where('first_name', 'like', "%{$first_name}%");
        }

        $username = $request->input('username');
        if (!is_null($username)) {
            $query->where('username', 'like', "%{$username}%");
        }

        $status = $request->input('status');
        if (!is_null($status)) {
            $query->where('status', $status);
        }

        return Inertia::render('Bot/Index', [
            'data' => $query->paginate(5),
        ]);
    }


    /**
     * 当前bot的登陆状态
     * @param Request $request
     * @param Settings $settings
     * @return \Illuminate\Http\JsonResponse
     * @throws \danog\MadelineProto\Exception
     */
    public function isLogin(Request $request, Settings $settings)
    {
        $model = Bot::where('bot_id', $request->bot_id)->first();
        if (empty($model)) {
            return response()->json([
                'code' => 0,
                'msg' => 'Ok',
                'data' => false
            ]);
        }

        $MadelineProto = build_bot_api($model->bot_id);
        return response()->json([
            'code' => 0,
            'msg' => 'Ok',
            'data' => $MadelineProto->getSelf()
        ]);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * @throws \danog\MadelineProto\Exception
     */
    public function login(Request $request)
    {
        $model = Bot::where('bot_id', $request->bot_id)->first();
        $MadelineProto = build_bot_api($model->bot_id);
        $MadelineProto->botLogin($model->token);
        return response()->json([
            'code' => 0,
            'msg' => 'Ok',
            'data' => $MadelineProto->getSelf()
        ]);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * @throws \danog\MadelineProto\Exception
     */
    public function logout(Request $request)
    {
        $model = Bot::where('bot_id', $request->bot_id)->first();
        $MadelineProto = build_bot_api($model->bot_id);
        $MadelineProto->logout();
        return response()->json([
            'code' => 0,
            'msg' => 'Ok',
            'data' => null
        ]);
    }

    /**
     * save bot information
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function save(Request $request, Settings $settings)
    {
        $validator = Validator::make($request->all(), [
            'token' => [
                'required',
                Rule::unique('bot', 'token')->ignore($request->id ?? 0),
            ]
        ], [
            'required' => ':attribute 必填',
        ]);
        if ($validator->stopOnFirstFailure()->fails()) {
            return response()->json([
                'code' => 1,
                'msg' => $validator->errors()->first(),
                'data' => null
            ]);
        }

        list($bot_id, $_) = explode(":", $request->token);
        $id = (int)$request->input('id', 0);
        if ($id) {
            $model = Bot::find($request->id);
            if (empty($model)) {
                return response()->json([
                    'code' => 1,
                    'msg' => 'Bot not found',
                    'data' => null
                ]);
            }
        } else {
            $model = new Bot();
        }

        if (empty($model->id) || $request->token != $model->token) {
            $MadelineProto =  build_bot_api($model->bot_id);
            $MadelineProto->botLogin($request->token);
            $info = $MadelineProto->getSelf();
            $model->first_name = $info['first_name'] ?? '';
            $model->username = $info['username'] ?? '';
        }

        $model->token = $request->token;
        $model->bot_id = $bot_id;
        $model->status = (int)$request->status;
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
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetBot(Request $request) {
        $bot_id = (int)$request->input('botId', 0);
        $session_path = "telegram.session/bot/{$bot_id}";
        stop_madeline_worker_force($bot_id);
        try {
            Storage::disk('local')->deleteDirectory($session_path);
            TgBotProcess::remove($bot_id);
        } catch (\Throwable $e) {

        }
        return response()->json([
            'code' => 0,
            'msg' => 'ok',
        ]);
    }

    /**
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete($id) {
        $bot = Bot::find($id);
        try {
            TgBotProcess::remove($id);
        } catch (\Throwable $e) {

        }
        $session_path = "telegram.session/bot/{$bot->bot_id}";
        stop_madeline_worker_force($id);
        try {
            Storage::disk('local')->deleteDirectory($session_path);
        } catch (\Throwable $e) {
        }

        $bot->delete();
        return response()->json(['code' => 0, 'msg' => 'ok']);
    }
}
