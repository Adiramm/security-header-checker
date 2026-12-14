<?php

use App\Services\HeaderGrader;

const ALL_HEADERS = [
    'Content-Security-Policy' => "default-src 'self'",
    'Strict-Transport-Security' => 'max-age=31536000',
    'X-Frame-Options' => 'DENY',
    'X-Content-Type-Options' => 'nosniff',
    'Referrer-Policy' => 'no-referrer',
    'Permissions-Policy' => 'camera=()',
];

it('grades a set of headers', function (array $changes, string $grade) {
    expect((new HeaderGrader)->grade([...ALL_HEADERS, ...$changes]))->toBe($grade);
})->with([
    'all six headers' => [[], 'A'],
    'no Permissions-Policy' => [['Permissions-Policy' => null], 'A'],
    'no HSTS' => [['Strict-Transport-Security' => null], 'B'],
    'HSTS turned off' => [['Strict-Transport-Security' => 'max-age=0'], 'B'],
    'wrong nosniff value' => [['X-Content-Type-Options' => 'yes'], 'B'],
    'no CSP is capped at C' => [['Content-Security-Policy' => null], 'C'],
    'empty CSP is capped at C' => [['Content-Security-Policy' => ''], 'C'],
    'no CSP and no HSTS' => [['Content-Security-Policy' => null, 'Strict-Transport-Security' => null], 'D'],
    'no headers' => [array_fill_keys(array_keys(ALL_HEADERS), null), 'F'],
]);

it('accepts frame-ancestors in place of X-Frame-Options', function () {
    $headers = [...ALL_HEADERS, 'X-Frame-Options' => null, 'Content-Security-Policy' => "default-src 'self'; frame-ancestors 'none'"];

    expect((new HeaderGrader)->points($headers)['X-Frame-Options'])->toBe(15);
});
