<?php

namespace Paymenter\Extensions\Gateways\MidtransCoreQris;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Gateway;
use App\Enums\InvoiceTransactionStatus;
use App\Exceptions\DisplayException;
use App\Helpers\ExtensionHelper;
use App\Models\Invoice;
use App\Models\InvoiceTransaction;
use Carbon\Carbon;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Throwable;

#[ExtensionMeta(
    name: 'Midtrans Core QRIS',
    description: 'Direct QRIS Indonesia melalui Midtrans Core API (DANA, GoPay, OVO, ShopeePay, Mobile Banking) dengan verifikasi webhook SHA-512 dan idempotensi.',
    version: '1.0.0',
    author: 'EterVerse',
    url: 'https://billing.eterverse.my.id',
    icon: 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCA2NCA2NCI+PHJlY3Qgd2lkdGg9IjY0IiBoZWlnaHQ9IjY0IiByeD0iMTIiIGZpbGw9IiMwQjBGMTQiLz48cmVjdCB4PSIxMCIgeT0iMTAiIHdpZHRoPSIxOCIgaGVpZ2h0PSIxOCIgcng9IjMiIGZpbGw9Im5vbmUiIHN0cm9rZT0iIzIyQzU1RSIgc3Ryb2tlLXdpZHRoPSI0Ii8+PHJlY3QgeD0iMTYiIHk9IjE2IiB3aWR0aD0iNiIgaGVpZ2h0PSI2IiBmaWxsPSIjMjJDNTVFIi8+PHJlY3QgeD0iMzYiIHk9IjEwIiB3aWR0aD0iMTgiIGhlaWdodD0iMTgiIHJ4PSIzIiBmaWxsPSJub25lIiBzdHJva2U9IiMyMkM1NUUiIHN0cm9rZS13aWR0aD0iNCIvPjxyZWN0IHg9IjQyIiB5PSIxNiIgd2lkdGg9IjYiIGhlaWdodD0iNiIgZmlsbD0iIzIyQzU1RSIvPjxyZWN0IHg9IjEwIiB5PSIzNiIgd2lkdGg9IjE4IiBoZWlnaHQ9IjE4IiByeD0iMyIgZmlsbD0ibm9uZSIgc3Ryb2tlPSIjMjJDNTVFIiBzdHJva2U9IiMyMkM1NUUiIHN0cm9rZS13aWR0aD0iNCIvPjxyZWN0IHg9IjE2IiB5PSI0MiIgd2lkdGg9IjYiIGhlaWdodD0iNiIgZmlsbD0iIzIyQzU1RSIvPjxyZWN0IHg9IjM2IiB5PSIzNiIgd2lkdGg9IjgiIGhlaWdodD0iOCIgZmlsbD0iI0Y1QjcxOCIvPjxyZWN0IHg9IjQ2IiB5PSI0NiIgd2lkdGg9IjgiIGhlaWdodD0iOCIgZmlsbD0iI0Y1QjcxOCIvPjxyZWN0IHg9IjQ2IiB5PSIzNiIgd2lkdGg9IjgiIGhlaWdodD0iOCIgZmlsbD0iIzIyQzU1RSIvPjxyZWN0IHg9IjM2IiB5PSI0NiIgd2lkdGg9IjgiIGhlaWdodD0iOCIgZmlsbD0iIzIyQzU1RSIvPjwvc3ZnPg==',
)]
class MidtransCoreQris extends Gateway
{
    public const SANDBOX_API_URL = 'https://api.sandbox.midtrans.com';

    public const PRODUCTION_API_URL = 'https://api.midtrans.com';

    public function boot(): void
    {
        require __DIR__ . '/routes.php';
        View::addNamespace('gateways.midtrans-core-qris', __DIR__ . '/resources/views');
    }

