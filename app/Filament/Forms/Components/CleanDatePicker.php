<?php

namespace App\Filament\Forms\Components;

use Carbon\CarbonInterface;
use Closure;
use Filament\Forms\Components\Concerns\CanBeReadOnly;
use Filament\Forms\Components\Concerns\HasPlaceholder;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\StateCasts\Contracts\StateCast;
use Filament\Schemas\Components\StateCasts\DateTimeStateCast;
use Filament\Support\Concerns\HasExtraAlpineAttributes;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Support\Carbon;

class CleanDatePicker extends Field
{
    use CanBeReadOnly;
    use HasExtraAlpineAttributes;
    use HasPlaceholder;

    /**
     * @var view-string
     */
    protected string $view = 'filament.forms.components.clean-date-picker';

    protected CarbonInterface|string|Closure|null $minDate = null;

    protected CarbonInterface|string|Closure|null $maxDate = null;

    protected bool|Closure|null $isClearable = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->placeholder('Select a date');

        $this->rule('date');
    }

    /**
     * @return array<StateCast>
     */
    public function getDefaultStateCasts(): array
    {
        return [
            ...parent::getDefaultStateCasts(),
            app(DateTimeStateCast::class, [
                'format' => 'Y-m-d',
                'internalFormat' => 'Y-m-d',
                'timezone' => FilamentTimezone::get(),
            ]),
        ];
    }

    public function minDate(CarbonInterface|string|Closure|null $date): static
    {
        $this->minDate = $date;

        return $this;
    }

    public function maxDate(CarbonInterface|string|Closure|null $date): static
    {
        $this->maxDate = $date;

        return $this;
    }

    public function clearable(bool|Closure|null $condition = true): static
    {
        $this->isClearable = $condition;

        return $this;
    }

    public function getMinDate(): ?string
    {
        $date = $this->evaluate($this->minDate);

        if (blank($date)) {
            return null;
        }

        try {
            return ($date instanceof CarbonInterface ? $date : Carbon::parse((string) $date))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    public function getMaxDate(): ?string
    {
        $date = $this->evaluate($this->maxDate);

        if (blank($date)) {
            return null;
        }

        try {
            return ($date instanceof CarbonInterface ? $date : Carbon::parse((string) $date))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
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
