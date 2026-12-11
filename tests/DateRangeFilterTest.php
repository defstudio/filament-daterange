<?php

use DefStudio\FilamentDaterange\Tables\Filters\DateRangeFilter;
use DefStudio\FilamentDaterange\Tests\Fixtures\RangeRecord;
use DefStudio\FilamentDaterange\Tests\Fixtures\RangeTable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

beforeEach(function () {
    Schema::create('range_records', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->timestamp('created_at', 6)->nullable();
        $table->date('published_on')->nullable();
    });

    RangeRecord::query()->insert([
        ['name' => 'Before', 'created_at' => '2024-03-30 22:59:59.999999', 'published_on' => '2024-03-30'],
        ['name' => 'Start', 'created_at' => '2024-03-30 23:00:00', 'published_on' => '2024-03-31'],
        ['name' => 'End', 'created_at' => '2024-03-31 21:59:59.999999', 'published_on' => '2024-03-31 21:59:59.999999'],
        ['name' => 'After', 'created_at' => '2024-03-31 22:00:00', 'published_on' => '2024-04-01 00:00:00'],
        ['name' => 'Undated', 'created_at' => null, 'published_on' => null],
    ]);
});

it('uses local calendar boundaries during daylight saving time', function () {
    Livewire::test(RangeTable::class)
        ->assertCanSeeTableRecords(RangeRecord::all())
        ->set('tableDeferredFilters.created_at.range', ['from' => '2024-03-31', 'to' => '2024-03-31'])
        ->assertCanSeeTableRecords(RangeRecord::all())
        ->call('applyTableFilters')
        ->assertCanSeeTableRecords(RangeRecord::whereIn('name', ['Start', 'End'])->get())
        ->assertCanNotSeeTableRecords(RangeRecord::whereIn('name', ['Before', 'After', 'Undated'])->get())
        ->assertSee('Created at: Mar 31, 2024 – Mar 31, 2024')
        ->removeTableFilter('created_at')
        ->assertCanSeeTableRecords(RangeRecord::all())
        ->assertDontSee('Created at: Mar 31, 2024 – Mar 31, 2024');
});

it('applies one limit without deferring and resets the table filter', function (array $range, array $visible, array $hidden, string $indicator) {
    Livewire::test(RangeTable::class, ['deferFilters' => false])
        ->filterTable('created_at', ['range' => $range])
        ->assertCanSeeTableRecords(RangeRecord::whereIn('name', $visible)->get())
        ->assertCanNotSeeTableRecords(RangeRecord::whereIn('name', $hidden)->get())
        ->assertSee($indicator)
        ->resetTableFilters()
        ->assertCanSeeTableRecords(RangeRecord::all())
        ->assertDontSee($indicator);
})->with([
    'start only' => [
        ['from' => '2024-03-31', 'to' => null],
        ['Start', 'End', 'After'],
        ['Before', 'Undated'],
        'Created at: From Mar 31, 2024',
    ],
    'end only' => [
        ['from' => null, 'to' => '2024-03-31'],
        ['Before', 'Start', 'End'],
        ['After', 'Undated'],
        'Created at: Through Mar 31, 2024',
    ],
]);

it('compares DATE columns directly and supports a custom column', function () {
    Livewire::test(RangeTable::class)
        ->filterTable('publication', ['range' => ['from' => '2024-03-31', 'to' => '2024-03-31']])
        ->assertCanSeeTableRecords(RangeRecord::whereIn('name', ['Start', 'End'])->get())
        ->assertCanNotSeeTableRecords(RangeRecord::whereIn('name', ['Before', 'After', 'Undated'])->get());
});

it('ignores a malformed or inverted filter and hides its indicator', function (mixed $range) {
    $page = Livewire::test(RangeTable::class)
        ->filterTable('created_at', ['range' => $range])
        ->assertCanSeeTableRecords(RangeRecord::all());

    expect($page->instance()->getTable()->getFilter('created_at')->getIndicators())->toBe([]);
})->with([
    'empty' => [null],
    'string' => ['2024-03-31'],
    'nonexistent day' => [['from' => '2024-02-30', 'to' => '2024-03-31']],
    'reversed' => [['from' => '2024-04-01', 'to' => '2024-03-31']],
]);

it('converts boundaries to a configured storage timezone', function () {
    config(['app.timezone' => 'Europe/Rome']);
    $query = RangeRecord::query();

    DateRangeFilter::make('created_at')
        ->storageTimezone('America/New_York')
        ->apply($query, ['range' => ['from' => '2024-03-31', 'to' => '2024-03-31']]);

    $baseQuery = $query->getQuery();

    expect($baseQuery->getConnection()->prepareBindings($baseQuery->getBindings()))
        ->toBe(['2024-03-30 19:00:00', '2024-03-31 18:00:00']);
});

test('the filter passes its presets and clear option to the calendar', function () {
    DateRangeFilter::configureUsing(
        fn (DateRangeFilter $filter) => $filter
            ->ranges(['Last quarter' => ['from' => '2024-01-01', 'to' => '2024-03-31']])
            ->disableClear(),
        fn () => Livewire::test(RangeTable::class)
            ->assertSee('Last quarter')
            ->assertDontSeeHtml('clearEndpoint('),
    );
});
