<?php

namespace DefStudio\FilamentDaterange\Tests\Fixtures;

use DefStudio\FilamentDaterange\Forms\Components\DateRangePicker;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

class RangeForm extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public array $data = [];

    public array $saved = [];

    public bool $required = false;

    public ?array $initialRange = null;

    public function mount(): void
    {
        $this->form->fill(['period' => $this->initialRange]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([DateRangePicker::make('period')->required($this->required)])
            ->statePath('data');
    }

    public function save(): void
    {
        $this->saved = $this->form->getState();
    }

    public function render(): string
    {
        return '<form wire:submit="save">{{ $this->form }} <button type="submit">Save period</button> <output>{{ json_encode($saved) }}</output></form>';
    }
}
