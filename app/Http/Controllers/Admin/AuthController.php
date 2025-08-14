<?php

namespace App\Http\Controllers\Admin;


use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthController extends BaseController
{
    public function login()
    {
        return Inertia::render('Auth/Login');
    }


    public function noauth() {
        return Inertia::render('Auth/Noauth');
    }

    /**
     */
    public function doLogin(Request $request) {
        $credentials = $request->validate([
            'email' => ['required'],
            'password' => ['required'],
        ]);

        if (Auth::guard('admin')->attempt($credentials, $request->input('remember', false))) {
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard')->with('message', 'Login Success');
        } else {
            return redirect()->route('admin.login')->withErrors('Login Failed');
        }

    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout(Request $request) {
        Auth::guard('admin')->logout();
        return redirect()->route('admin.login')->with('message', 'Logout Success');
    }

}
