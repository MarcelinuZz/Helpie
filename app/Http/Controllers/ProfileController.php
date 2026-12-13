<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function avatar(string $filename): StreamedResponse
    {
        $disk = Storage::disk('public');
        $path = 'avatars/'.$filename;

        abort_unless($disk->fileExists($path), 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit(Request $request)
    {
        $user = $request->user()->load('place');

        return view('profile', compact('user'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'bio' => 'nullable|string|max:300',
            'avatar' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        $user = $request->user();
        $oldAvatar = $user->avatar;
        $user->name = $data['name'];
        $user->bio = $data['bio'] ?? null;
        if ($request->hasFile('avatar')) {
            $avatar = $request->file('avatar')->store('avatars', 'public');
            if (! $avatar) {
                throw new \RuntimeException('The profile photo could not be saved.');
            }
            $user->avatar = $avatar;
        }

        try {
            $user->save();
        } catch (\Throwable $error) {
            if ($user->avatar !== $oldAvatar) {
                Storage::disk('public')->delete($user->avatar);
            }
            throw $error;
        }

        if ($oldAvatar && $oldAvatar !== $user->avatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return redirect()->route('profile.edit')->with('status', 'Your profile was updated.');
    }
}
