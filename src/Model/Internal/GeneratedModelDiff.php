<?php

declare(strict_types=1);

namespace Freshsauce\Model\Internal;

/** @internal Compare generated PHP without executing the checked-in file or invoking a shell. */
final class GeneratedModelDiff
{
    public static function compare(string $path, string $generated): string
    {
        if ($path === '' || str_contains($path, '://') || strpbrk($path, "\r\n") !== false) {
            throw new \InvalidArgumentException('Expected a local file path for --check.');
        }
        $exists = file_exists($path) || is_link($path);
        if ($exists && (!is_file($path) || !is_readable($path))) {
            throw new \RuntimeException("Cannot read model file [$path].");
        }
        $current = $exists ? file_get_contents($path) : '';
        if ($current === false) {
            throw new \RuntimeException("Cannot read model file [$path].");
        }
        if ($current === $generated) {
            return '';
        }

        $old = self::lines($current);
        $new = self::lines($generated);
        // Patch readers split unquoted paths at whitespace and accept C-style escapes.
        $escaped = addcslashes($path, "\000..\037\"\\\177");
        $label = $escaped !== $path || str_contains($path, ' ') ? '"' . $escaped . '"' : $path;
        $from = $exists ? $label : '/dev/null';
        $diff = "--- $from\n+++ $label\n";

        // Generated declarations are unique. Match them in order so a new property,
        // its finders and its cast appear separately, without a quadratic diff table.
        $positions = [];
        foreach ($new as $index => $line) {
            $positions[$line] = isset($positions[$line]) ? -1 : $index;
        }
        $oldStart = $newStart = 0;
        foreach ($old as $index => $line) {
            $match = ($new[$newStart] ?? null) === $line ? $newStart : ($positions[$line] ?? -1);
            if ($match < $newStart) {
                continue;
            }
            if ($index !== $oldStart || $match !== $newStart) {
                $diff .= self::hunk(
                    $oldStart,
                    array_slice($old, $oldStart, $index - $oldStart),
                    $newStart,
                    array_slice($new, $newStart, $match - $newStart)
                );
            }
            $oldStart = $index + 1;
            $newStart = $match + 1;
        }
        return $diff . self::hunk($oldStart, array_slice($old, $oldStart), $newStart, array_slice($new, $newStart));
    }

    /**
     * @param list<string> $removed
     * @param list<string> $added
     */
    private static function hunk(int $oldStart, array $removed, int $newStart, array $added): string
    {
        if ($removed === [] && $added === []) {
            return '';
        }
        $before = self::range($oldStart, count($removed));
        $after = self::range($newStart, count($added));
        $diff = "@@ -$before +$after @@\n";
        foreach ($removed as $line) {
            $diff .= '-' . $line;
        }
        foreach ($added as $line) {
            $diff .= '+' . $line;
        }
        return $diff;
    }

    /** @return list<string> */
    private static function lines(string $source): array
    {
        $lines = explode("\n", $source);
        $last = array_pop($lines);
        $lines = array_map(static fn (string $line): string => $line . "\n", $lines);
        if ($last !== '') {
            $lines[] = $last . "\n\\ No newline at end of file\n";
        }
        return $lines;
    }

    private static function range(int $start, int $length): string
    {
        return ($length === 0 ? $start : $start + 1) . ',' . $length;
    }
}
