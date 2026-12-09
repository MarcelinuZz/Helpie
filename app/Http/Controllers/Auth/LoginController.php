<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Place;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    public function showLoginForm(Request $request)
    {
        if ($request->filled('place')) {
            $place = Place::where('status', 'approved')->find($request->integer('place'));
            if ($place) {
                $request->session()->put('url.intended', route('places.show', $place));
            }
        }

        return view('auth.login', ['chatPlace' => $request->integer('chat_place')]);
    }

    protected function authenticated(Request $request, User $user): ?RedirectResponse
    {
        $placeId = $request->integer('chat_place');
        if (!$placeId) {
            return null;
        }

        $place = Place::where('status', 'approved')->where('user_id', '!=', $user->id)->find($placeId);
        if (!$place) {
            return null;
        }

        $request->session()->forget('url.intended');

        return redirect()->route('chat.show', $place->startConversation($user));
    }

    protected function credentials(Request $request): array
    {
        return [
            'email' => strtolower((string) $request->input('email')),
            'password' => $request->input('password'),
        ];
    }
}
