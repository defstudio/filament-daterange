<?php

namespace DefStudio\FilamentDaterange;

use Filament\Support\Assets\AlpineComponent;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class FilamentDaterangeServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('filament-daterange')
            ->hasTranslations()
            ->hasViews();
    }

    public function packageBooted(): void
    {
        FilamentAsset::register([
            AlpineComponent::make('date-range-picker', __DIR__ . '/../resources/dist/date-range-picker.js'),
            Css::make('date-range-picker', __DIR__ . '/../resources/dist/date-range-picker.css'),
        ], 'def-studio/filament-daterange');
    }
}
