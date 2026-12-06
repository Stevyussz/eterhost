<div class="flex flex-col gap-5 text-base"
    x-data="{
        expiresAt: new Date(@js($expiresAtIso)).getTime(),
        remainingText: '--:--',
        isExpired: false,
        isPaid: false,
        copied: false,
        pollTimer: null,
        countdownTimer: null,
        init() {
            this.updateCountdown();
            this.countdownTimer = setInterval(() => this.updateCountdown(), 1000);
            this.pollTimer = setInterval(() => this.checkStatus(), 4000);
        },
        destroy() {
            if (this.countdownTimer) clearInterval(this.countdownTimer);
            if (this.pollTimer) clearInterval(this.pollTimer);
        },
        updateCountdown() {
            const diff = Math.floor((this.expiresAt - Date.now()) / 1000);
            if (diff <= 0) {
                this.isExpired = true;
                this.remainingText = '00:00';
                if (this.countdownTimer) clearInterval(this.countdownTimer);
                return;
            }
            const mins = Math.floor(diff / 60);
            const secs = diff % 60;
            this.remainingText = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
        },
        async checkStatus() {
            if (this.isPaid || this.isExpired) return;
            try {
                const res = await fetch(@js($statusUrl), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!res.ok) return;
                const data = await res.json();
                if (data.paid) {
                    this.isPaid = true;
                    this.destroy();
                    setTimeout(() => {
                        window.location.href = data.redirect_url || @js($invoiceUrl);
                    }, 1600);
                }
            } catch (e) {}
        },
        async copyQrString() {
            if (!@js($qrString)) return;
            try {
                await navigator.clipboard.writeText(@js($qrString));
                this.copied = true;
                setTimeout(() => this.copied = false, 2000);
            } catch (e) {}
        }
    }"
    x-on:remove="destroy()">

    {{-- Paid Success View --}}
    <template x-if="isPaid">
        <div class="px-panel p-6 text-center flex flex-col items-center gap-3" style="--frame: var(--nether-warped-l);">
            <div class="px-slot size-14 grid place-items-center text-[#2EB8B0]">
                <x-pixel-icon name="check" size="26" />
            </div>
            <h3 class="font-pixel text-2xl font-bold text-base">Pembayaran Berhasil!</h3>
            <p class="text-sm text-muted">
                Server Anda sedang disiapkan otomatis. Mengalihkan kembali ke halaman invoice...
            </p>
        </div>
    </template>

    {{-- Active QRIS Payment View --}}
    <div x-show="!isPaid" class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-2 px-slot p-3.5">
            <div>
                <span class="font-pixel text-[11px] text-muted block">Total Bayar QRIS</span>
                <span class="font-mono text-xl font-bold tabular text-[#F5BA26]">{{ $formattedAmount }}</span>
            </div>
            <div class="text-right">
                <span class="font-pixel text-[11px] text-muted block">Batas Waktu</span>
                <span class="font-mono text-lg font-bold tabular" :class="isExpired ? 'text-error' : 'text-[#2EB8B0]'" x-text="remainingText"></span>
            </div>
        </div>

        @if ($environment === 'sandbox')
            <div class="px-chip px-chip-gold w-full justify-center py-1.5">
                MODE SANDBOX MIDTRANS (Simulasi Testing)
            </div>
        @endif

        {{-- QR Code Container with Stepped Pixel Scan Sweep --}}
        <div class="flex flex-col items-center gap-3">
            <div class="bg-white p-4 px-frame relative overflow-hidden" style="--frame: var(--nether-gold);" :class="isExpired ? 'opacity-40 grayscale' : ''">
                @if ($qrImageDataUri)
                    <img src="{{ $qrImageDataUri }}" alt="QRIS Pembayaran {{ $orderId }}" class="size-56 sm:size-60 object-contain block" />
                @elseif ($qrImageUrl)
                    <img src="{{ $qrImageUrl }}" alt="QRIS Pembayaran {{ $orderId }}" class="size-56 sm:size-60 object-contain block" />
                @else
                    <div class="size-56 flex items-center justify-center text-gray-800 text-xs text-center p-4">
                        Kode QRIS tidak tersedia. Muat ulang halaman untuk membuat QR baru.
                    </div>
                @endif
                <div x-show="!isExpired" class="px-scan pointer-events-none absolute left-2 right-2 top-3 h-[3px] bg-[#F5BA26]"></div>
            </div>

            <div class="flex flex-wrap items-center justify-center gap-2 text-xs">
                <span class="px-chip">DANA</span>
                <span class="px-chip">GoPay</span>
                <span class="px-chip">OVO</span>
                <span class="px-chip">ShopeePay</span>
                <span class="px-chip">BCA / BRI / Mandiri</span>
            </div>
        </div>

        {{-- Mobile-friendly Actions --}}
        <div class="flex flex-col sm:flex-row gap-2.5">
            @if ($qrImageDataUri)
                <a href="{{ $qrImageDataUri }}" download="QRIS-{{ $orderId }}.png" class="px-btn px-btn-gold flex-1">
                    <x-pixel-icon name="qris" size="15" />
                    <span>Unduh Gambar QRIS</span>
                </a>
            @elseif ($qrImageUrl)
                <a href="{{ $qrImageUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold flex-1">
                    <x-pixel-icon name="external" size="14" />
                    <span>Buka Gambar QRIS</span>
                </a>
            @endif

            @if ($qrString)
                <button type="button" @click="copyQrString()" class="px-btn px-btn-obsidian flex-1">
                    <x-pixel-icon name="book" size="14" />
                    <span x-text="copied ? 'QR String Disalin!' : 'Salin QR String'"></span>
                </button>
            @endif
        </div>

        <div class="px-slot p-3.5 text-xs text-muted flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-ri-loader-5-fill class="size-4 text-[#F5BA26] animate-spin shrink-0" x-show="!isExpired" />
                <span x-show="!isExpired">Menunggu scan QRIS. Status dicek otomatis setiap 4 detik...</span>
                <span x-show="isExpired" class="text-error font-semibold">Kode QRIS kedaluwarsa. Tutup modal lalu klik Bayar Sekarang untuk buat QR baru.</span>
            </div>
            <span class="font-mono text-[11px] shrink-0">{{ $orderId }}</span>
        </div>
    </div>
</div>
