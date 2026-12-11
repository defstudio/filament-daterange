<?php

namespace DefStudio\FilamentDaterange\Tables\Filters;

use Carbon\CarbonImmutable;
use Closure;
use DefStudio\FilamentDaterange\Forms\Components\DateRangePicker;
use DefStudio\FilamentDaterange\Support\DateRange;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\Indicator;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;

class DateRangeFilter extends BaseFilter
{
    protected string | Closure | null $column = null;

    protected bool | Closure $isDateOnly = false;

    protected string | Closure | null $timezone = null;

    protected string | Closure $storageTimezone = 'UTC';

    protected bool | Closure $isClearDisabled = false;

    /** @var array<string, array{from: string, to: string}> | Closure */
    protected array | Closure $ranges = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->schema(fn (): array => [
            DateRangePicker::make('range')
                ->label($this->getLabel())
                ->allowOpenEnded()
                ->ranges(fn (): array => $this->evaluate($this->ranges))
                ->disableClear(fn (): bool => $this->evaluate($this->isClearDisabled)),
        ]);

        $this->query(function (Builder $query, array $data): void {
            $range = DateRange::parse($data['range'] ?? null);

            if ($range === null || ($range['from'] === null && $range['to'] === null)) {
                return;
            }

            $column = $query->qualifyColumn($this->evaluate($this->column) ?? $this->getName());
            $dateOnly = $this->evaluate($this->isDateOnly);

            if ($range['from'] !== null) {
                $query->where($column, '>=', $dateOnly ? $range['from'] : $this->midnight($range['from']));
            }

            if ($range['to'] !== null) {
                $this->applyUpperBound($query, $column, $range['to'], $dateOnly);
            }
        });

        $this->indicateUsing(function (array $data): ?Indicator {
            $range = DateRange::parse($data['range'] ?? null);

            if ($range === null || ($range['from'] === null && $range['to'] === null)) {
                return null;
            }

            $label = match (true) {
                $range['from'] === null => __('filament-daterange::daterange.until', ['date' => $this->formatDate($range['to'])]),
                $range['to'] === null => __('filament-daterange::daterange.since', ['date' => $this->formatDate($range['from'])]),
                default => $this->formatDate($range['from']) . ' – ' . $this->formatDate($range['to']),
            };

            $filterLabel = $this->getLabel();

            if ($filterLabel instanceof Htmlable) {
                $filterLabel = html_entity_decode(strip_tags($filterLabel->toHtml()), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }

            return Indicator::make($filterLabel . ': ' . $label);
        });
    }

    public function column(string | Closure | null $column): static
    {
        $this->column = $column;

        return $this;
    }

    public function dateOnly(bool | Closure $condition = true): static
    {
        $this->isDateOnly = $condition;

        return $this;
    }

    public function timezone(string | Closure | null $timezone): static
    {
        $this->timezone = $timezone;

        return $this;
    }

    public function storageTimezone(string | Closure $timezone): static
    {
        $this->storageTimezone = $timezone;

        return $this;
    }

    /** @param array<string, array{from: string, to: string}> | Closure $ranges */
    public function ranges(array | Closure $ranges): static
    {
        $this->ranges = $ranges;

        return $this;
    }

    public function disableClear(bool | Closure $condition = true): static
    {
        $this->isClearDisabled = $condition;

        return $this;
    }

    /** @param Builder<*> $query */
    protected function applyUpperBound(Builder $query, string $column, string $date, bool $dateOnly): void
    {
        if (! $dateOnly) {
            $query->where($column, '<', $this->midnight($date, nextDay: true));

            return;
        }

        if ($query->getModel()->getConnection()->getDriverName() !== 'sqlite') {
            $query->where($column, '<=', $date);

            return;
        }

        // SQLite can store timestamps as text even in DATE columns.
        if ($date === '9999-12-31') {
            $query->whereDate($column, '<=', $date);

            return;
        }

        $query->where($column, '<', CarbonImmutable::parse($date, 'UTC')->addDay()->toDateString());
    }

    protected function midnight(string $date, bool $nextDay = false): CarbonImmutable
    {
        if ($nextDay) {
            $date = CarbonImmutable::parse($date, 'UTC')->addDay()->toDateString();
        }

        return CarbonImmutable::parse($date, $this->evaluate($this->timezone) ?? config('app.timezone'))
            ->setTimezone($this->evaluate($this->storageTimezone));
    }

    protected function formatDate(string $date): string
    {
        return CarbonImmutable::parse($date, 'UTC')->locale(app()->getLocale())->isoFormat('ll');
    }
}
