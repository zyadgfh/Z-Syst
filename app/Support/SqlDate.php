<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Cross-database SQL date helpers.
 *
 * Production runs on PostgreSQL (Supabase), CI and local development run on
 * sqlite, and the project began on MySQL. Date functions are dialect specific
 * in all three: DATE_FORMAT/MONTHNAME exist only in MySQL, strftime only in
 * sqlite, to_char/EXTRACT only in PostgreSQL. Every raw date projection goes
 * through this helper, and MySqlOnlySqlTest fails the build when a
 * dialect-only function reappears in a query.
 */
class SqlDate
{
    /**
     * MySQL DATE_FORMAT tokens mapped to the PostgreSQL to_char pattern that
     * renders the same text. A token missing here is rejected rather than
     * handed to to_char as a pattern it would silently misread.
     */
    private const POSTGRES_TOKENS = [
        '%Y' => 'YYYY',
        '%y' => 'YY',
        '%m' => 'MM',
        '%c' => 'FMMM',
        '%d' => 'DD',
        '%e' => 'FMDD',
        '%H' => 'HH24',
        '%k' => 'FMHH24',
        '%h' => 'HH12',
        '%I' => 'HH12',
        '%l' => 'FMHH12',
        '%i' => 'MI',
        '%s' => 'SS',
        '%S' => 'SS',
        '%p' => 'AM',
        '%M' => 'FMMonth',
        '%b' => 'Mon',
        '%W' => 'FMDay',
        '%a' => 'Dy',
        '%j' => 'DDD',
        '%w' => 'D',
        '%T' => 'HH24:MI:SS',
        '%r' => 'HH12:MI:SS AM',
        '%%' => '%',
    ];

    /** Month names as MySQL's MONTHNAME() rendered them: English, full. */
    private const MONTH_NAMES = [
        1 => 'January',
        2 => 'February',
        3 => 'March',
        4 => 'April',
        5 => 'May',
        6 => 'June',
        7 => 'July',
        8 => 'August',
        9 => 'September',
        10 => 'October',
        11 => 'November',
        12 => 'December',
    ];

    /**
     * Build a driver-appropriate SQL expression formatting a date column.
     *
     * $format uses MySQL DATE_FORMAT patterns (e.g. '%Y-%m-%d'); sqlite's
     * strftime understands the same patterns, and they are translated for
     * PostgreSQL's to_char.
     */
    public static function format(string $column, string $format): string
    {
        return self::formatFor(self::driver(), $column, $format);
    }

    /**
     * Same as format(), for an explicit driver name.
     *
     * Kept separate so the PostgreSQL and MySQL branches can be asserted
     * without a live connection to either.
     */
    public static function formatFor(string $driver, string $column, string $format): string
    {
        // F-07: both arguments are interpolated into raw SQL below, so a
        // future caller passing request input would get SQL injection. Only
        // benign DATE_FORMAT tokens and plain identifiers are allowed.
        self::assertSafeFormat($format);
        self::assertSafeColumn($column);

        return match ($driver) {
            'sqlite' => sprintf("strftime('%s', %s)", $format, $column),
            'pgsql' => sprintf("to_char(%s, '%s')", $column, self::postgresPattern($format)),
            default => sprintf("DATE_FORMAT(%s, '%s')", $column, $format),
        };
    }

    /**
     * Calendar year of a date column, as an integer, on every driver.
     *
     * YEAR() is MySQL and sqlite only — PostgreSQL rejects it outright — so
     * group-by-year queries must not spell it themselves.
     */
    public static function year(string $column, ?string $driver = null): string
    {
        self::assertSafeColumn($column);

        return match ($driver ?? self::driver()) {
            'sqlite' => sprintf("CAST(strftime('%%Y', %s) AS INTEGER)", $column),
            'pgsql' => sprintf('EXTRACT(YEAR FROM %s)::int', $column),
            default => sprintf('YEAR(%s)', $column),
        };
    }

    /**
     * Calendar month of a date column, as an integer 1-12, on every driver.
     *
     * MONTH() is MySQL and sqlite only; PostgreSQL needs EXTRACT.
     */
    public static function month(string $column, ?string $driver = null): string
    {
        self::assertSafeColumn($column);

        return match ($driver ?? self::driver()) {
            'sqlite' => sprintf("CAST(strftime('%%m', %s) AS INTEGER)", $column),
            'pgsql' => sprintf('EXTRACT(MONTH FROM %s)::int', $column),
            default => sprintf('MONTH(%s)', $column),
        };
    }

    /**
     * The English month name MySQL's MONTHNAME() would have returned.
     *
     * No driver can produce this portably — sqlite has no month names at all —
     * so the name is resolved in PHP from the month number.
     */
    public static function monthName(int $month): string
    {
        return self::MONTH_NAMES[$month] ?? '';
    }

    private static function postgresPattern(string $format): string
    {
        $pattern = '';
        $length = strlen($format);

        for ($i = 0; $i < $length; $i++) {
            if ($format[$i] !== '%') {
                $pattern .= $format[$i];

                continue;
            }

            $token = '%'.($format[$i + 1] ?? '');

            if (! isset(self::POSTGRES_TOKENS[$token])) {
                throw new \InvalidArgumentException('Unsupported SQL date format token: '.$token);
            }

            $pattern .= self::POSTGRES_TOKENS[$token];
            $i++;
        }

        return $pattern;
    }

    private static function assertSafeFormat(string $format): void
    {
        if (! preg_match('/^[%A-Za-z0-9_\-\s]+$/', $format)) {
            throw new \InvalidArgumentException('Unsafe SQL date format: '.$format);
        }
    }

    private static function assertSafeColumn(string $column): void
    {
        if (! preg_match('/^[A-Za-z0-9_]+$/', $column)) {
            throw new \InvalidArgumentException('Unsafe SQL date column: '.$column);
        }
    }

    private static function driver(): string
    {
        return DB::connection()->getDriverName();
    }
}
