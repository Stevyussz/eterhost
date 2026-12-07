<?php

namespace Tests\Feature;

use App\Enums\InvoiceTransactionStatus;
use App\Models\Currency;
use App\Models\Gateway;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\InvoiceTransaction;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Paymenter\Extensions\Gateways\MidtransCoreQris\MidtransCoreQris;
use Paymenter\Extensions\Others\EterHostAiHelper\EterHostAiHelper;
use Paymenter\Extensions\Others\PterodactylSso\PterodactylSso;
use Tests\TestCase;

class EterHostExtensionsTest extends TestCase
{
    use RefreshDatabase;

    private string $sandboxServerKey = 'SB-Mid-server-ETERHOST-TEST-KEY-999';

    protected function bootMidtransGateway(): Gateway
    {
        $gateway = Gateway::create([
            'name' => 'QRIS Midtrans',
            'extension' => 'MidtransCoreQris',
            'type' => 'gateway',
            'enabled' => true,
        ]);

        foreach ([
            'environment' => 'sandbox',
            'merchant_id' => 'G000000001',
            'client_key' => 'SB-Mid-client-TEST',
            'server_key' => $this->sandboxServerKey,
            'qris_acquirer' => 'gopay',
            'expiry_minutes' => '15',
        ] as $key => $val) {
            Setting::create([
                'key' => $key,
                'value' => $val,
                'settingable_id' => $gateway->id,
                'settingable_type' => Gateway::class,
                'encrypted' => $key === 'server_key',
            ]);
        }

        $instance = new MidtransCoreQris($gateway->settings()->pluck('value', 'key')->toArray());
        $instance->boot();
        Route::getRoutes()->refreshNameLookups();

        return $gateway;
    }

    protected function createIdrInvoice(float $amount = 25000): Invoice
    {
        Currency::firstOrCreate(
            ['code' => 'IDR'],
            ['name' => 'Indonesian Rupiah', 'prefix' => 'Rp ', 'suffix' => '', 'format' => '1.000,00']
        );

        $user = User::factory()->create();

        $invoice = Invoice::create([
            'user_id' => $user->id,
            'currency_code' => 'IDR',
            'status' => Invoice::STATUS_PENDING,
            'due_at' => now()->addDays(3),
        ]);

        InvoiceItem::create([
            'invoice_id' => $invoice->id,
            'description' => 'Minecraft Diamond 8GB (SG Node)',
            'price' => $amount,
            'quantity' => 1,
        ]);

        return $invoice->fresh(['items', 'user', 'currency']);
    }

    public function test_midtrans_sha512_signature_and_invoice_extraction(): void
    {
        $orderId = 'ETERHOST-INV-42-20261205120000';
        $statusCode = '200';
        $grossAmount = '25000.00';
        $validSig = hash('sha512', $orderId . $statusCode . $grossAmount . $this->sandboxServerKey);

        $this->assertTrue(MidtransCoreQris::verifySignature($orderId, $statusCode, $grossAmount, $this->sandboxServerKey, $validSig));
        $this->assertFalse(MidtransCoreQris::verifySignature($orderId, $statusCode, '99999.00', $this->sandboxServerKey, $validSig));
        $this->assertFalse(MidtransCoreQris::verifySignature($orderId, $statusCode, $grossAmount, 'wrong-key', $validSig));
        $this->assertFalse(MidtransCoreQris::verifySignature($orderId, $statusCode, $grossAmount, $this->sandboxServerKey, 'tampered'));

        $this->assertSame(42, MidtransCoreQris::extractInvoiceId($orderId));
        $this->assertSame(77, MidtransCoreQris::extractInvoiceId('CUSTOM-ORDER', '77'));
    }

