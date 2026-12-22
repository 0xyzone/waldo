<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        @if ($this->canShield('save'))
            <div class="flex items-center justify-end gap-3">
                <x-filament::button type="submit" icon="heroicon-m-check">
                    Save ID Card Settings
                </x-filament::button>
            </div>
        @endif
    </form>
</x-filament-panels::page>
