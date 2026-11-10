<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function edit()
    {
        $operatorId = User::resolveOperatorId();
        $user = User::findOrFail($operatorId);

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $operatorId = User::resolveOperatorId();
        $user = User::findOrFail($operatorId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8|confirmed',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user->name = $validated['name'];
        $user->email = $validated['email'];

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar && file_exists(public_path($user->avatar))) {
                unlink(public_path($user->avatar));
            }
            $directory = public_path('images/avatars');
            File::ensureDirectoryExists($directory);
            $imageName = time().'_'.Str::random(8).'_'.$request->file('avatar')->getClientOriginalName();
            $request->file('avatar')->move($directory, $imageName);
            $user->avatar = 'images/avatars/'.$imageName;
        }

        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Profil pengguna berhasil diperbarui');
    }
}
