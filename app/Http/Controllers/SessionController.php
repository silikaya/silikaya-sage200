<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email|max:255', 'password' => 'required|string|max:255']);
        $credentials['email'] = strtolower($credentials['email']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }
        $request->session()->regenerate();

        return redirect()->route($request->user()->must_change_password ? 'account' : 'home');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => strtolower($request->string('email')->toString())]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:12|max:72|confirmed',
        ]);
        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|string|current_password',
            'password' => 'required|string|min:12|max:72|confirmed|different:current_password',
        ]);
        $user = $request->user();
        $user->password = $data['password'];
        $user->must_change_password = false;
        $user->save();
        $request->session()->regenerate();

        return back()->with('status', 'Password updated.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
