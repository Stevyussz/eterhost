@php
    $ssoReady = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        && \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::isReady();
    $panelUrl = class_exists(\Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::class)
        ? \Paymenter\Extensions\Others\PterodactylSso\PterodactylSso::panelEntryUrl()
        : theme('panel_url', 'https://panel.eterverse.my.id');
    $isPending = $invoice->status === 'pending';
    $isPaid = $invoice->status === 'paid';
    $shouldPoll = $isPending && !$this->pay && !$showPayModal;
    $hasRecentProcessing = $invoice->transactions
        ->where('status', \App\Enums\InvoiceTransactionStatus::Processing)
        ->where('created_at', '>=', now()->subDays(1))
        ->count() > 0;
    $formatMoney = function ($amount, $currencyObj) {
        if ($currencyObj && strtoupper((string) ($currencyObj->code ?? '')) === 'IDR') {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return null;
    };
@endphp

<div class="container mt-10">
    <div @if ($shouldPoll) wire:poll.4s="checkPaymentStatus" @endif>
        @if ($this->pay || $showPayModal)
            @include('invoices.partials.payment-modal')
        @endif

        {{-- Paid Celebration Banner --}}
        @if ($isPaid)
            <div class="mb-6 px-panel p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4" style="--frame: var(--nether-warped-l);">
                <div class="flex items-start gap-4">
                    <div class="px-slot size-14 grid place-items-center shrink-0 text-[#2EB8B0]">
                        <x-pixel-icon name="check" size="26" />
                    </div>
                    <div>
                        <span class="px-chip px-chip-warped">Lunas Terkonfirmasi</span>
                        <h2 class="text-2xl font-bold text-base mt-1.5">Pembayaran Berhasil! Server Kamu Sedang Disiapkan</h2>
                        <p class="text-sm text-[#DECFC6] mt-1">
                            @if ($ssoReady)
                                Server otomatis aktif di bawah 30 detik. Klik <strong>Buka Game Panel</strong> di samping untuk langsung masuk 1-klik tanpa login ulang, lalu salin IP server ke Minecraft!
                            @else
                                Server otomatis aktif di bawah 30 detik. Langkah main: <strong>(1)</strong> Cek email untuk atur password Panel (jika baru pertama kali), <strong>(2)</strong> Klik Buka Panel Server, <strong>(3)</strong> Salin IP dan masukkan ke Minecraft!
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a href="{{ route('services') }}" wire:navigate class="px-btn px-btn-warped">
                        <x-pixel-icon name="server" size="15" />
                        <span>Layanan Saya</span>
                    </a>
                    <a href="{{ $panelUrl }}" target="_blank" rel="noopener noreferrer" class="px-btn px-btn-gold">
                        <span>Buka Game Panel</span>
                        <x-pixel-icon name="external" size="12" />
                    </a>
                </div>
            </div>
        @endif

        {{-- Pending Live Status Bar --}}
        @if ($isPending)
            <div class="mb-6 px-panel-gold p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="px-slot size-13 grid place-items-center text-[#F5BA26] shrink-0">
                        @if ($checkPayment || $hasRecentProcessing)
                            <x-ri-loader-5-fill class="size-6 animate-spin" />
                        @else
                            <x-pixel-icon name="qris" size="22" />
                        @endif
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-chip px-chip-gold">
                                {{ ($checkPayment || $hasRecentProcessing) ? 'Mengecek Pembayaran...' : 'Menunggu Pembayaran' }}
                            </span>
                            @if ($invoice->due_at)
                                <span class="font-mono text-xs text-muted">Jatuh tempo: {{ $invoice->due_at->format('d M Y') }}</span>
                            @endif
                        </div>
                        <p class="text-sm text-muted mt-2">
                            Klik tombol bayar untuk memunculkan QRIS. Halaman ini mengecek status lunas secara otomatis setiap 4 detik.
                        </p>
                    </div>
                </div>
                <div class="shrink-0">
                    <button type="button" wire:click="$set('showPayModal', true)" wire:loading.attr="disabled" class="px-btn px-btn-gold w-full sm:w-auto px-6">
                        <x-pixel-icon name="qris" size="16" />
                        <span>Bayar Sekarang ({{ $formatMoney($invoice->remaining, $invoice->currency) ?? $invoice->formattedRemaining }})</span>
                    </button>
                </div>
            </div>
        @endif

        {{-- Top Utility Row --}}
        <div class="flex items-center justify-between gap-4 mb-4">
            <a href="{{ route('invoices') }}" wire:navigate class="px-btn px-btn-obsidian px-btn-sm">
                <x-pixel-icon name="arrow-left" size="13" />
                <span>Daftar Invoice</span>
            </a>
            <button type="button" wire:click="downloadPDF" class="px-btn px-btn-obsidian px-btn-sm">
                <span wire:loading wire:target="downloadPDF">
                    <x-ri-loader-5-fill class="size-4 animate-spin" />
                </span>
                <x-pixel-icon name="book" size="14" wire:loading.remove wire:target="downloadPDF" />
                <span>{{ __('invoices.download_pdf') }}</span>
            </button>
        </div>

        {{-- Invoice Sheet --}}
        <div class="px-panel p-6 sm:p-10">
            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-6 border-b border-neutral">
                <div>
                    <span class="px-chip">Tagihan Resmi</span>
                    <h1 class="px-title text-2xl sm:text-3xl text-base mt-2">
                        {{ !$invoice->number && config('settings.invoice_proforma', false) ? __('invoices.proforma_invoice', ['id' => $invoice->id]) : __('invoices.invoice', ['id' => $invoice->number]) }}
                    </h1>
                    <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs font-mono text-muted">
                        <span>Tanggal: {{ $invoice->created_at->format('d M Y') }}</span>
                        @if($invoice->due_at)
                            <span>Jatuh Tempo: {{ $invoice->due_at->format('d M Y') }}</span>
                        @endif
                        @if($invoice->number)
                            <span>No: {{ $invoice->number }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex flex-col sm:items-end gap-2">
                    @if ($isPaid)
                        <span class="px-chip px-chip-warped">{{ __('invoices.paid') }}</span>
                    @elseif ($isPending)
                        <span class="px-chip px-chip-gold">{{ __('invoices.payment_pending') }}</span>
                    @else
                        <span class="px-chip">{{ ucfirst($invoice->status) }}</span>
                    @endif
                    <div class="font-mono text-2xl sm:text-3xl font-bold tabular tracking-tight text-[#F5BA26]">
                        {{ $formatMoney($invoice->total, $invoice->currency) ?? $invoice->formattedTotal }}
                    </div>
                </div>
            </div>

            {{-- Billing Parties --}}
            <div class="grid sm:grid-cols-2 gap-6 py-6 border-b border-neutral text-sm">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#F5BA26] mb-1.5">{{ __('invoices.issued_to') }}</p>
                    <p class="font-bold text-base">{{ $invoice->user_name }}</p>
                    @foreach($invoice->user_properties as $property)
                        <p class="text-muted">{{ $property }}</p>
                    @endforeach
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#F5BA26] mb-1.5">{{ __('invoices.bill_to') }}</p>
                    <p class="text-base">{!! nl2br(e($invoice->bill_to)) !!}</p>
                </div>
            </div>

            {{-- Line Items --}}
            <div class="mt-6 overflow-x-auto border border-neutral">
                <table class="w-full text-sm">
                    <thead class="border-b border-neutral bg-background/50">
                        <tr>
                            <th scope="col" class="p-4 text-xs font-bold uppercase tracking-wider text-left text-[#F5BA26]">{{ __('invoices.item') }}</th>
                            <th scope="col" class="p-4 text-xs font-bold uppercase tracking-wider text-left text-[#F5BA26]">{{ __('invoices.price') }}</th>
                            <th scope="col" class="p-4 text-xs font-bold uppercase tracking-wider text-left text-[#F5BA26]">{{ __('invoices.quantity') }}</th>
                            <th scope="col" class="p-4 text-xs font-bold uppercase tracking-wider text-right text-[#F5BA26]">{{ __('invoices.total') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral">
                        @foreach ($invoice->items as $item)
                            <tr>
                                <td class="p-4 text-base">
                                    @if(in_array($item->reference_type, ['App\Models\Service', 'App\Models\ServiceUpgrade']))
                                        <a href="{{ route('services.show', $item->reference_type == 'App\Models\Service' ? $item->reference_id : $item->reference->service_id) }}"
                                            wire:navigate class="font-semibold hover:text-[#F5BA26] transition">
                                            {{ $item->description }}
                                        </a>
                                    @else
                                        <span class="font-semibold">{{ $item->description }}</span>
                                    @endif
                                    @if($item->reference && $item->reference->label)
                                        <div class="text-xs text-muted mt-0.5">{{ $item->reference->label }}</div>
                                    @endif
                                </td>
                                <td class="p-4 font-pixel tabular whitespace-nowrap text-muted">{{ $formatMoney($item->price, $invoice->currency) ?? $item->formattedPrice }}</td>
                                <td class="p-4 font-pixel tabular whitespace-nowrap text-muted">{{ $item->quantity }}</td>
                                <td class="p-4 font-pixel tabular whitespace-nowrap font-bold text-right text-base">{{ $formatMoney($item->price * $item->quantity, $invoice->currency) ?? $item->formattedTotal }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Totals --}}
            <div class="space-y-2.5 sm:ml-auto sm:w-80 mt-6 px-slot p-4 text-sm">
                @if ($invoice->formattedItemsTotal->tax > 0)
                    <div class="flex justify-between">
                        <span class="text-muted">{{ __('invoices.subtotal') }}</span>
                        <span class="font-pixel tabular text-base">{{ $formatMoney($invoice->formattedItemsTotal->subtotal, $invoice->currency) ?? $invoice->formattedItemsTotal->format($invoice->formattedItemsTotal->subtotal) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted">{{ $invoice->tax->name }} ({{ $invoice->tax->rate }}%)</span>
                        <span class="font-pixel tabular text-base">{{ $invoice->formattedItemsTotal->formatted->tax }}</span>
                    </div>
                @endif
                @php
                    $adjustmentsTotal = $invoice->adjustmentNotes->filter(fn ($note) => $note->status === \App\Enums\AdjustmentNoteStatus::Active)->sum('amount');
                    $adjustmentsPrice = new App\Classes\Price(['price' => $adjustmentsTotal, 'currency' => $invoice->currency]);
                @endphp
                @if($adjustmentsTotal != 0)
                    <div class="flex justify-between">
                        <span class="text-muted">{{ __('invoices.ledger_adjustments') }}</span>
                        <span class="font-pixel tabular text-base">{{ $adjustmentsPrice->format($adjustmentsTotal) }}</span>
                    </div>
                @endif
                <div class="flex justify-between items-baseline pt-2 border-t border-neutral">
                    <span class="font-pixel font-bold text-base">{{ __('invoices.total') }}</span>
                    <span class="font-mono text-xl font-bold tabular text-[#F5BA26]">{{ $formatMoney($invoice->total, $invoice->currency) ?? $invoice->formattedTotal }}</span>
                </div>
            </div>

            {{-- Transactions History --}}
            @if ($invoice->transactions->isNotEmpty())
                @php
                    $hasRefunds = $invoice->transactions->contains(fn ($transaction) => $transaction->refunded_amount > 0);
                @endphp
                <div class="mt-10">
                    <h2 class="font-pixel text-xl font-bold text-base mb-3">{{ __('invoices.transactions') }}</h2>
                    <div class="overflow-x-auto px-slot">
                        <table class="w-full text-sm">
                            <thead class="border-b border-neutral">
                                <tr>
                                    <th scope="col" class="p-3.5 font-pixel text-xs text-left text-[#F5BA26]">{{ __('invoices.date') }}</th>
                                    <th scope="col" class="p-3.5 font-pixel text-xs text-left text-[#F5BA26]">{{ __('invoices.transaction_id') }}</th>
                                    <th scope="col" class="p-3.5 font-pixel text-xs text-left text-[#F5BA26]">{{ __('invoices.gateway') }}</th>
                                    <th scope="col" class="p-3.5 font-pixel text-xs text-left text-[#F5BA26]">{{ __('invoices.amount') }}</th>
                                    @if($hasRefunds)
                                        <th scope="col" class="p-3.5 font-pixel text-xs text-left text-[#F5BA26]">{{ __('invoices.refunded_amount') }}</th>
                                    @endif
                                    <th scope="col" class="p-3.5 font-pixel text-xs text-left text-[#F5BA26]">{{ __('invoices.status') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral">
                                @foreach ($invoice->transactions->sortByDesc('created_at') as $transaction)
                                    <tr>
                                        <td class="p-3.5 font-mono text-xs whitespace-nowrap text-muted">{{ $transaction->created_at->format('d M Y H:i') }}</td>
                                        <td class="p-3.5 font-mono text-xs whitespace-nowrap text-base">{{ $transaction->transaction_id }}</td>
                                        <td class="p-3.5 whitespace-nowrap text-base">
                                            {{ $transaction->is_credit_transaction ? __('invoices.paid_with_credits') : ($transaction->gateway?->name ?? '-') }}
                                        </td>
                                        <td class="p-3.5 font-pixel tabular whitespace-nowrap text-base">{{ $formatMoney($transaction->amount, $invoice->currency) ?? $transaction->formattedAmount }}</td>
                                        @if($hasRefunds)
                                            <td class="p-3.5 font-pixel tabular whitespace-nowrap text-muted">{{ $transaction->refunded_amount > 0 ? $transaction->formattedRefundedAmount : '-' }}</td>
                                        @endif
                                        <td class="p-3.5 whitespace-nowrap">
                                            @if($transaction->status == \App\Enums\InvoiceTransactionStatus::Succeeded)
                                                <span class="px-chip px-chip-warped">{{ __('invoices.transaction_statuses.succeeded') }}</span>
                                            @elseif($transaction->status == \App\Enums\InvoiceTransactionStatus::Processing)
                                                <span class="px-chip px-chip-gold">{{ __('invoices.transaction_statuses.processing') }}</span>
                                            @else
                                                <span class="px-chip px-chip-crimson">{{ __('invoices.transaction_statuses.failed') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
