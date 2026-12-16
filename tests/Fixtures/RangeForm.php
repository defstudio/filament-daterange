<?php

namespace DefStudio\FilamentDaterange\Tests\Fixtures;

use DefStudio\FilamentDaterange\Forms\Components\DateRangePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Livewire\Component;

class RangeForm extends Component implements HasForms
{
    use InteractsWithForms;

    public array $data = [];

    public array $saved = [];

    public bool $required = false;

    public ?array $initialRange = null;

    public function mount(): void
    {
        $this->form->fill(['period' => $this->initialRange]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([DateRangePicker::make('period')->required($this->required)])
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
