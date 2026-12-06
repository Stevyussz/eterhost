<?php

namespace Paymenter\Extensions\Others\EterHostAiHelper;

use App\Attributes\ExtensionMeta;
use App\Classes\Extension\Extension;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\HtmlString;
use Livewire\Livewire;
use Paymenter\Extensions\Others\EterHostAiHelper\Livewire\AssistantWidget;

#[ExtensionMeta(
    name: 'EterHost AI Minecraft Helper',
    description: 'Widget bantuan AI di Client Dashboard untuk analisa crash log Minecraft (maks 4000 karakter) dan saran mod/plugin melalui OpenAI-compatible gateway.',
    version: '1.0.0',
    author: 'EterVerse',
    url: 'https://billing.eterverse.my.id',
)]
class EterHostAiHelper extends Extension
{
    public function getConfig($values = []): array
    {
        $enabled = self::isEnabled();
        $baseUrl = self::baseUrl();
        $model = self::model();
        $hasKey = self::apiKey() !== '';

        $statusBadge = ($enabled && $hasKey)
            ? '<span style="color:#22c55e;font-weight:700">AKTIF</span>'
            : '<span style="color:#f59e0b;font-weight:700">NONAKTIF (Set ETERHOST_AI_ENABLED=true &amp; ETERHOST_AI_API_KEY di .env)</span>';

        return [
            [
                'name' => 'env_status',
                'type' => 'placeholder',
                'label' => new HtmlString(
                    '<div class="text-sm space-y-1">'
                    . '<div><strong>Status Konfigurasi .env:</strong> ' . $statusBadge . '</div>'
                    . '<div><strong>Endpoint:</strong> <code>' . e($baseUrl) . '</code></div>'
                    . '<div><strong>Model:</strong> <code>' . e($model) . '</code></div>'
                    . '<div class="text-xs opacity-75">API Key tidak pernah disimpan di kode. Kelola melalui file .env produksi (ETERHOST_AI_*).</div>'
                    . '</div>'
                ),
            ],
            [
                'name' => 'rate_limit_per_hour',
                'label' => 'Batas Permintaan per User / Jam',
                'type' => 'number',
                'default' => 10,
                'min_value' => 1,
                'max_value' => 60,
                'required' => true,
                'description' => 'Batas maksimal analisa AI per akun klien setiap 1 jam agar kuota AI tetap hemat.',
            ],
        ];
    }

    public function boot(): void
    {
        View::addNamespace('eterhost-ai-helper', __DIR__ . '/resources/views');

        Livewire::component('eterhost-ai-helper.widget', AssistantWidget::class);

        Event::listen('pages.dashboard', function () {
            if (!Auth::check() || !self::isEnabled() || self::apiKey() === '') {
                return null;
            }

            return [
                'view' => view('eterhost-ai-helper::dashboard-mount'),
            ];
        });
    }

    public static function isEnabled(): bool
    {
        return filter_var(env('ETERHOST_AI_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
    }

    public static function baseUrl(): string
    {
        return rtrim((string) env('ETERHOST_AI_BASE_URL', 'https://ai.eterverse.my.id/v1'), '/');
    }

    public static function apiKey(): string
    {
        return trim((string) env('ETERHOST_AI_API_KEY', ''));
    }

    public static function model(): string
    {
        return trim((string) env('ETERHOST_AI_MODEL', 'ag/gemini-3.8-flash-low'));
    }

    public static function rateLimitPerHour(): int
    {
        $envLimit = (int) env('ETERHOST_AI_RATE_LIMIT_PER_HOUR', 10);

        return max(1, min(60, $envLimit > 0 ? $envLimit : 10));
    }
}
