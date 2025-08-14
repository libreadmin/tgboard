<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return redirect(\route('admin.dashboard'));
});


Route::post('/', function (Request $request) {
    return response()->json($request->input());
})->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class);

Route::any('/broadcasting/auth', function (Request $request){
    $customer = Auth::guard('admin')->user();
    if (empty($customer)) {
        return response()->json([
            'code' => 401,
            'msg' => 'No Authentication',
            'auth' => '',
            'data' => [
                'id' => 0,
                'name' => ''
            ]
        ], 401);
    } else {
        $signature = "{$request->socket_id}:{$request->channel_name}";
        return response()->json([
            'code' => 0,
            'msg' => 'Success',
            'auth' => hash_hmac('sha256', $signature, env('REVERB_APP_SECRET')),
            'user_data' => [
                'id' => $customer->id,
                'name' => $customer->name
            ]
        ]);
    }
})->name('broadcasting.auth');


Route::get('/auth/x/redirect', function () {
    //scopes see @https://developer.x.com/en/docs/authentication/oauth-2-0/authorization-code
    return \Laravel\Socialite\Facades\Socialite::driver('x')
        ->scopes(['tweet.write', 'offline.access'])
        ->redirect();
})->name('auth.x');

Route::get('/auth/x/callback', function () {
    try {
        $user = \Laravel\Socialite\Facades\Socialite::driver('x')->user();
        \App\Models\TwitterUser::updateOrCreate([
            'twitter_id' => $user->id,
        ], [
            'name' => $user->name ?? '',
            'email' => $user->email ?? '',
            'nickname' => $user->nickname,
            'avatar' => $user->avatar ?? '',
            'token' => $user->token ?? '',
            'refresh_token' => $user->refreshToken ?? '',
            'expires_in' => $user->expiresIn ?? '',
        ]);
    } catch (\Exception $e) {

    }

    return redirect()->route('admin.twitter.index');
})->name('auth.x.callback');;
