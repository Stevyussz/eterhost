@php
    $formatMoney = function ($amount, $currencyObj) {
        if ($currencyObj && strtoupper((string) ($currencyObj->code ?? '')) === 'IDR') {
            return 'Rp ' . number_format((float) $amount, 0, ',', '.');
        }
        return null;
    };
@endphp

<div class="container mt-10 space-y-6">
    <div>
        <x-navigation.breadcrumb />
        <h1 class="px-title text-2xl sm:text-3xl text-base mt-1">Daftar Tagihan &amp; Invoice</h1>
    </div>

    <div class="space-y-4">
        @forelse ($invoices as $invoice)
            @php
                $totalStr = $formatMoney($invoice->total, $invoice->currency ?? null) ?? $invoice->formattedTotal;
            @endphp
            <a href="{{ route('invoices.show', $invoice) }}" wire:navigate class="block group">
                <div class="{{ $invoice->status === 'pending' ? 'px-panel-gold' : 'px-panel' }} p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <x-pixel-icon name="qris" size="16" class="text-[#F5BA26] shrink-0" />
                            <span class="font-bold text-base group-hover:text-[#F5BA26] transition-colors">
                                {{ !$invoice->number && config('settings.invoice_proforma', false) ? __('invoices.proforma_invoice', ['id' => $invoice->id]) : __('invoices.invoice', ['id' => $invoice->number]) }}
                            </span>
                            @if ($invoice->status == 'paid')
                                <span class="px-chip px-chip-warped">{{ __('invoices.paid') }}</span>
                            @elseif($invoice->status == 'pending')
                                <span class="px-chip px-chip-gold">{{ __('invoices.payment_pending') }}</span>
                            @else
                                <span class="px-chip">{{ ucfirst($invoice->status) }}</span>
                            @endif
                        </div>

                        @foreach ($invoice->items as $item)
                            <p class="text-xs sm:text-sm text-muted">
                                {{ $item->description }} &middot; {{ $invoice->created_at->format('d M Y') }}
                            </p>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-between sm:justify-end gap-4 shrink-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-neutral">
                        <span class="font-mono text-lg font-bold tabular text-[#F5BA26]">{{ $totalStr }}</span>
                        <span class="px-btn {{ $invoice->status === 'pending' ? 'px-btn-gold' : 'px-btn-obsidian' }} px-btn-sm">
                            <span>{{ $invoice->status === 'pending' ? 'Bayar QRIS' : 'Detail' }}</span>
                            <x-pixel-icon name="arrow-right" size="11" />
                        </span>
                    </div>
                </div>
            </a>
        @empty
            <div class="px-panel p-8 text-center text-sm text-muted">
                {{ __('invoices.no_invoices') }}
            </div>
        @endforelse
    </div>

    {{ $invoices->links() }}
</div>
