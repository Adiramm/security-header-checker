<?php

namespace App\Services;

class HeaderGrader
{
    /**
     * The headers we check, and what each one is worth out of 100.
     */
    public const POINTS = [
        'Content-Security-Policy' => 25,
        'Strict-Transport-Security' => 25,
        'X-Frame-Options' => 15,
        'X-Content-Type-Options' => 15,
        'Referrer-Policy' => 10,
        'Permissions-Policy' => 10,
    ];

    /**
     * @param  array<string, string|null>  $headers
     */
    public function grade(array $headers): string
    {
        $points = $this->points($headers);
        $score = array_sum($points);
        $hasCsp = $points['Content-Security-Policy'] > 0;

        // Without a CSP, C is the best possible grade
        return match (true) {
            $hasCsp && $score >= 90 => 'A',
            $hasCsp && $score >= 75 => 'B',
            $score >= 60 => 'C',
            $score >= 40 => 'D',
            default => 'F',
        };
    }

    /**
     * Each header earns all of its points or none.
     *
     * @param  array<string, string|null>  $headers
     * @return array<string, int>
     */
    public function points(array $headers): array
    {
        $points = [];

        foreach (self::POINTS as $name => $worth) {
            $points[$name] = $this->protects($name, $headers) ? $worth : 0;
        }

        return $points;
    }

    /**
     * @param  array<string, string|null>  $headers
     */
    private function protects(string $name, array $headers): bool
    {
        $value = trim($headers[$name] ?? '');

        return match ($name) {
            // max-age=0 turns HSTS off
            'Strict-Transport-Security' => preg_match('/max-age\s*=\s*"?0*[1-9]/i', $value) === 1,
            // nosniff is the only valid value
            'X-Content-Type-Options' => preg_match('/^nosniff\s*(,|$)/i', $value) === 1,
            // frame-ancestors in the CSP is the modern replacement for X-Frame-Options
            'X-Frame-Options' => $value !== ''
                || preg_match('/(^|[;,])\s*frame-ancestors\s/i', $headers['Content-Security-Policy'] ?? '') === 1,
            default => $value !== '',
        };
    }
}
