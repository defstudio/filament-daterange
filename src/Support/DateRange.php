<?php

namespace DefStudio\FilamentDaterange\Support;

/** @internal */
final class DateRange
{
    /**
     * @return array{from: ?string, to: ?string}|null Null represents invalid input.
     */
    public static function parse(mixed $value): ?array
    {
        $empty = ['from' => null, 'to' => null];

        if ($value === null) {
            return $empty;
        }

        if (! is_array($value) || array_diff_key($value, $empty) !== []) {
            return null;
        }

        $range = $value + $empty;

        foreach ($range as $date) {
            if ($date === null) {
                continue;
            }

            if (! is_string($date) || ! preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts)) {
                return null;
            }

            if (! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
                return null;
            }
        }

        if ($range['from'] !== null && $range['to'] !== null && $range['from'] > $range['to']) {
            return null;
        }

        return $range;
    }
}
