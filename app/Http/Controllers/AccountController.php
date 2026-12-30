<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function edit(Request $request)
    {
        return view('account.edit', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'bio' => ['nullable', 'string', 'max:280'],
            'avatar' => ['required', Rule::in(User::AVATARS)],
        ]);
        $data['avatar'] = 'images/avatars/'.$data['avatar'].'.svg';
        $user->update($data);

        return redirect()->route('account.edit')->with('status', 'Your profile is saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['current_password.current_password' => 'That is not your current password.']);

        $request->user()->update(['password' => $data['password']]); // hashed by the model cast

        return redirect()->route('account.edit')->with('status', 'Your password is changed.');
    }
}