    public function getConfig($values = []): array
    {
        $webhookUrl = Route::has('extensions.gateways.midtrans-core-qris.webhook')
            ? route('extensions.gateways.midtrans-core-qris.webhook')
            : rtrim((string) config('app.url', 'https://billing.eterverse.my.id'), '/') . '/extensions/midtrans-core-qris/webhook';

        return [
            [
                'name' => 'environment',
                'label' => 'Mode Environment',
                'type' => 'select',
                'options' => [
                    'sandbox' => 'Sandbox (Simulasi / Testing)',
                    'production' => 'Production (Live IDR)',
                ],
                'default' => 'sandbox',
                'required' => true,
                'description' => 'Gunakan Sandbox saat pengujian dan ganti ke Production ketika siap menerima pembayaran nyata.',
            ],
            [
                'name' => 'merchant_id',
                'label' => 'Midtrans Merchant ID',
                'type' => 'text',
                'placeholder' => 'G123456789',
                'required' => false,
                'description' => 'Ditemukan di Dashboard Midtrans -> Settings -> Access Keys.',
            ],
            [
                'name' => 'client_key',
                'label' => 'Midtrans Client Key',
                'type' => 'text',
                'placeholder' => 'SB-Mid-client-...',
                'required' => true,
                'description' => 'Sesuaikan dengan environment Sandbox atau Production yang dipilih.',
            ],
            [
                'name' => 'server_key',
                'label' => 'Midtrans Server Key',
                'type' => 'password',
                'encrypted' => true,
                'placeholder' => 'SB-Mid-server-...',
                'required' => true,
                'description' => 'Disimpan terenkripsi di database Paymenter. Wajib untuk autentikasi Core API & validasi signature SHA-512.',
            ],
            [
                'name' => 'qris_acquirer',
                'label' => 'QRIS Acquirer',
                'type' => 'select',
                'options' => [
                    'gopay' => 'GoPay QRIS (Standar Nasional)',
                    'airpay shopee' => 'ShopeePay QRIS (Airpay)',
                ],
                'default' => 'gopay',
                'required' => true,
                'description' => 'Semua acquirer QRIS tetap bisa di-scan dari DANA, GoPay, OVO, ShopeePay, dan Mobile Banking.',
            ],
            [
                'name' => 'expiry_minutes',
                'label' => 'Masa Berlaku QRIS (Menit)',
                'type' => 'number',
                'default' => 15,
                'min_value' => 5,
                'max_value' => 1440,
                'required' => true,
                'description' => 'Durasi kedaluwarsa kode QRIS sebelum otomatis expired (disarankan 15-30 menit).',
            ],
            [
                'name' => 'webhook_notice',
                'type' => 'placeholder',
                'label' => new HtmlString(
                    '<div class="text-sm"><strong>Webhook / Payment Notification URL:</strong><br>'
                    . '<code class="select-all">' . e($webhookUrl) . '</code><br>'
                    . '<span class="text-xs opacity-75">Daftarkan URL di atas pada Midtrans Dashboard -> Settings -> Configuration -> Payment Notification URL.</span></div>'
                ),
            ],
        ];
    }

    public function canUseGateway($total, $currency, $type, $items = []): bool
    {
        return (float) $total > 0 && strtoupper((string) $currency) === 'IDR';
    }

    /**
     * Charge a Direct QRIS transaction via Midtrans Core API and return the inline QRIS Blade view.
     */
    public function pay(Invoice $invoice, $total)
    {
        $grossAmount = (int) round((float) $total);
        if ($grossAmount < 100) {
            throw new DisplayException('Nominal pembayaran QRIS minimal Rp 100.');
        }

        $serverKey = trim((string) $this->config('server_key'));
        if ($serverKey === '') {
            throw new DisplayException('Konfigurasi Midtrans Server Key belum diisi oleh administrator.');
        }

        $environment = $this->getEnvironment();
        $expiryMinutes = max(5, min(1440, (int) ($this->config('expiry_minutes') ?: 15)));
        $acquirer = (string) ($this->config('qris_acquirer') ?: 'gopay');
        $cacheKey = $this->cacheKey($invoice->id, $grossAmount, $environment);

        $qrisData = Cache::get($cacheKey);
        if (!$this->isCachedChargeValid($qrisData)) {
            $qrisData = $this->createCoreQrisCharge(
                invoice: $invoice,
                grossAmount: $grossAmount,
                serverKey: $serverKey,
                environment: $environment,
                acquirer: $acquirer,
                expiryMinutes: $expiryMinutes,
            );

            $ttlSeconds = max(60, Carbon::parse($qrisData['expires_at'])->diffInSeconds(now(), false) * -1);
            Cache::put($cacheKey, $qrisData, now()->addSeconds($ttlSeconds));
        }

        $statusUrl = Route::has('extensions.gateways.midtrans-core-qris.status')
            ? route('extensions.gateways.midtrans-core-qris.status', ['invoice' => $invoice])
            : url('/extensions/midtrans-core-qris/status/' . $invoice->id);

        return view('gateways.midtrans-core-qris::pay', [
            'invoice' => $invoice,
            'grossAmount' => $grossAmount,
            'formattedAmount' => 'Rp ' . number_format($grossAmount, 0, ',', '.'),
            'orderId' => $qrisData['order_id'],
            'transactionId' => $qrisData['transaction_id'],
            'qrImageDataUri' => $qrisData['qr_image_data_uri'] ?? null,
            'qrImageUrl' => $qrisData['qr_image_url'] ?? null,
            'qrString' => $qrisData['qr_string'] ?? null,
            'expiresAtIso' => $qrisData['expires_at'],
            'environment' => $environment,
            'statusUrl' => $statusUrl,
            'invoiceUrl' => route('invoices.show', $invoice),
        ]);
    }

