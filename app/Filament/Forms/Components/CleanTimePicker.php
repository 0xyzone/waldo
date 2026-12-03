<?php

namespace App\Filament\Forms\Components;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Closure;
use Filament\Forms\Components\Concerns\CanBeReadOnly;
use Filament\Forms\Components\Concerns\HasPlaceholder;
use Filament\Forms\Components\Field;
use Filament\Support\Concerns\HasExtraAlpineAttributes;

class CleanTimePicker extends Field
{
    use CanBeReadOnly;
    use HasExtraAlpineAttributes;
    use HasPlaceholder;

    /**
     * @var view-string
     */
    protected string $view = 'filament.forms.components.clean-time-picker';

    protected bool|Closure|null $isClearable = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeholder('Select time');

        $this->afterStateHydrated(static function (CleanTimePicker $component, mixed $state): void {
            if (blank($state)) {
                return;
            }

            if ($state instanceof CarbonInterface) {
                $component->state($state->format('H:i'));

                return;
            }

            try {
                $component->state(Carbon::parse((string) $state)->format('H:i'));
            } catch (\Throwable) {
                // Leave unparseable input intact so validation catches it cleanly.
            }
        });

        $this->dehydrateStateUsing(static function (mixed $state): ?string {
            if (blank($state)) {
                return null;
            }

            if ($state instanceof CarbonInterface) {
                return $state->format('H:i');
            }

            try {
                return Carbon::parse((string) $state)->format('H:i');
            } catch (\Throwable) {
                return (string) $state;
            }
        });

        $this->rule(static fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            if (blank($value)) {
                return;
            }

            if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', trim((string) $value))) {
                $fail('Please select a valid time.');
            }
        });
    }

    public function clearable(bool|Closure|null $condition = true): static
    {
        $this->isClearable = $condition;

        return $this;
    }

    public function isClearable(): bool
    {
        $explicit = $this->evaluate($this->isClearable);

        if ($explicit !== null) {
            return (bool) $explicit;
        }

        return ! $this->isRequired();
    }
}
