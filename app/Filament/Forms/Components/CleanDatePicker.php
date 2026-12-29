<?php

namespace App\Filament\Forms\Components;

use App\Models\Employee;
use Carbon\CarbonInterface;
use Closure;
use Filament\Forms\Components\Concerns\CanBeReadOnly;
use Filament\Forms\Components\Concerns\HasAffixes;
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
    use HasAffixes;
    use HasExtraAlpineAttributes;
    use HasPlaceholder;

    /**
     * @var view-string
     */
    protected string $view = 'filament.forms.components.clean-date-picker';

    protected CarbonInterface|string|Closure|null $minDate = null;

    protected CarbonInterface|string|Closure|null $maxDate = null;

    protected bool|Closure|null $isClearable = null;

    protected string|Closure|null $format = null;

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
        $inner = app(DateTimeStateCast::class, [
            'format' => $this->getFormat(),
            'internalFormat' => 'Y-m-d',
            'timezone' => FilamentTimezone::get(),
        ]);

        return [
            ...parent::getDefaultStateCasts(),
            new class($inner, $this->getFormat()) implements StateCast
            {
                public function __construct(
                    private DateTimeStateCast $inner,
                    private string $format,
                ) {}

                public function get(mixed $state): mixed
                {
                    return $this->inner->get($state);
                }

                public function set(mixed $state): mixed
                {
                    if (is_string($state) && str_contains($state, ',')) {
                        try {
                            $exact = Carbon::createFromFormat($this->format, $state, config('app.timezone'));
                            if ($exact !== false) {
                                return $exact->setTimezone(FilamentTimezone::get())->format('Y-m-d');
                            }
                        } catch (\Throwable) {
                            $parsed = Employee::parseDateValue($state);
                            if ($parsed !== null) {
                                return $parsed->format('Y-m-d');
                            }
                        }
                    }

                    return $this->inner->set($state);
                }
            },
        ];
    }

    public function format(string|Closure|null $format): static
    {
        $this->format = $format;

        return $this;
    }

    public function getFormat(): string
    {
        return (string) ($this->evaluate($this->format) ?? 'Y-m-d');
    }

    public function native(bool|Closure $condition = true): static
    {
        return $this;
    }

    public function displayFormat(string|Closure|null $format): static
    {
        return $this;
    }

    public function closeOnDateSelection(bool|Closure $condition = true): static
    {
        return $this;
    }

    public function weekStartsOnSunday(): static
    {
        return $this;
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
