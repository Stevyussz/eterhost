<div class="flex flex-col gap-4">
    {{ __('services.cancel_are_you_sure') }}

    <x-form.select name="type" label="{{ __('services.cancel_type') }}" required wire:model="type">
        @if ($service->expires_at)
        <option value="end_of_period">{{ __('services.cancel_end_of_period') }}</option>
        @endif
        <option value="immediate">{{ __('services.cancel_immediate') }}</option>
    </x-form.select>

    <x-form.textarea name="reason" label="{{ __('services.cancel_reason') }}" maxlength="255" required wire:model="reason" />

    <!-- Show you'll lose data warning if immediate cancellation is selected -->
    <template x-if="$wire.type === 'immediate'">
        <div class="px-flat p-4 text-sm text-[#FFD97D] border-l-4 border-[#EA5945]">
            {{ __('services.cancel_immediate_warning') }}
        </div>
    </template>

    <x-button.danger wire:confirm="Apakah kamu yakin ingin membatalkan layanan ini?" wire:click="cancelService">
        {{ __('services.cancel') }}
    </x-button.danger>
</div>
