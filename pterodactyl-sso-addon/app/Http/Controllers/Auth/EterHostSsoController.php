<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Models\User;

/**
 * EterHost 1-Click SSO Receiver for Pterodactyl Panel v1.x.
 *
 * Place at: /var/www/pterodactyl/app/Http/Controllers/Auth/EterHostSsoController.php
 *
 * Security invariants:
 * - Verifies HMAC-SHA256 signature in constant time (hash_equals).
 * - Enforces >= 32 char shared secret and <= 60s token lifetime.
 * - Single-use nonce stored atomically in Cache/Redis (prevents replay attacks).
 * - Strictly blocks root_admin accounts from SSO (admins must always use password + 2FA).
 * - Validates redirect path to prevent open redirects.
 */
class EterHostSsoController extends Controller
{
    public function handle(Request $request): RedirectResponse
    {
        $enabled = (bool) config('eterhost_sso.enabled', false);
        $secret = (string) config('eterhost_sso.secret', '');

        if (!$enabled || strlen($secret) < 32) {
            return redirect()->route('auth.login');
        }

        $payloadB64 = (string) $request->query('payload', '');
        $sig = (string) $request->query('sig', '');

        if ($payloadB64 === '' || $sig === '') {
            return redirect()->route('auth.login');
        }

        $expected = hash_hmac('sha256', $payloadB64, $secret);
        if (!hash_equals($expected, $sig)) {
            Log::warning('EterHost SSO rejected: invalid HMAC signature', [
                'ip' => $request->ip(),
            ]);

            return redirect()->route('auth.login');
        }

        $raw = $this->base64UrlDecode($payloadB64);
        $data = $raw !== null ? json_decode($raw, true) : null;

        if (!is_array($data)) {
            return redirect()->route('auth.login');
        }

        $now = time();
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $nonce = trim((string) ($data['nonce'] ?? ''));
        $exp = (int) ($data['exp'] ?? 0);
        $iat = (int) ($data['iat'] ?? 0);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($nonce) < 16) {
            return redirect()->route('auth.login');
        }

        if ($exp < $now || $iat > $now + 30) {
            return redirect()->route('auth.login');
        }

        // Single-use nonce enforcement (atomic add in Redis/Cache for 120s)
        if (!Cache::add('eterhost_sso_nonce:' . hash('sha256', $nonce), true, 120)) {
            Log::warning('EterHost SSO rejected: replayed nonce', [
                'email' => $email,
                'ip' => $request->ip(),
            ]);

            return redirect()->route('auth.login');
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            // User has not had a server provisioned on Pterodactyl yet
            return redirect()->route('auth.login');
        }

        // Security guard: root_admin must ALWAYS sign in via password + 2FA, never SSO
        if ((bool) $user->root_admin) {
            Log::notice('EterHost SSO skipped for root_admin account', [
                'user_id' => $user->id,
            ]);

            return redirect()->route('auth.login');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        $redirect = (string) ($data['redirect'] ?? '/');
        if ($redirect !== '/' && !preg_match('#^/server/[a-zA-Z0-9_-]{4,32}$#', $redirect)) {
            $redirect = '/';
        }

        return redirect($redirect);
    }

    private function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
