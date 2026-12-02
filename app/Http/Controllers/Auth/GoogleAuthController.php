<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): RedirectResponse
    {
        $requested = $request->query('role');
        $role = in_array($requested, UserRole::selfAssignable(), true)
            ? $requested
            : UserRole::Tenant->value;

        $request->session()->put('oauth_role', $role);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            /** @var SocialiteUser $googleUser */
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth callback gagal', ['message' => $e->getMessage()]);

            return redirect()
                ->route('login')
                ->withErrors(['email' => 'Gagal masuk dengan Google. Silakan coba lagi.']);
        }

        $roleValue = $request->session()->pull('oauth_role', UserRole::Tenant->value);
        $role = in_array($roleValue, UserRole::selfAssignable(), true)
            ? UserRole::from($roleValue)
            : UserRole::Tenant;

        $googleId = (string) $googleUser->getId();
        $email = $googleUser->getEmail();

        $user = User::where('google_id', $googleId)->first();

        if (! $user && $email !== null) {
            $user = User::where('email', $email)->first();

            if ($user && ! $this->isGoogleEmailVerified($googleUser)) {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Email Google belum terverifikasi. Tidak bisa menautkan akun.']);
            }

            if ($user && $user->google_id !== null) {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Email ini sudah tertaut ke akun Google lain.']);
            }

            if ($user) {
                $user->forceFill([
                    'google_id' => $googleId,
                    'avatar_url' => $googleUser->getAvatar() ?? $user->avatar_url,
                ])->save();
            }
        }

        if (! $user) {
            if ($email === null) {
                return redirect()
                    ->route('login')
                    ->withErrors(['email' => 'Akun Google tidak mengirim alamat email. Silakan coba lagi.']);
            }

            $user = User::create([
                'name' => $googleUser->getName() ?? $googleUser->getNickname() ?? 'Pengguna Google',
                'email' => $email,
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
                'password' => null,
                'role' => $role,
                'phone' => null,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function isGoogleEmailVerified(SocialiteUser $user): bool
    {
        $raw = $user->getRaw();

        return (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? false);
    }
}
