<?php
declare(strict_types=1);

/** Encode data for the output context using PHP's maintained APIs. */
final class CourseOutput
{
    public static function text(mixed $value): string
    {
        if ($value === null) {
            $value = '';
        }
        if (!is_scalar($value)) {
            throw new InvalidArgumentException('View text must be a scalar value.');
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function javascript(mixed $value): string
    {
        return json_encode($value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }

    public static function url(mixed $value): string
    {
        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_URL) === false) {
            return '#';
        }
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return '#';
        }
        return self::text($value);
    }
}
