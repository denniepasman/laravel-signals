<?php

declare(strict_types=1);

namespace Dennieos\LaravelSignals\Support;

/**
 * The log record's own context, sent as context.details (contract v1, additive; dennie-os#2355):
 * `Log::warning('AFAS call failed', ['connector' => 'x', 'status' => 500])`.
 *
 * Only what DennieOS accepts leaves the app: at most 10 keys of `[a-z0-9_]`, 1 to 40 characters
 * long, each with a string (at most 200 characters), a number or a boolean. Other keys and values
 * (arrays, objects, null) are dropped, never the whole entry. What is left goes through the
 * scrubber, so a key such as `password` keeps only `[redacted]` and personal data in a value goes.
 */
final class Details
{
    public const MAX_KEYS = 10;
    public const MAX_STRING_LENGTH = 200;
    private const KEY = '~^[a-z0-9_]{1,40}$~';

    /**
     * @param  array<array-key, mixed>  $context
     * @return array<string, string|int|float|bool>
     */
    public static function from(array $context): array
    {
        $kept = [];
        foreach ($context as $key => $value) {
            if (count($kept) >= self::MAX_KEYS) {
                break;
            }
            if (is_string($key) && preg_match(self::KEY, $key) === 1 && self::isScalar($value)) {
                $kept[$key] = $value;
            }
        }

        /** @var array<string, string|int|float|bool> */
        return Scrubber::context($kept, null, self::MAX_STRING_LENGTH);
    }

    private static function isScalar(mixed $value): bool
    {
        return is_string($value) || is_int($value) || is_bool($value) || (is_float($value) && is_finite($value));
    }
}
