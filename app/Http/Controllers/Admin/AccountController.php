<?php

namespace App\Http\Controllers\Admin;


use App\Models\Account;
use App\Process\TgUserProcess;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Storage;
use Amp\CancelledException;
use Amp\TimeoutCancellation;
use Inertia\Inertia;

class AccountController extends BaseController
{
    public function index(Request $request)
    {
        $query = Account::orderBy('id', 'DESC');

        if ($account_id = $request->input('account_id')) {
            $query->where('account_id', $account_id);
        }

        $phone = $request->input('phone');
        if (!is_null($phone)) {
            $query->where('phone', 'like', "%{$phone}%");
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

        return Inertia::render('Account/Index', [
            'data' => $query->paginate(5),
        ]);
    }

    /**
     * get login qr code and check is login
     * @link https://docs.madelineproto.xyz/docs/LOGIN.html#qr-code-user
     */
    public function qrLogin(Request $request, Settings $settings)
    {
        $account_id = (int)$request->input('accountId', 0);

        $session_path = "telegram.session/user/{$account_id}";
        if ($request->input('new')) {
            stop_madeline_worker_force($account_id);
            Storage::disk('local')->deleteDirectory($session_path);
        }
        Storage::disk('local')->makeDirectory($session_path);

        $MadelineProto = new API(Storage::disk('local')->path($session_path), $settings);

        if ($MadelineProto->getAuthorization() !== API::NOT_LOGGED_IN) {
            $MadelineProto->logout();
        }
        try {
            $qr = $MadelineProto->qrLogin();
            if (isset($request->waitQrCodeOrLogin)) {
                $qr = $qr?->waitForLoginOrQrCodeExpiration(new TimeoutCancellation(30.0));
            }
        } catch (CancelledException) {
            $qr = $MadelineProto->qrLogin();
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 400,
                'msg' => $e->getMessage(),
            ]);
        }

        if ($qr) {
            return response()->json([
                'code' => 0,
                'msg' => 'ok',
                'data' => [
                    'logged_in' => false,
                    'qr' => [
                        'link' => $qr->link,
                        'expiry' => $qr->expiry,
                    ]
                ]
            ]);
        } else {
            return response()->json([
                'code' => 0,
                'msg' => 'ok',
                'data' => [
                    'logged_in' => true,
                    'needs_2fa' => $MadelineProto->getAuthorization() === API::WAITING_PASSWORD
                ]
            ]);
        }
    }


    /**
     * get login qr code and check is login
     * @link https://docs.madelineproto.xyz/docs/LOGIN.html#qr-code-user
     */
    public function logout(Request $request)
    {
        $account_id = (int)$request->input('accountId', 0);
        $MadelineProto = build_user_api($account_id);
        $MadelineProto->logout();
        stop_madeline_worker($account_id);
        TgUserProcess::stop($account_id);
        return response()->json([
            'code' => 0,
            'msg' => 'ok',
        ]);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function resetAccount(Request $request) {
        $account_id = (int)$request->input('accountId', 0);
        $session_path = "telegram.session/user/{$account_id}";
        stop_madeline_worker_force($account_id);
        try {
            Storage::disk('local')->deleteDirectory($session_path);
            TgUserProcess::remove($account_id);
        } catch (\Throwable $e) {

        }
        return response()->json([
            'code' => 0,
            'msg' => 'ok',
        ]);
    }

    /**
     * 二次验证
     * @param Request $request
     * @param Settings $settings
     * @throws \danog\MadelineProto\Exception
     */
    public function complete2falogin(Request $request, Settings $settings) {
        if (empty($request->password)) {
            return response()->json([
                'code' => 400,
                'msg' => 'password required',
                'data' => null
            ]);
        }
        $account_id = (int)$request->input('accountId', 0);
        $session_path = "telegram.session/user/{$account_id}";
        $MadelineProto = new API(Storage::disk('local')->path($session_path), $settings);

        try {
            $account = $MadelineProto->complete2falogin($request->password);
            return response()->json([
                'code' => 0,
                'msg' => 'ok',
                'data' => [
                    'logged_in' => true,
                    'account' => $account
                ]
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'code' => 400,
                'msg' => $e->getMessage(),
                'data' => null
            ]);
        }
    }

    /**
     * 入库当前登录账号的信息
     *
     * @param Request $request
     * @param Settings $settings
     * @return \Illuminate\Http\JsonResponse
     * @throws \danog\MadelineProto\Exception
     */
    public function info(Request $request, Settings $settings)
    {
        $account_id = (int)$request->input('account_id', 0);
        $session_path = "telegram.session/user/{$account_id}";
        Storage::disk('local')->makeDirectory($session_path);

        $MadelineProto = new API(Storage::disk('local')->path($session_path), $settings);
        $info = $MadelineProto->getSelf();

        if($info === false) {
            return response()->json([
                'code' => 1,
                'msg' => '登陆失败，无法获取登陆信息',
                'data' => null
            ]);
        }
        $account = Account::withTrashed()->where('account_id', $info['id'])->firstOrNew();
        if ($account_id != $info['id']) {
            // 移动session 目录
            $session_path_ac = "telegram.session/user/{$info['id']}";
            Storage::disk('local')->makeDirectory($session_path_ac);
            Storage::disk('local')->move($session_path, $session_path_ac);
        }
        if ($account_id == 0) {
            stop_madeline_worker_force(0);
        }

        $account->account_id = $info['id'];
        $account->phone = $info['phone'] ?? '';
        $account->first_name = $info['first_name'] ?? '';
        $account->username = $info['username'] ?? '';
        if ($account->save()) {

            if ($account->trashed()) {
                $account->restore();
            }

            return response()->json([
                'code' => 0,
                'msg' => '登陆成功',
                'data' => $info
            ]);
        } else {
            return response()->json([
                'code' => 1,
                'msg' => '登陆失败',
                'data' => null
            ]);
        }
    }

    /**
     * @param Request $request
     * @param Settings $settings
     * @return \Illuminate\Http\JsonResponse
     * @throws \danog\MadelineProto\Exception
     */
    public function isLogin(Request $request) {
        $account = Account::where('account_id', $request->account_id)->first();
        if (empty($account)) {
            return response()->json([
                'code' => 0,
                'msg' => 'Ok',
                'data' => false
            ]);
        }
        $MadelineProto = build_user_api($account->account_id);
        $is_login = $MadelineProto->getAuthorization() === API::LOGGED_IN;

        return response()->json([
            'code' => 0,
            'msg' => 'Ok',
            'data' => $is_login
        ]);
    }

    /**
     * save account information
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function save(Request $request)
    {
        $model = Account::where('id', $request->id)->first();
        if (empty($model)) {
            return response()->json([
                'code' => 1,
                'msg' => 'Account not found',
                'data' => null
            ]);
        }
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
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete($id) {
        $account = Account::find($id);
        try {
            TgUserProcess::remove($id);
        } catch (\Throwable $e) {

        }
        $session_path = "telegram.session/user/{$account->account_id}";
        stop_madeline_worker_force($id);
        try {
            Storage::disk('local')->deleteDirectory($session_path);
        } catch (\Throwable $e) {

        }

        $account->delete();
        return response()->json(['code' => 0, 'msg' => 'ok']);
    }
}