    /**
     * Lightweight authenticated polling endpoint for the inline QRIS modal.
     */
    public function status(Invoice $invoice): JsonResponse
    {
        $invoice->refresh();

        $latestTxn = $invoice->transactions()->latest('id')->first();

        return response()->json([
            'invoice_id' => $invoice->id,
            'status' => $invoice->status,
            'paid' => $invoice->status === Invoice::STATUS_PAID,
            'transaction_status' => $latestTxn?->status instanceof InvoiceTransactionStatus
                ? $latestTxn->status->value
                : $latestTxn?->status,
            'redirect_url' => route('invoices.show', $invoice),
        ]);
    }

    /**
     * Handle Midtrans Core API HTTP Notification Webhook.
     * Enforces SHA-512 cryptographic signature validation (HTTP 403 on mismatch) and idempotency.
     */
    public function webhook(Request $request): JsonResponse
    {
        $payload = $request->all();

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? ''));
        $transactionId = (string) ($payload['transaction_id'] ?? $orderId);

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return response()->json(['message' => 'Incomplete notification payload'], 400);
        }

        $serverKey = trim((string) $this->config('server_key'));
        if ($serverKey === '') {
            Log::error('MidtransCoreQris webhook rejected: server_key is empty.');

            return response()->json(['message' => 'Gateway not configured'], 500);
        }

        if (!self::verifySignature($orderId, $statusCode, $grossAmount, $serverKey, $signatureKey)) {
            Log::warning('MidtransCoreQris webhook rejected: invalid SHA-512 signature.', [
                'order_id' => $orderId,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $invoiceId = self::extractInvoiceId($orderId, $payload['custom_field1'] ?? null);
        if (!$invoiceId) {
            Log::warning('MidtransCoreQris webhook ignored: unable to extract invoice ID.', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Invalid order reference'], 400);
        }

        $invoice = Invoice::find($invoiceId);
        if (!$invoice) {
            return response()->json(['message' => 'Invoice not found'], 404);
        }

        $paidAmount = (float) $grossAmount;

        // Idempotency guard: if this transaction already succeeded, never add a duplicate payment
        $existingSucceeded = InvoiceTransaction::where('transaction_id', $transactionId)
            ->where('status', InvoiceTransactionStatus::Succeeded)
            ->exists();

        if ($existingSucceeded || $invoice->status === Invoice::STATUS_PAID) {
            return response()->json(['status' => 'already_processed'], 200);
        }

        $isSettled = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && in_array($fraudStatus, ['', 'accept'], true));

        if ($isSettled) {
            $this->forgetInvoiceCache($invoice->id, (int) round($paidAmount));

            ExtensionHelper::addPayment(
                $invoice->id,
                'MidtransCoreQris',
                $paidAmount,
                transactionId: $transactionId,
            );

            return response()->json(['status' => 'paid'], 200);
        }

        if ($transactionStatus === 'pending') {
            ExtensionHelper::addProcessingPayment(
                $invoice->id,
                'MidtransCoreQris',
                $paidAmount,
                transactionId: $transactionId,
            );

            return response()->json(['status' => 'pending'], 200);
        }

        if (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
            $this->forgetInvoiceCache($invoice->id, (int) round($paidAmount));

            ExtensionHelper::addFailedPayment(
                $invoice->id,
                'MidtransCoreQris',
                $paidAmount,
                transactionId: $transactionId,
            );

            return response()->json(['status' => 'failed'], 200);
        }

        return response()->json(['status' => 'ignored'], 200);
    }

    /**
     * Pure cryptographic SHA-512 verifier per Midtrans Core API documentation.
     */
    public static function verifySignature(
        string $orderId,
        string $statusCode,
        string $grossAmount,
        string $serverKey,
        string $receivedSignature,
    ): bool {
        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $serverKey === '' || $receivedSignature === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, strtolower(trim($receivedSignature)));
    }

    public static function extractInvoiceId(string $orderId, mixed $customField1 = null): ?int
    {
        if (is_numeric($customField1) && (int) $customField1 > 0) {
            return (int) $customField1;
        }

        if (preg_match('/^ETERHOST-INV-(\d+)-/i', $orderId, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    protected function createCoreQrisCharge(
        Invoice $invoice,
        int $grossAmount,
        string $serverKey,
        string $environment,
        string $acquirer,
        int $expiryMinutes,
    ): array {
        $baseUrl = $environment === 'production' ? self::PRODUCTION_API_URL : self::SANDBOX_API_URL;
        $orderId = sprintf('ETERHOST-INV-%d-%s', $invoice->id, now()->format('YmdHis'));

        $webhookUrl = Route::has('extensions.gateways.midtrans-core-qris.webhook')
            ? route('extensions.gateways.midtrans-core-qris.webhook')
            : null;

        $headers = [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];
        if ($webhookUrl && str_starts_with($webhookUrl, 'https://')) {
            $headers['X-Override-Notification'] = $webhookUrl;
        }

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'qris' => [
                'acquirer' => $acquirer,
            ],
            'custom_expiry' => [
                'expiry_duration' => $expiryMinutes,
                'unit' => 'minute',
            ],
            'customer_details' => [
                'first_name' => (string) ($invoice->user?->name ?? 'Pelanggan EterHost'),
                'email' => (string) ($invoice->user?->email ?? 'billing@eterverse.my.id'),
            ],
            'custom_field1' => (string) $invoice->id,
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->withHeaders($headers)
            ->timeout(20)
            ->post($baseUrl . '/v2/charge', $payload);

        $data = $response->json();

        if (!$response->successful() || !is_array($data) || !in_array((string) ($data['status_code'] ?? ''), ['200', '201'], true)) {
            $msg = is_array($data) ? ($data['status_message'] ?? 'Midtrans Core API gagal membuat transaksi QRIS.') : 'Koneksi ke Midtrans Core API gagal.';
            Log::error('MidtransCoreQris charge error', [
                'invoice_id' => $invoice->id,
                'http_status' => $response->status(),
                'body' => $data,
            ]);

            throw new DisplayException('Pembayaran QRIS gagal dibuat: ' . $msg);
        }

        $qrImageUrl = null;
        foreach ((array) ($data['actions'] ?? []) as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code' && !empty($action['url'])) {
                $qrImageUrl = (string) $action['url'];
                break;
            }
        }

        $qrString = !empty($data['qr_string']) ? (string) $data['qr_string'] : null;
        $qrDataUri = $qrString ? $this->renderLocalQrDataUri($qrString) : null;

        $expiresAt = !empty($data['expiry_time'])
            ? Carbon::parse((string) $data['expiry_time'], 'Asia/Jakarta')->toIso8601String()
            : now()->addMinutes($expiryMinutes)->toIso8601String();

        return [
            'order_id' => (string) ($data['order_id'] ?? $orderId),
            'transaction_id' => (string) ($data['transaction_id'] ?? $orderId),
            'qr_image_url' => $qrImageUrl,
            'qr_image_data_uri' => $qrDataUri,
            'qr_string' => $qrString,
            'expires_at' => $expiresAt,
        ];
    }

    protected function renderLocalQrDataUri(string $qrString): ?string
    {
        try {
            $result = (new Builder(
                writer: new PngWriter,
                data: $qrString,
                encoding: new Encoding('UTF-8'),
                errorCorrectionLevel: ErrorCorrectionLevel::Medium,
                size: 320,
                margin: 12,
                roundBlockSizeMode: RoundBlockSizeMode::Margin,
            ))->build();

            return $result->getDataUri();
        } catch (Throwable $e) {
            Log::debug('MidtransCoreQris local QR generation fallback to remote URL', ['error' => $e->getMessage()]);

            return null;
        }
    }

    protected function getEnvironment(): string
    {
        return strtolower((string) $this->config('environment')) === 'production' ? 'production' : 'sandbox';
    }

    protected function cacheKey(int $invoiceId, int $grossAmount, string $environment): string
    {
        return "midtrans_core_qris:v1:{$environment}:invoice:{$invoiceId}:{$grossAmount}";
    }

    protected function isCachedChargeValid(mixed $cached): bool
    {
        if (!is_array($cached) || empty($cached['expires_at'])) {
            return false;
        }

        if (empty($cached['qr_image_data_uri']) && empty($cached['qr_image_url'])) {
            return false;
        }

        try {
            return Carbon::parse($cached['expires_at'])->greaterThan(now()->addSeconds(60));
        } catch (Throwable) {
            return false;
        }
    }

    protected function forgetInvoiceCache(int $invoiceId, int $grossAmount): void
    {
        Cache::forget($this->cacheKey($invoiceId, $grossAmount, 'sandbox'));
        Cache::forget($this->cacheKey($invoiceId, $grossAmount, 'production'));
    }
}
