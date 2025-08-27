@env('local')
@push('styles')
    @turnstileScripts()
@endpush
@endenv

<div class="fi-main fi-width-4xl">
    <x-filament-panels::page>
        <form wire:submit.prevent="submit" class="fi-sc-form">
            {{ $this->form }}

            @env('local')
            <div class="fi-fo-field">
                <x-turnstile wire:model="data.turnstile" />
                @error('data.turnstile')
                    <p data-validation-error class="fi-fo-field-wrp-error-message">
                        {{ $message }}
                    </p>
                @enderror
            </div>
            <div class="fi-ac fi-align-start">
                <x-filament::button tag="button" type="submit" form="submit" :disabled="empty($data['turnstile'])">
                    Buat Invoice
                </x-filament::button>
            </div>
            @endenv

            {{-- @env('local')
            <div class="fi-ac fi-align-start">
                <x-filament::button tag="button" type="submit" form="submit">
                    Buat Invoice
                </x-filament::button>
            </div>
            @endenv --}}

        </form>
        <x-filament-actions::modals />
    </x-filament-panels::page>
</div>
