@php
    $formatMoney = function ($amount, $currencyObj) {
        if ($currencyObj && strtoupper((string) ($currencyObj->code ?? '')) === 'IDR') {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return null;
    };
@endphp

<div class="space-y-3.5">
    @forelse ($invoices as $invoice)
        @php
            $totalStr = $formatMoney($invoice->total, $invoice->currency ?? null) ?? $invoice->formattedTotal;
        @endphp
        <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="block group">
            <div class="{{ $invoice->status === 'pending' ? 'px-panel-gold' : 'px-panel' }} p-4 space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <x-pixel-icon name="qris" size="15" class="text-[#F5BA26] shrink-0" />
                        <span class="text-sm font-bold text-base group-hover:text-[#F5BA26] truncate">
                            {{ !$invoice->number && config('settings.invoice_proforma', false) ? __('invoices.proforma_invoice', ['id' => $invoice->id]) : __('invoices.invoice', ['id' => $invoice->number]) }}
                        </span>
                    </div>
                    <span class="font-mono text-sm font-bold tabular text-[#F5BA26] shrink-0">{{ $totalStr }}</span>
                </div>
                @foreach ($invoice->items as $item)
                    <p class="text-xs text-muted truncate">
                        {{ $item->description }} &middot; {{ $invoice->created_at->format('d M Y') }}
                    </p>
                @endforeach
            </div>
        </a>
    @empty
        <div class="px-flat p-5 text-center text-xs text-muted">
            Tidak ada tagihan yang menunggu pembayaran.
        </div>
    @endforelse
</div>
