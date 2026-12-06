<?php

namespace Paymenter\Extensions\Others\EterHostAiHelper\Livewire;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Paymenter\Extensions\Others\EterHostAiHelper\EterHostAiHelper;
use Throwable;

class AssistantWidget extends Component
{
    public string $mode = 'crash_log';

    public string $input = '';

    public ?string $answer = null;

    public ?string $errorMessage = null;

    public function analyze(): void
    {
        $this->errorMessage = null;

        if (!Auth::check()) {
            $this->errorMessage = 'Silakan login terlebih dahulu untuk menggunakan asisten diagnosa.';

            return;
        }

        if (!EterHostAiHelper::isEnabled() || EterHostAiHelper::apiKey() === '') {
            $this->errorMessage = 'Asisten AI sedang nonaktif di server ini.';

            return;
        }

        $this->validate([
            'mode' => ['required', 'in:crash_log,mod_advice'],
            'input' => ['required', 'string', 'min:10', 'max:4000'],
        ], [
            'input.required' => 'Tempel crash log atau tuliskan pertanyaan Minecraft kamu terlebih dahulu.',
            'input.min' => 'Minimal 10 karakter agar analisa akurat.',
            'input.max' => 'Maksimal 4.000 karakter per analisa. Potong bagian error paling relevan (bagian Caused by / Exception).',
        ]);

        $limit = EterHostAiHelper::rateLimitPerHour();
        $limiterKey = 'eterhost-ai-helper:user:' . Auth::id();

        if (RateLimiter::tooManyAttempts($limiterKey, $limit)) {
            $minutes = (int) ceil(RateLimiter::availableIn($limiterKey) / 60);
            $this->errorMessage = "Batas {$limit} analisa per jam telah tercapai. Coba lagi dalam sekitar {$minutes} menit.";

            return;
        }

        RateLimiter::hit($limiterKey, 3600);

        $systemPrompt = $this->mode === 'crash_log'
            ? 'Kamu adalah teknisi server Minecraft (PaperMC, Purpur, Forge, Fabric, Pterodactyl) untuk EterHost Indonesia. Analisa crash log user secara singkat, jelas, dan praktis dalam bahasa Indonesia: (1) Penyebab utama crash, (2) 3-5 langkah perbaikan konkret di panel Pterodactyl / folder plugins atau mods. Jangan mengarang informasi yang tidak ada di log.'
            : 'Kamu adalah penasihat server Minecraft untuk EterHost Indonesia. Berikan rekomendasi plugin/mod/loader dan tips performa yang singkat, jujur, dan praktis dalam bahasa Indonesia sesuai kebutuhan pemain.';

        try {
            $response = Http::withToken(EterHostAiHelper::apiKey())
                ->acceptJson()
                ->timeout(30)
                ->post(EterHostAiHelper::baseUrl() . '/chat/completions', [
                    'model' => EterHostAiHelper::model(),
                    'temperature' => 0.3,
                    'max_tokens' => 700,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => trim($this->input)],
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('EterHostAiHelper upstream error', [
                    'status' => $response->status(),
                    'user_id' => Auth::id(),
                ]);
                $this->errorMessage = 'Layanan AI sedang sibuk. Silakan coba lagi sebentar lagi atau buka tiket bantuan.';

                return;
            }

            $content = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
            if ($content === '') {
                $this->errorMessage = 'Tidak ada respons dari layanan AI. Silakan coba ulangi pertanyaan.';

                return;
            }

            $this->answer = $content;
        } catch (Throwable $e) {
            Log::error('EterHostAiHelper request exception', [
                'error' => $e->getMessage(),
                'user_id' => Auth::id(),
            ]);
            $this->errorMessage = 'Gagal menghubungi layanan AI. Periksa koneksi atau coba lagi nanti.';
        }
    }

    public function clearResult(): void
    {
        $this->input = '';
        $this->answer = null;
        $this->errorMessage = null;
    }

    public function getRemainingQuotaProperty(): int
    {
        if (!Auth::check()) {
            return 0;
        }

        $limit = EterHostAiHelper::rateLimitPerHour();
        $limiterKey = 'eterhost-ai-helper:user:' . Auth::id();

        return max(0, RateLimiter::remaining($limiterKey, $limit));
    }

    public function render()
    {
        return view('eterhost-ai-helper::widget', [
            'limitPerHour' => EterHostAiHelper::rateLimitPerHour(),
            'remainingQuota' => $this->remainingQuota,
        ]);
    }
}
