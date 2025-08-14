<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\TwitterUser;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Inertia\Inertia;

class TwitterController extends BaseController
{
    public function index(Request $request)
    {
        $query = TwitterUser::orderBy('id', 'DESC');

        if ($twitter_id = $request->input('twitter_id')) {
            $query->where('twitter_id', $twitter_id);
        }

        $name = $request->input('name');
        if (!is_null($name)) {
            $query->where('name', 'like', "%{$name}%");
        }

        $nickname = $request->input('$username');
        if (!is_null($nickname)) {
            $query->where('$username', 'like', "%{$nickname}%");
        }

        return Inertia::render('Twitter/Index', [
            'data' => $query->paginate(5),
        ]);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function helloWorld(Request $request) {
        $twitter = TwitterUser::find($request->id);

        if (Carbon::parse($twitter->updated_at)->addSeconds($twitter->expires_in)->isPast()) {
            $twitterUser = \Laravel\Socialite\Facades\Socialite::driver('x')->refreshToken($twitter->refresh_token);
            $twitter->token = $twitterUser->token;
            $twitter->refresh_token = $twitterUser->refreshToken;
            $twitter->expires_in = $twitterUser->expiresIn;
            $twitter->save();
        }

        try {
            $resp = Http::withToken($twitter->token)
                ->post('https://api.x.com/2/tweets', [
                "text" => "Hello World"
            ])->json();
            if (isset($resp['status'])) {
                return response()->json(['code' => $resp['status'], 'msg' => $resp['detail']]);
            } else {
                return response()->json([
                    'code' => 0,
                    'msg' => '发送成功',
                    'data' => $resp['data']['id']
                ]);
            }
        } catch (\Exception $e) {
            return response()->json(['code' => 400, 'msg' => $e->getMessage()]);
        }
    }
}
