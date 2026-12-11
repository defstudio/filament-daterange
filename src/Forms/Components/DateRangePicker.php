<?php

namespace DefStudio\FilamentDaterange\Forms\Components;

use Closure;
use DefStudio\FilamentDaterange\Support\DateRange;
use Filament\Forms\Components\Field;

class DateRangePicker extends Field
{
    protected string $view = 'filament-daterange::forms.components.date-range-picker';

    protected bool | Closure $allowsOpenEnded = false;

    protected bool | Closure $isClearDisabled = false;

    /** @var array<string, array{from: string, to: string}> | Closure */
    protected array | Closure $ranges = [];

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

    public function disableClear(bool | Closure $condition = true): static
    {
        $this->isClearDisabled = $condition;

        return $this;
    }

    public function isClearDisabled(): bool
    {
        return $this->evaluate($this->isClearDisabled);
    }

    /** @param array<string, array{from: string, to: string}> | Closure $ranges */
    public function ranges(array | Closure $ranges): static
    {
        $this->ranges = $ranges;

        return $this;
    }

    /** @return array<string, array{from: string, to: string}> */
    public function getRanges(): array
    {
        return array_filter(
            $this->evaluate($this->ranges),
            static function (mixed $value): bool {
                $range = DateRange::parse($value);

                return ($range['from'] ?? null) !== null && ($range['to'] ?? null) !== null;
            },
        );
    }
}
