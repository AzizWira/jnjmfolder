<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function sendLink(Request $request)
    {
        $data = $request->validate(['email' => 'required|email:rfc|max:254']);
        $email = Str::lower(trim($data['email']));
        $token = Str::random(64);
        DB::table('login_links')->where('expires_at', '<', now())->delete();
        $id = DB::table('login_links')->insertGetId([
            'email' => $email, 'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addMinutes(15), 'created_at' => now(), 'updated_at' => now(),
        ]);
        try {
            Mail::send('emails.login', ['url' => route('auth.confirm', ['token' => $token])], function ($message) use ($email) {
                $message->to($email)->subject('Your little folder is waiting · JNJM Folder');
            });
        } catch (\Throwable $error) {
            DB::table('login_links')->where('id', $id)->delete();
            report($error);

            return back()->withErrors(['email' => 'The email could not be sent. Try again shortly or continue with Google.'])->withInput();
        }

        return back()->with('success', 'Your sign-in link has been sent. Check your inbox or spam folder; it is valid for 15 minutes.');
    }

    // The first GET only displays confirmation, so email link scanners cannot consume a login token.
    public function confirm(string $token)
    {
        $link = DB::table('login_links')->where('token_hash', hash('sha256', $token))
            ->whereNull('used_at')->where('expires_at', '>', now())->first();
        abort_unless($link, 410, 'This link has been used or has expired. Please request a new link.');

        return view('auth.confirm', compact('token'));
    }

    public function consume(Request $request, string $token)
    {
        $user = DB::transaction(function () use ($token) {
            $link = DB::table('login_links')->where('token_hash', hash('sha256', $token))->lockForUpdate()->first();
            abort_unless($link && ! $link->used_at && now()->lt($link->expires_at), 410, 'This link has been used or has expired.');
            $claimed = DB::table('login_links')->where('id', $link->id)->whereNull('used_at')->update(['used_at' => now()]);
            abort_unless($claimed, 410);
            $user = User::firstOrCreate(['email' => $link->email], [
                'name' => Str::before($link->email, '@'), 'password' => Hash::make(Str::random(64)),
            ]);
            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

            return $user;
        });
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended('/my-folder');
    }

    public function google()
    {
        return Socialite::driver('google')->scopes(['openid', 'email', 'profile'])->redirect();
    }

    public function callback(Request $request)
    {
        try {
            $google = Socialite::driver('google')->user();
            abort_unless(filter_var($google->user['email_verified'] ?? $google->user['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN), 403);
            $email = Str::lower($google->getEmail());
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $google->getName() ?: Str::before($email, '@'), 'password' => Hash::make(Str::random(64)),
            ]);
            abort_if($user->google_id && $user->google_id !== $google->getId(), 403);
            $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        } catch (\Throwable $error) {
            report($error);

            return redirect('/login')->withErrors(['google' => 'Google sign-in could not be completed. Try again or sign in by email.']);
        }
        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended('/my-folder');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
