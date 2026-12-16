<?php

namespace DefStudio\FilamentDaterange\Tests\Fixtures;

use DefStudio\FilamentDaterange\Tables\Filters\DateRangeFilter;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;

class RangeTable extends Component implements HasForms, HasTable
{
    use InteractsWithForms;
    use InteractsWithTable;

    public bool $deferFilters = true;

    public function table(Table $table): Table
    {
        return $table
            ->query(RangeRecord::query())
            ->columns([TextColumn::make('name')])
            ->filters([
                DateRangeFilter::make('created_at')->timezone('Europe/Rome'),
                DateRangeFilter::make('publication')->column('published_on')->dateOnly(),
            ])
            ->deferFilters($this->deferFilters);
    }

    public function render(): string
    {
        return '<div>{{ $this->table }}</div>';
    }
}
