# Filament Date Range

[![Latest Version on Packagist](https://img.shields.io/packagist/v/defstudio/filament-daterange.svg?style=flat-square)](https://packagist.org/packages/defstudio/filament-daterange)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/defstudio/filament-daterange/tests.yml?branch=3.x&label=tests&style=flat-square)](https://github.com/defstudio/filament-daterange/actions/workflows/tests.yml)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/defstudio/filament-daterange/fix-code-style.yml?branch=3.x&label=code%20style&style=flat-square)](https://github.com/defstudio/filament-daterange/actions/workflows/fix-code-style.yml)
[![Total Downloads](https://img.shields.io/packagist/dt/defstudio/filament-daterange.svg?style=flat-square)](https://packagist.org/packages/defstudio/filament-daterange)

Choose a start and end date in one calendar, or use the same picker to filter a Filament table by date. This branch supports Filament 3.3 and later in the 3.x series.

## Installation

The minimum supported PHP version is 8.3.

```bash
composer require "defstudio/filament-daterange:^3.0"
php artisan filament:assets
```

Laravel discovers the package automatically. The asset command publishes the calendar's JavaScript and CSS to the application's public directory. Run it when deploying a new version of the package.

## Form field

<img src="images/date-range-picker-en.png" width="460" alt="Form field with a March date range selected and the From and To controls visible">

```php
use DefStudio\FilamentDaterange\Forms\Components\DateRangePicker;

DateRangePicker::make('period')
    ->label('Booking period')
    ->required();
```

An empty optional field saves as `null`. A filled field saves as an array of civil dates in `YYYY-MM-DD` format.

```php
['from' => '2024-03-30', 'to' => '2024-04-02']
```

To persist the value in one Eloquent attribute, use a nullable JSON column in your application and cast the attribute to `array`. The same array works for defaults and when filling an existing record. Use `allowOpenEnded()` when a form should accept a single date. The missing endpoint is then `null`.

## Table filter

<img src="images/date-range-filter-en.png" width="790" alt="Filament table filtered by a date range, with the selected range and clear button visible">

```php
use DefStudio\FilamentDaterange\Tables\Filters\DateRangeFilter;

return $table->filters([
    DateRangeFilter::make('created_at'),

    DateRangeFilter::make('publication')
        ->label('Publication date')
        ->column('published_on')
        ->dateOnly(),
]);
```

The filter uses its name as the column by default. With **From** alone, it includes that day and later days. With **To** alone, it includes that day and earlier days. With both, it includes both days and the days between them. The filter follows the table's apply and reset behavior.

For timestamp columns, the filter interprets dates in the application timezone and assumes the stored timestamps are UTC. It includes the start of **From** and compares against the start of the day after **To**, so it includes fractional seconds on the final day. Set the timezones explicitly when your application uses a different convention.

```php
DateRangeFilter::make('created_at')
    ->timezone('Europe/Rome')
    ->storageTimezone('UTC');
```

Use `dateOnly()` for SQL `DATE` columns. The filter compares the calendar dates directly.

## Preset ranges

Use `ranges()` on a picker or table filter to add a shortcut for a complete period. Labels are the array keys and both dates use ISO format. Pass a closure for presets that change with the current date.

```php
DateRangePicker::make('period')
    ->ranges([
        'First quarter' => ['from' => '2024-01-01', 'to' => '2024-03-31'],
    ])
    ->disableClear();
```

When a range has a start or end date, the field shows a clear button in place of the calendar icon. `disableClear()` hides this button and the controls for clearing individual dates. Use `required()` on a form field to require a complete range at submission. A table filter can still be cleared through Filament's table reset.

## Development

```bash
npm install
npm run build
composer test
composer analyse
```

## Releases

Create release tags such as `3.0.0` from the `3.x` branch. The release workflow updates this branch’s changelog. When publishing on GitHub, keep the 5.x release marked as latest.

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](.github/SECURITY.md) on how to report security vulnerabilities.

## Credits

- [Fabio Ivona](https://github.com/fabio-ivona)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
