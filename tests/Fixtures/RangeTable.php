<?php

namespace DefStudio\FilamentDaterange\Tests\Fixtures;

use DefStudio\FilamentDaterange\Tables\Filters\DateRangeFilter;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;

class RangeTable extends Component implements HasActions, HasSchemas, HasTable
{
    use InteractsWithActions;
    use InteractsWithSchemas;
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
