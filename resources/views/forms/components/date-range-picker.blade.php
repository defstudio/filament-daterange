@php
    use Filament\Support\Facades\FilamentAsset;
    use Illuminate\Contracts\Support\Htmlable;
    use Illuminate\Support\Js;

    $id = $getId();
    $statePath = $getStatePath();
    $isDisabled = $isDisabled();
    $isInvalid = $errors->has($statePath);
    $ranges = $getRanges();
    $presetRanges = array_values($ranges);
    $clearDisabled = $isClearDisabled();
    $label = $getLabel();
    $labelText = $label instanceof Htmlable ? trim(strip_tags($label->toHtml())) : $label;
    $labels = [
        'placeholder' => __('filament-daterange::daterange.placeholder'),
        'since' => __('filament-daterange::daterange.since'),
        'until' => __('filament-daterange::daterange.until'),
    ];
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        {{ $getExtraAttributeBag()->class(['fi-date-range']) }}
        wire:key="{{ $id }}-{{ sha1(serialize([$ranges, $clearDisabled])) }}"
        x-load
        x-load-src="{{ FilamentAsset::getAlpineComponentSrc('date-range-picker', 'def-studio/filament-daterange') }}"
        x-data="dateRangePicker({
            state: $wire.{{ $applyStateBindingModifiers('$entangle(' . Js::from($statePath) . ')') }},
            locale: @js(app()->getLocale()),
            presetRanges: @js($presetRanges),
            clearDisabled: @js($clearDisabled),
            labels: @js($labels),
            autoFocus: @js($isAutofocused() && ! $isDisabled),
        })"
        x-on:keydown.escape="escape($event)"
        x-on:dropdown-escape="escape($event)"
        x-on:focusout="if ($event.relatedTarget && ! $el.contains($event.relatedTarget) && isOpen()) close(false)"
    >
        <x-filament::input.wrapper :disabled="$isDisabled" :valid="! $isInvalid">
            <div class="fi-date-range-input">
                <button
                    id="{{ $id }}"
                    type="button"
                    x-ref="trigger"
                    class="fi-date-range-trigger"
                    aria-haspopup="dialog"
                    aria-controls="{{ $id }}-calendar"
                    aria-expanded="false"
                    @if ($isInvalid) aria-invalid="true" @endif
                    @disabled($isDisabled)
                    x-on:click="toggle()"
                    x-on:keydown.arrow-down.prevent.stop="if (! isOpen()) toggle()"
                    x-bind:aria-label="@js($labelText) + ', ' + summary"
                    x-bind:class="{ 'fi-date-range-placeholder': ! from && ! to }"
                >
                    <span wire:ignore x-text="summary">{{ $labels['placeholder'] }}</span>
                    <x-filament::icon
                        icon="heroicon-m-calendar-days"
                        class="fi-date-range-trigger-icon"
                        x-show="{{ $clearDisabled || $isDisabled ? 'true' : '! from && ! to' }}"
                    />
                </button>

                @if (! $clearDisabled && ! $isDisabled)
                    <x-filament::icon-button
                        icon="heroicon-m-x-mark"
                        color="gray"
                        size="sm"
                        class="fi-date-range-clear"
                        :label="__('filament-daterange::daterange.clear_range')"
                        style="display: none"
                        x-show="from || to"
                        x-on:click.stop="clearRange()"
                    />
                @endif
            </div>
        </x-filament::input.wrapper>

        <div
            wire:ignore
            x-ref="panel"
            x-float.placement.bottom-start.offset.flip.shift="{ offset: 8 }"
            id="{{ $id }}-calendar"
            role="dialog"
            aria-labelledby="{{ $id }}"
            class="fi-date-range-panel"
            style="display: none"
        >
            <div class="fi-date-range-endpoints">
                @foreach (['from', 'to'] as $side)
                    <div class="fi-date-range-endpoint" x-bind:class="{ 'fi-active': endpoint === @js($side) }">
                        <button
                            type="button"
                            x-on:click="selectEndpoint(@js($side))"
                            x-bind:aria-pressed="endpoint === @js($side)"
                        >
                            <span>{{ __('filament-daterange::daterange.' . $side) }}</span>
                            <strong x-show="{{ $side }}" x-text="formatDate({{ $side }})"></strong>
                        </button>

                        @unless ($clearDisabled)
                            <x-filament::icon-button
                                icon="heroicon-m-x-mark"
                                color="gray"
                                size="sm"
                                :label="__('filament-daterange::daterange.clear_' . $side)"
                                x-show="{{ $side }}"
                                :x-on:click="'clearEndpoint(' . Js::from($side) . ')'"
                            />
                        @endunless
                    </div>
                @endforeach
            </div>

            @if ($ranges !== [])
                <select
                    class="fi-date-range-presets"
                    aria-label="{{ __('filament-daterange::daterange.presets') }}"
                    x-on:change="selectPreset($event.target.value); $event.target.value = ''"
                >
                    <option value="">{{ __('filament-daterange::daterange.presets') }}</option>
                    @foreach (array_keys($ranges) as $index => $presetLabel)
                        <option value="{{ $index }}">{{ $presetLabel }}</option>
                    @endforeach
                </select>
            @endif

            <div class="fi-date-range-navigation">
                <x-filament::icon-button
                    icon="heroicon-m-chevron-left"
                    color="gray"
                    :label="__('filament-daterange::daterange.previous_month')"
                    x-on:click="setMonth(year, month - 1)"
                    x-bind:disabled="year === 1 && month === 0"
                />

                <select
                    id="{{ $id }}-month"
                    class="fi-date-range-month"
                    aria-label="{{ __('filament-forms::components.date_time_picker.month_select.label') }}"
                    x-on:change="setMonth(year, Number($event.target.value))"
                >
                    <template x-for="(label, index) in months" x-bind:key="index">
                        <option x-bind:value="index" x-bind:selected="index === month" x-text="label"></option>
                    </template>
                </select>
                <input
                    id="{{ $id }}-year"
                    class="fi-date-range-year"
                    type="number"
                    inputmode="numeric"
                    min="1"
                    max="9999"
                    aria-label="{{ __('filament-forms::components.date_time_picker.year_input.label') }}"
                    x-bind:value="year"
                    x-on:change="changeYear($event)"
                    x-on:keydown.enter.prevent="changeYear($event)"
                />

                <x-filament::icon-button
                    icon="heroicon-m-chevron-right"
                    color="gray"
                    :label="__('filament-daterange::daterange.next_month')"
                    x-on:click="setMonth(year, month + 1)"
                    x-bind:disabled="year === 9999 && month === 11"
                />
            </div>

            <div class="fi-date-range-sr-only" aria-live="polite" x-text="monthLabel"></div>
            <div role="grid" aria-multiselectable="true" x-bind:aria-label="monthLabel">
                <div role="row" class="fi-date-range-weekdays">
                    <template x-for="day in weekdays" x-bind:key="day.long">
                        <span role="columnheader" x-bind:aria-label="day.long" x-text="day.short"></span>
                    </template>
                </div>

                <template x-for="(week, row) in weeks" x-bind:key="row">
                    <div role="row" class="fi-date-range-week">
                        <template x-for="(day, column) in week" x-bind:key="day?.key ?? column">
                            <div
                                role="gridcell"
                                x-bind:aria-selected="day ? (day.key === from || day.key === to || isInRange(day.key)) : null"
                                x-bind:class="{ 'fi-in-range': day && isInRange(day.key) }"
                            >
                                <template x-if="day">
                                    <button
                                        type="button"
                                        class="fi-date-range-day"
                                        x-bind:class="{ 'fi-selected': day.key === from || day.key === to }"
                                        x-bind:data-date="day.key"
                                        x-bind:aria-label="day.label"
                                        x-bind:aria-current="day.key === today ? 'date' : null"
                                        x-bind:aria-disabled="isUnavailable(day.key)"
                                        x-bind:tabindex="day.key === focusedDate ? 0 : -1"
                                        x-on:focus="focusedDate = day.key"
                                        x-on:click="selectDay(day.key)"
                                        x-on:keydown="handleDayKey($event)"
                                        x-text="day.number"
                                    ></button>
                                </template>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-dynamic-component>
