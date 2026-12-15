<?php

declare(strict_types=1);

namespace CyberSeal\ZiaListLint;

/**
 * Validates and normalizes URL/domain lists before they are imported
 * into Zscaler Internet Access (ZIA) custom URL categories.
 */
final class Linter
{
    private const HOST_PATTERN = '/^\.?([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

    /**
     * Normalize one entry. Returns null for blank lines and comments.
     * Throws InvalidArgumentException when the entry is not a valid domain or URL.
     */
    public static function normalize(string $entry): ?string
    {
        $entry = trim($entry);
        if ($entry === '' || $entry[0] === '#') {
            return null;
        }

        // Drop scheme, query string and fragment.
        $entry = preg_replace('#^[a-z][a-z0-9+.\-]*://#i', '', $entry) ?? $entry;
        $entry = preg_split('/[?#]/', $entry, 2)[0];

        $parts = explode('/', $entry, 2);
        $host = strtolower($parts[0]);
        $path = isset($parts[1]) ? rtrim($parts[1], '/') : '';

        // Drop an optional port.
        $host = preg_replace('/:\d{1,5}$/', '', $host) ?? $host;

        if (!preg_match(self::HOST_PATTERN, $host)) {
            throw new \InvalidArgumentException("Invalid host: {$host}");
        }

        return $path === '' ? $host : $host . '/' . $path;
    }

    /**
     * Lint a list of lines.
     *
     * @param iterable<string> $lines
     * @return array{valid: string[], invalid: array<int, array{line: int, entry: string, reason: string}>, duplicates: string[]}
     */
    public static function lint(iterable $lines): array
    {
        $valid = [];
        $invalid = [];
        $duplicates = [];
        $seen = [];
        $lineNo = 0;

        foreach ($lines as $raw) {
            $lineNo++;
            try {
                $clean = self::normalize((string) $raw);
            } catch (\InvalidArgumentException $e) {
                $invalid[] = ['line' => $lineNo, 'entry' => trim((string) $raw), 'reason' => $e->getMessage()];
                continue;
            }

            if ($clean === null) {
                continue;
            }
            if (isset($seen[$clean])) {
                $duplicates[] = $clean;
                continue;
            }
            $seen[$clean] = true;
            $valid[] = $clean;
        }

        return ['valid' => $valid, 'invalid' => $invalid, 'duplicates' => $duplicates];
    }
}
