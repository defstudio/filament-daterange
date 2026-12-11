<?php

namespace DefStudio\FilamentDaterange\Forms\Components;

use Closure;
use DefStudio\FilamentDaterange\Support\DateRange;
use Filament\Forms\Components\Field;

class DateRangePicker extends Field
{
    protected string $view = 'filament-daterange::forms.components.date-range-picker';

    protected bool | Closure $allowsOpenEnded = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            $range = DateRange::parse($value);

            if ($range === null) {
                $fail(__('filament-daterange::daterange.invalid_range'));

                return;
            }

            $hasStart = $range['from'] !== null;
            $hasEnd = $range['to'] !== null;

            if ((! $hasStart && ! $hasEnd && $this->isRequired())
                || ($hasStart !== $hasEnd && ! $this->evaluate($this->allowsOpenEnded))) {
                $fail(__('filament-daterange::daterange.incomplete_range'));
            }
        });

        $this->dehydrateStateUsing(function (mixed $state): ?array {
            $range = DateRange::parse($state);

            return ($range['from'] ?? $range['to'] ?? null) === null ? null : $range;
        });
    }

    public function allowOpenEnded(bool | Closure $condition = true): static
    {
        $this->allowsOpenEnded = $condition;

        return $this;
    }
}
