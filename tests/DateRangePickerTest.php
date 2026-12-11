<?php

use DefStudio\FilamentDaterange\Forms\Components\DateRangePicker;
use DefStudio\FilamentDaterange\Tests\Fixtures\RangeForm;
use Livewire\Livewire;

it('loads and saves a civil date range through a Filament form', function () {
    $range = ['from' => '2024-02-29', 'to' => '2024-03-01'];

    Livewire::test(RangeForm::class, ['initialRange' => $range])
        ->assertSee('Select a date range')
        ->assertSet('data.period', $range)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved.period', $range)
        ->set('data.period', ['from' => '2024-04-04', 'to' => '2024-04-04'])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved.period', ['from' => '2024-04-04', 'to' => '2024-04-04'])
        ->set('data.period', ['from' => null, 'to' => null])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('saved.period', null);
});

it('rejects invalid or incomplete form ranges', function (mixed $range) {
    Livewire::test(RangeForm::class)
        ->set('data.period', $range)
        ->call('save')
        ->assertHasErrors(['data.period']);
})->with([
    'end only' => [['to' => '2024-04-01']],
    'start only' => [['from' => '2024-04-01']],
    'reversed' => [['from' => '2024-04-02', 'to' => '2024-04-01']],
    'invalid date' => [['from' => '2025-02-29', 'to' => '2025-03-01']],
    'non-canonical date' => [['from' => '2024-2-29', 'to' => '2024-03-01']],
    'unexpected input' => ['2024-04-01'],
]);

it('rejects an empty required range', function (mixed $range) {
    Livewire::test(RangeForm::class, ['required' => true])
        ->set('data.period', $range)
        ->call('save')
        ->assertHasErrors(['data.period']);
})->with([
    'null' => [null],
    'empty array' => [[]],
    'empty bounds' => [['from' => null, 'to' => null]],
]);

test('the picker renders complete valid presets and can hide clearing controls', function () {
    DateRangePicker::configureUsing(
        fn (DateRangePicker $picker) => $picker
            ->ranges(fn (): array => [
                'Leap day' => ['from' => '2024-02-29', 'to' => '2024-02-29'],
                'Invalid shortcut' => ['from' => '2024-02-30', 'to' => '2024-03-01'],
                'Incomplete shortcut' => ['from' => '2024-02-29'],
            ])
            ->disableClear(fn (): bool => true),
        fn () => Livewire::test(RangeForm::class)
            ->assertSee('Leap day')
            ->assertDontSee('Invalid shortcut')
            ->assertDontSee('Incomplete shortcut')
            ->assertDontSeeHtml('clearEndpoint(')
            ->assertDontSeeHtml('clearRange()'),
    );

    Livewire::test(RangeForm::class)
        ->assertSeeHtml('clearEndpoint(')
        ->assertSeeHtml('clearRange()');
});
