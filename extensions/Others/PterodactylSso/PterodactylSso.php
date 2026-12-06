<?php

namespace Paymenter\Extensions\Others\PterodactylSso;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;

#[ExtensionMeta(
    name: 'EterHost Pterodactyl 1-Click SSO',
    description: 'Login otomatis 1-klik dari EterHost Billing ke Pterodactyl Game Panel menggunakan token HMAC-SHA256 sekali pakai (60 detik) tanpa login ulang.',
    version: '1.0.0',
    author: 'EterVerse',
    url: 'https://billing.eterverse.my.id',
)]
class PterodactylSso extends Extension
{
    public const TOKEN_TTL_SECONDS = 60;

    public const MIN_SECRET_LENGTH = 32;

    public function getConfig($values = []): array
    {
        $enabled = self::isEnabled();
        $secretOk = strlen(self::sharedSecret()) >= self::MIN_SECRET_LENGTH;
        $panelUrl = self::panelBaseUrl();

        $badge = ($enabled && $secretOk)
            ? '<span style="color:#22c55e;font-weight:700">AKTIF (1-Klik SSO Siap)</span>'
            : '<span style="color:#f59e0b;font-weight:700">NONAKTIF (Set ETERHOST_PTERO_SSO_ENABLED=true &amp; ETERHOST_PTERO_SSO_SECRET minimal 32 karakter di .env)</span>';

        return [
            [
                'name' => 'sso_status',
                'type' => 'placeholder',
                'label' => new HtmlString(
                    '<div class="text-sm space-y-1">'
                    . '<div><strong>Status SSO:</strong> ' . $badge . '</div>'
                    . '<div><strong>Target Panel:</strong> <code>' . e($panelUrl) . '/auth/eterhost-sso</code></div>'
                    . '<div><strong>Masa Berlaku Token:</strong> <code>' . self::TOKEN_TTL_SECONDS . ' detik (sekali pakai, HMAC-SHA256)</code></div>'
                    . '<div class="text-xs opacity-75">Pastikan addon <code>pterodactyl-sso-addon</code> sudah dipasang di <code>/var/www/pterodactyl</code> dengan secret <code>ETERHOST_PTERO_SSO_SECRET</code> yang sama persis.</div>'
                    . '</div>'
                ),
            ],
        ];
    }

    public function boot(): void
    {
        include __DIR__ . '/routes.php';
    }

