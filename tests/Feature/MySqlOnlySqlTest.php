<?php

namespace Tests\Feature;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Tests\TestCase;

/**
 * Static guard against dialect-only SQL creeping back in.
 *
 * Production is PostgreSQL (Supabase); CI also runs sqlite; the project began on
 * MySQL. A function that exists in only one of them is not a style issue — it is
 * an HTTP 500 on the other drivers. MONTHNAME() in the dashboard chart,
 * DATE_FORMAT() in the statistics endpoints and YEAR() in purchase trends all
 * shipped that way while the sqlite suite stayed green, so the build now fails
 * when one of them reappears outside the helper that owns the translation.
 *
 * Dialect-specific SQL belongs in App\Support\SqlDate, or behind an explicit
 * driver check, never inline in a query.
 *
 * Only string literals are inspected, so a helper call such as
 * SqlDate::month($column) or a translation string such as "day(s)" is never a
 * hit. The four names that are also ordinary English words (YEAR, MONTH, DAY,
 * HOUR) are matched case-sensitively inside SQL, which in this repository is
 * written in upper case.
 */
class MySqlOnlySqlTest extends TestCase
{
    /** Functions that exist only in MySQL, or only in MySQL and sqlite. */
    private const FORBIDDEN_FUNCTIONS = [
        'MONTHNAME', 'DAYNAME', 'DATE_FORMAT', 'STR_TO_DATE', 'IFNULL', 'GROUP_CONCAT',
        'FIND_IN_SET', 'SQL_CALC_FOUND_ROWS', 'UNIX_TIMESTAMP', 'FROM_UNIXTIME',
        'DAYOFWEEK', 'LAST_INSERT_ID', 'strftime', 'julianday',
        'DATE_ADD', 'DATE_SUB', 'DATEDIFF', 'TIMESTAMPDIFF', 'CURDATE', 'CURTIME',
    ];

    /** Functions whose names are also English words: upper-case SQL only. */
    private const FORBIDDEN_SQL_FUNCTIONS = ['YEAR', 'MONTH', 'DAY', 'HOUR'];

    /** Statements that exist only in MySQL. */
    private const FORBIDDEN_PHRASES = [
        'ON DUPLICATE KEY',
        'INSERT IGNORE',
        'REPLACE INTO',
        'USE INDEX',
    ];

    /**
     * Files that may name a dialect-only construct, and why.
     *
     * @var array<string,string>
     */
    private const ALLOWED = [
        'app/Support/SqlDate.php' => 'the dialect helper itself: it emits DATE_FORMAT for MySQL and strftime for sqlite by design',
        'app/Services/ForecastService.php' => 'weekday extraction is chosen per driver at runtime',
        'app/Services/QueryOptimizationService.php' => 'USE INDEX is applied only when the driver is MySQL',
    ];

    public function test_no_dialect_only_sql_outside_the_dialect_helper(): void
    {
        $violations = [];

        foreach ($this->phpFiles() as $relative => $path) {
            if (isset(self::ALLOWED[$relative])) {
                continue;
            }

            $sql = $this->stringLiterals($path);

            foreach (self::FORBIDDEN_FUNCTIONS as $function) {
                if (preg_match('/\b'.preg_quote($function, '/').'\s*\(/i', $sql) === 1) {
                    $violations[] = $relative.' calls '.$function.'()';
                }
            }

            foreach (self::FORBIDDEN_SQL_FUNCTIONS as $function) {
                if (preg_match('/\b'.$function.'\s*\(/', $sql) === 1) {
                    $violations[] = $relative.' calls '.$function.'()';
                }
            }

            foreach (self::FORBIDDEN_PHRASES as $phrase) {
                if (preg_match('/\b'.str_replace(' ', '\s+', preg_quote($phrase, '/')).'\b/i', $sql) === 1) {
                    $violations[] = $relative.' uses '.$phrase;
                }
            }
        }

        $this->assertSame(
            [],
            $violations,
            "Dialect-only SQL breaks the PostgreSQL production target. Move the expression into App\\Support\\SqlDate:\n"
            .implode("\n", $violations)
        );
    }

    /**
     * @return array<string,string> repository-relative path => absolute path
     */
    private function phpFiles(): array
    {
        $files = [];

        foreach (['app', 'Modules'] as $directory) {
            $root = base_path($directory);

            if (! is_dir($root)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
            );

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                // Blade templates are markup; they are not queries.
                if (str_ends_with($file->getFilename(), '.blade.php')) {
                    continue;
                }

                $files[str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname())] = $file->getPathname();
            }
        }

        return $files;
    }

    /**
     * Every string literal in the file, concatenated: SQL is only ever built
     * inside strings, so identifiers, comments and helper calls cannot trip it.
     */
    private function stringLiterals(string $path): string
    {
        $sql = '';

        foreach (token_get_all((string) file_get_contents($path)) as $token) {
            if (is_array($token) && in_array($token[0], [T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE], true)) {
                $sql .= $token[1]."\n";
            }
        }

        return $sql;
    }
}
