<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class SignupController extends Controller
{
    public function create(Request $request)
    {
        return view('auth.register', ['localPreview' => $this->showsLocalCode($request)]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:255|unique:users',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);

        $registration = [
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ];

        return $this->sendCode($request, $registration);
    }

    public function code(Request $request)
    {
        $registration = $request->session()->get('registration');
        if (! $registration) {
            return redirect()->route('register');
        }

        $localPreview = $this->showsLocalCode($request);

        return response()->view('auth.code', [
            'email' => $registration['email'],
            'localPreview' => $localPreview,
            'localCode' => $localPreview ? $request->session()->get('local_signup_code') : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function resend(Request $request)
    {
        $registration = $request->session()->get('registration');
        if (! $registration) {
            return redirect()->route('register');
        }

        return $this->sendCode($request, $registration);
    }

    private function sendCode(Request $request, array $registration)
    {
        $lastRequest = $request->session()->get('signup_code_sent_at', 0);
        if (time() - $lastRequest < 45) {
            throw ValidationException::withMessages(['code' => 'Wait 45 seconds before requesting another code.']);
        }

        $localPreview = $this->showsLocalCode($request);
        $code = (string) random_int(100000, 999999);
        if (! $localPreview) {
            $mailer = config('mail.default');
            $transport = config('mail.mailers.'.$mailer.'.transport');
            if (in_array($transport, ['log', 'array', 'failover'], true)) {
                throw ValidationException::withMessages(['code' => 'Verification email is unavailable. Contact the Helpie team.']);
            }

            try {
                Mail::raw("Your Helpie sign-up code is {$code}. It expires in 10 minutes.", function ($mail) use ($registration) {
                    $mail->to($registration['email'])->subject('Your Helpie verification code');
                });
            } catch (\Exception $error) {
                report($error);

                throw ValidationException::withMessages(['code' => 'Helpie could not send the email. Try again in a moment.']);
            }
        }

        $registration['code'] = Hash::make($code);
        $registration['expires'] = now()->addMinutes(10)->timestamp;
        $registration['attempts'] = 0;
        $request->session()->put('registration', $registration);
        $request->session()->put('signup_code_sent_at', time());

        if ($localPreview) {
            return redirect()->route('register.code')->with('local_signup_code', $code);
        }

        return redirect()->route('register.code')->with('status', 'Verification code sent.');
    }

    private function showsLocalCode(Request $request): bool
    {
        return app()->isLocal()
            && config('helpie.local_otp_preview')
            && config('mail.default') === 'log'
            && in_array($request->getHost(), ['127.0.0.1', 'localhost', '[::1]'], true)
            && in_array($request->ip(), ['127.0.0.1', '::1'], true);
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);
        $registration = $request->session()->get('registration');
        if (! $registration) {
            return redirect()->route('register');
        }

        if ($registration['expires'] <= time() || $registration['attempts'] >= 5) {
            throw ValidationException::withMessages(['code' => 'This code expired or reached its attempt limit. Request a new code.']);
        }

        $request->session()->put('registration.attempts', $registration['attempts'] + 1);

        if (! Hash::check($request->input('code'), $registration['code'])) {
            throw ValidationException::withMessages(['code' => 'That code is incorrect. Check the six digits and try again.']);
        }

        $user = User::firstOrCreate(['email' => $registration['email']], [
            'name' => $registration['name'],
            'password' => $registration['password'],
            'email_verified_at' => now(),
        ]);

        $request->session()->forget(['registration', 'signup_code_sent_at', 'local_signup_code']);
        if (! $user->wasRecentlyCreated) {
            return redirect()->route('login')->with('status', 'An account already exists for this email. Sign in to continue.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('status', 'Welcome to Helpie!');
    }
}