    /**
     * Redirect authenticated EterHost customer directly into Pterodactyl Panel via signed single-use SSO token.
     */
    public function login(Request $request): RedirectResponse
    {
        $panelBase = self::panelBaseUrl();

        if (!self::isReady()) {
            return redirect()->away($panelBase);
        }

        $user = Auth::user();
        if (!$user || empty($user->email)) {
            return redirect()->route('login');
        }

        $serverIdentifier = self::sanitizeServerIdentifier($request->query('server'));
        $token = self::createSignedToken(
            email: (string) $user->email,
            name: (string) ($user->name ?? ''),
            secret: self::sharedSecret(),
            serverIdentifier: $serverIdentifier,
            ttlSeconds: self::TOKEN_TTL_SECONDS,
        );

        $ssoUrl = $panelBase . '/auth/eterhost-sso?' . http_build_query([
            'payload' => $token['payload'],
            'sig' => $token['sig'],
        ]);

        return redirect()->away($ssoUrl)
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    /**
     * Create a base64url payload + HMAC-SHA256 signature with single-use nonce and strict expiry.
     *
     * @return array{payload: string, sig: string, data: array<string, mixed>}
     */
    public static function createSignedToken(
        string $email,
        string $name,
        string $secret,
        ?string $serverIdentifier = null,
        int $ttlSeconds = self::TOKEN_TTL_SECONDS,
        ?int $now = null,
    ): array {
        $issuedAt = $now ?? time();
        $cleanServer = self::sanitizeServerIdentifier($serverIdentifier);

        $data = [
            'email' => strtolower(trim($email)),
            'name' => trim($name),
            'nonce' => bin2hex(random_bytes(16)),
            'iat' => $issuedAt,
            'exp' => $issuedAt + max(15, min(120, $ttlSeconds)),
            'redirect' => $cleanServer !== null ? '/server/' . $cleanServer : '/',
        ];

        $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $payloadB64 = self::base64UrlEncode((string) $json);
        $sig = hash_hmac('sha256', $payloadB64, $secret);

        return [
            'payload' => $payloadB64,
            'sig' => $sig,
            'data' => $data,
        ];
    }

    /**
     * Verify HMAC-SHA256 signature, structure, expiry, and redirect safety.
     *
     * @return array<string, mixed>|null
     */
    public static function verifySignedToken(string $payloadB64, string $sig, string $secret, ?int $now = null): ?array
    {
        if (strlen($secret) < self::MIN_SECRET_LENGTH || $payloadB64 === '' || $sig === '') {
            return null;
        }

        $expected = hash_hmac('sha256', $payloadB64, $secret);
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $raw = self::base64UrlDecode($payloadB64);
        if ($raw === null) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        $current = $now ?? time();
        $email = isset($decoded['email']) ? strtolower(trim((string) $decoded['email'])) : '';
        $nonce = isset($decoded['nonce']) ? trim((string) $decoded['nonce']) : '';
        $exp = (int) ($decoded['exp'] ?? 0);
        $iat = (int) ($decoded['iat'] ?? 0);

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }

        if (strlen($nonce) < 16 || $exp < $current || $iat > $current + 30) {
            return null;
        }

        $redirect = (string) ($decoded['redirect'] ?? '/');
        if ($redirect !== '/' && !preg_match('#^/server/[a-zA-Z0-9_-]{4,32}$#', $redirect)) {
            $redirect = '/';
        }

        $decoded['email'] = $email;
        $decoded['nonce'] = $nonce;
        $decoded['redirect'] = $redirect;

        return $decoded;
    }

    public static function sanitizeServerIdentifier(?string $identifier): ?string
    {
        if ($identifier === null) {
            return null;
        }

        $trimmed = trim($identifier);
        if ($trimmed === '' || !preg_match('/^[a-zA-Z0-9_-]{4,32}$/', $trimmed)) {
            return null;
        }

        return $trimmed;
    }

    public static function isEnabled(): bool
    {
        return filter_var(env('ETERHOST_PTERO_SSO_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function sharedSecret(): string
    {
        return trim((string) env('ETERHOST_PTERO_SSO_SECRET', ''));
    }

    public static function isReady(): bool
    {
        return self::isEnabled() && strlen(self::sharedSecret()) >= self::MIN_SECRET_LENGTH;
    }

    public static function panelBaseUrl(): string
    {
        $fromEnv = trim((string) env('ETERHOST_PTERO_PANEL_URL', ''));
        if ($fromEnv !== '') {
            return rtrim($fromEnv, '/');
        }

        $fromTheme = function_exists('theme') ? trim((string) theme('panel_url', '')) : '';
        if ($fromTheme !== '') {
            return rtrim($fromTheme, '/');
        }

        return 'https://panel.eterverse.my.id';
    }

    /**
     * Resolve best Game Panel link for Blade views:
     * - Authenticated user + SSO active -> 1-click SSO route
     * - Otherwise -> standard Pterodactyl URL
     */
    public static function panelEntryUrl(?string $serverIdentifier = null): string
    {
        if (Auth::check() && self::isReady() && Route::has('extensions.others.pterodactyl-sso.login')) {
            $params = [];
            $cleanServer = self::sanitizeServerIdentifier($serverIdentifier);
            if ($cleanServer !== null) {
                $params['server'] = $cleanServer;
            }

            return route('extensions.others.pterodactyl-sso.login', $params);
        }

        $base = self::panelBaseUrl();
        $cleanServer = self::sanitizeServerIdentifier($serverIdentifier);

        return $cleanServer !== null ? $base . '/server/' . $cleanServer : $base;
    }

    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): ?string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
