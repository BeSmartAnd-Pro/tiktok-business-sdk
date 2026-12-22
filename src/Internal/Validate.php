<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Internal;

use InvalidArgumentException;

final class Validate
{
    public static function text(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException($field . ' must not be empty.');
        }
    }

    /** @param array<array-key, string> $values */
    public static function strings(array $values, string $field, int $maximum = 1000): void
    {
        if (!array_is_list($values) || $values === [] || count($values) > $maximum) {
            throw new InvalidArgumentException($field . ' must be a non-empty list within the supported limit.');
        }

        foreach ($values as $value) {
            self::text($value, $field);
        }
    }

    public static function budget(float|null $value): void
    {
        if ($value !== null && (!is_finite($value) || $value <= 0)) {
            throw new InvalidArgumentException('Budget must be finite and positive.');
        }
    }
}