    public function test_midtrans_pay_creates_and_caches_sandbox_qris_charge(): void
    {
        Cache::flush();
        config(['settings.theme' => 'eterhost']);
        \Qirolab\Theme\Theme::set('eterhost', 'default');
        $gateway = $this->bootMidtransGateway();
        $invoice = $this->createIdrInvoice(25000);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'txn-sandbox-qris-001',
                'order_id' => "ETERHOST-INV-{$invoice->id}-20261205120000",
                'gross_amount' => '25000.00',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'qr_string' => '00020101021226580016ID.CO.GOPAY.WWW01189360091430000000000215202612051200000303UME51440014ID.CO.QRIS.WWW0215ID10200000000000303UME5204581653033605405250005802ID5908ETERHOST6007JAKARTA6304ABCD',
                'expiry_time' => now('Asia/Jakarta')->addMinutes(15)->format('Y-m-d H:i:s'),
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/txn-sandbox-qris-001/qr-code',
                    ],
                ],
            ], 201),
        ]);

        $instance = new MidtransCoreQris($gateway->settings()->pluck('value', 'key')->toArray());

        $this->assertTrue($instance->canUseGateway(25000, 'IDR', 'invoice'));
        $this->assertFalse($instance->canUseGateway(25000, 'USD', 'invoice'));

        $view1 = $instance->pay($invoice, 25000);
        $this->assertStringContainsString('Rp 25.000', $view1->render());

        // Second call within TTL must reuse cached charge (only 1 HTTP request sent)
        $instance->pay($invoice, 25000);
        Http::assertSentCount(1);
    }

    public function test_midtrans_webhook_rejects_invalid_signature_and_handles_settlement_idempotently(): void
    {
        $this->bootMidtransGateway();
        $invoice = $this->createIdrInvoice(50000);

        $orderId = "ETERHOST-INV-{$invoice->id}-20261205123000";
        $statusCode = '200';
        $grossAmount = '50000.00';
        $transactionId = 'midtrans-txn-settled-123';

        // 1. Invalid signature MUST return HTTP 403
        $badResponse = $this->postJson('/extensions/midtrans-core-qris/webhook', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => 'invalid-signature-hash',
            'transaction_status' => 'settlement',
            'transaction_id' => $transactionId,
            'custom_field1' => (string) $invoice->id,
        ]);
        $badResponse->assertStatus(403);
        $this->assertSame(Invoice::STATUS_PENDING, $invoice->fresh()->status);

        // 2. Valid SHA-512 signature + settlement MUST mark invoice paid
        $validSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $this->sandboxServerKey);
        $payload = [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $validSignature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => $transactionId,
            'custom_field1' => (string) $invoice->id,
        ];

        $okResponse = $this->postJson('/extensions/midtrans-core-qris/webhook', $payload);
        $okResponse->assertStatus(200)->assertJson(['status' => 'paid']);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(
            1,
            InvoiceTransaction::where('invoice_id', $invoice->id)
                ->where('transaction_id', $transactionId)
                ->where('status', InvoiceTransactionStatus::Succeeded)
                ->count()
        );

        // 3. Duplicate callback MUST be idempotent (no duplicate payment added)
        $dupResponse = $this->postJson('/extensions/midtrans-core-qris/webhook', $payload);
        $dupResponse->assertStatus(200)->assertJson(['status' => 'already_processed']);

        $this->assertSame(
            1,
            InvoiceTransaction::where('invoice_id', $invoice->id)
                ->where('status', InvoiceTransactionStatus::Succeeded)
                ->count()
        );
    }

    public function test_ai_helper_extension_defaults_disabled_and_exposes_config(): void
    {
        $ext = new EterHostAiHelper;
        $config = $ext->getConfig();

        $this->assertFalse(EterHostAiHelper::isEnabled());
        $this->assertGreaterThanOrEqual(1, EterHostAiHelper::rateLimitPerHour());
        $this->assertCount(2, $config);
    }

    public function test_eterhost_theme_renders_home_and_invoice_without_blade_errors(): void
    {
        $invoice = $this->createIdrInvoice(35000);
        $user = $invoice->user;

        config([
            'settings.theme' => 'eterhost',
            'settings.default_currency' => 'IDR',
        ]);
        \Qirolab\Theme\Theme::set('eterhost', 'default');

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('Bikin Server Minecraft Tanpa Ribet', false);
        $homeResponse->assertSee('kalkulator-ram', false);
        $homeResponse->assertSee('rel="canonical"', false);
        $homeResponse->assertSee('name="description"', false);
        $homeResponse->assertSee('property="og:image"', false);
        $homeResponse->assertSee('application/ld+json', false);
        $homeResponse->assertSee('FAQPage', false);
        $homeResponse->assertSee('Bricolage+Grotesque', false);
        $homeResponse->assertSee('Pixelify+Sans', false);
        $homeResponse->assertSee('index, follow', false);
        $homeResponse->assertSee('instagram.com/etershop.eu', false);
        $homeResponse->assertSee('instagram.com/eterpedia.mc', false);
        $homeResponse->assertSee('threads.net/@eterpedia.mc', false);
        $homeResponse->assertSee('GRAND OPENING PROMO', false);
        $homeResponse->assertSee('Gratis Setup Plugin', false);
        $homeResponse->assertDontSee('Aternos', false);
        $homeResponse->assertDontSee('VPS', false);
        $homeResponse->assertDontSee('tanpa tetangga', false);
        $homeResponse->assertDontSee('Berbagi mesin', false);
        $homeResponse->assertDontSee('Powered by Paymenter', false);
        $homeResponse->assertDontSee('Didukung oleh Paymenter', false);

        $loginResponse = $this->get(route('login'));
        $loginResponse->assertStatus(200);
        $loginResponse->assertSee('noindex, follow', false);
        $loginResponse->assertSee('eterhost-logo.png', false);
        $loginResponse->assertDontSee('Kelola server Minecraft', false);

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertStatus(200);
        $registerResponse->assertSee('noindex, follow', false);
        $registerResponse->assertSee('eterhost-logo.png', false);
        $registerResponse->assertDontSee('Cukup 1 akun', false);

        $invoiceResponse = $this->actingAs($user)
            ->withSession($this->loginUser($user))
            ->get(route('invoices.show', $invoice));

        $invoiceResponse->assertStatus(200);
        $invoiceResponse->assertSee('wire:poll.4s', false);
        $invoiceResponse->assertSee('Rp 35.000', false);
        $invoiceResponse->assertSee('noindex, follow', false);

        $dashboardResponse = $this->actingAs($user)
            ->withSession($this->loginUser($user))
            ->get(route('dashboard'));

        $dashboardResponse->assertStatus(200);
        $dashboardResponse->assertSee('Buka Panel Server', false);
        $dashboardResponse->assertSee('noindex, follow', false);
    }

    public function test_pterodactyl_sso_hmac_token_security_and_redirect_flow(): void
    {
        $secret = str_repeat('a1b2c3d4', 8); // 64 chars
        $now = 1765000000;

        $signed = PterodactylSso::createSignedToken(
            email: 'Player@EterHost.Test',
            name: 'Steve',
            secret: $secret,
            serverIdentifier: 'ab12cd34',
            ttlSeconds: 60,
            now: $now,
        );

        // Valid token passes verification & normalizes email + redirect
        $verified = PterodactylSso::verifySignedToken($signed['payload'], $signed['sig'], $secret, $now + 10);
        $this->assertNotNull($verified);
        $this->assertSame('player@eterhost.test', $verified['email']);
        $this->assertSame('/server/ab12cd34', $verified['redirect']);

        // Tampered signature, wrong secret, short secret, and expired token MUST fail
        $this->assertNull(PterodactylSso::verifySignedToken($signed['payload'], 'tampered-sig', $secret, $now + 10));
        $this->assertNull(PterodactylSso::verifySignedToken($signed['payload'], $signed['sig'], str_repeat('z', 64), $now + 10));
        $this->assertNull(PterodactylSso::verifySignedToken($signed['payload'], $signed['sig'], 'too-short', $now + 10));
        $this->assertNull(PterodactylSso::verifySignedToken($signed['payload'], $signed['sig'], $secret, $now + 65));

        // Open-redirect attempts MUST be stripped safely
        $this->assertNull(PterodactylSso::sanitizeServerIdentifier('https://evil.com'));
        $this->assertNull(PterodactylSso::sanitizeServerIdentifier('../../admin'));
        $this->assertSame('srv_99ab', PterodactylSso::sanitizeServerIdentifier('srv_99ab'));

        // Boot SSO extension route and verify auth + signed redirect
        (new PterodactylSso)->boot();
        Route::getRoutes()->refreshNameLookups();

        // Guest MUST be redirected to login
        $this->get('/extensions/pterodactyl-sso/login')->assertRedirect(route('login'));

        // Authenticated user with SSO enabled receives signed redirect with no-referrer
        putenv('ETERHOST_PTERO_SSO_ENABLED=true');
        putenv('ETERHOST_PTERO_SSO_SECRET=' . $secret);
        putenv('ETERHOST_PTERO_PANEL_URL=https://panel.eterverse.my.id');
        $_ENV['ETERHOST_PTERO_SSO_ENABLED'] = 'true';
        $_ENV['ETERHOST_PTERO_SSO_SECRET'] = $secret;
        $_ENV['ETERHOST_PTERO_PANEL_URL'] = 'https://panel.eterverse.my.id';

        try {
            $user = User::factory()->create(['email' => 'mabar@eterhost.test']);
            $response = $this->actingAs($user)
                ->withSession($this->loginUser($user))
                ->get('/extensions/pterodactyl-sso/login?server=mc01ab');

            $response->assertStatus(302);
            $response->assertHeader('Referrer-Policy', 'no-referrer');
            $location = (string) $response->headers->get('Location');
            $this->assertStringStartsWith('https://panel.eterverse.my.id/auth/eterhost-sso?', $location);

            parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
            $decoded = PterodactylSso::verifySignedToken((string) ($query['payload'] ?? ''), (string) ($query['sig'] ?? ''), $secret);
            $this->assertNotNull($decoded);
            $this->assertSame('mabar@eterhost.test', $decoded['email']);
            $this->assertSame('/server/mc01ab', $decoded['redirect']);
        } finally {
            putenv('ETERHOST_PTERO_SSO_ENABLED');
            putenv('ETERHOST_PTERO_SSO_SECRET');
            putenv('ETERHOST_PTERO_PANEL_URL');
            unset($_ENV['ETERHOST_PTERO_SSO_ENABLED'], $_ENV['ETERHOST_PTERO_SSO_SECRET'], $_ENV['ETERHOST_PTERO_PANEL_URL']);
        }
    }
}
