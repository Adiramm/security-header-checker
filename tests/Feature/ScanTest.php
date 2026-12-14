<?php

use App\Models\Scan;
use Illuminate\Support\Facades\Http;

// A public IP instead of a name, so the tests don't need a DNS lookup
const SITE = 'https://93.184.215.14';

it('saves the status code, headers and grade of a scanned site', function () {
    Http::fake([SITE => Http::response('', 200, [
        'Strict-Transport-Security' => 'max-age=31536000',
        'Content-Security-Policy' => "default-src 'self'",
        'X-Frame-Options' => 'DENY',
    ])]);

    $response = $this->post('/scans', ['url' => SITE]);

    $scan = Scan::sole();
    $response->assertRedirect("/scans/{$scan->id}");

    expect($scan->status_code)->toBe(200)
        ->and($scan->grade)->toBe('C')
        ->and($scan->error)->toBeNull()
        ->and($scan->headers['X-Frame-Options'])->toBe('DENY')
        ->and($scan->headers['Permissions-Policy'])->toBeNull();
});

it('rejects invalid addresses without saving or fetching them', function (mixed $url) {
    Http::fake();

    $this->post('/scans', ['url' => $url])->assertSessionHasErrors('url');

    expect(Scan::count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'empty' => '',
    'no scheme' => 'example.com',
    'ftp' => 'ftp://example.com',
    'file' => 'file:///etc/passwd',
    'javascript' => 'javascript:alert(1)',
    'too long' => 'https://example.com/'.str_repeat('a', 2048),
    'array' => [['https://example.com']],
]);

it('never sends a request to an internal address', function (string $url) {
    Http::fake();

    $this->post('/scans', ['url' => $url]);

    expect(Scan::sole()->error)->toBe('This site could not be found on the public internet.');
    Http::assertNothingSent();
})->with([
    'loopback' => 'http://127.0.0.1:8000',
    'localhost' => 'http://localhost',
    'private network' => 'http://192.168.1.1',
    'cloud metadata' => 'http://169.254.169.254/latest/meta-data',
]);

it('does not follow a redirect to an internal address', function () {
    Http::fake([SITE => Http::response('', 302, ['Location' => 'http://127.0.0.1'])]);

    $this->post('/scans', ['url' => SITE]);

    expect(Scan::sole()->error)->toBe('This site could not be found on the public internet.');
    Http::assertSentCount(1);
});

it('follows a normal redirect and records the final page', function () {
    Http::fake([
        SITE => Http::response('', 301, ['Location' => '/home']),
        SITE.'/home' => Http::response('', 404, ['Referrer-Policy' => 'no-referrer']),
    ]);

    $this->post('/scans', ['url' => SITE]);

    expect(Scan::sole())
        ->status_code->toBe(404)
        ->headers->toMatchArray(['Referrer-Policy' => 'no-referrer']);
});

it('saves a scan even when the site cannot be loaded', function () {
    Http::fake([SITE => Http::failedConnection()]);

    $this->post('/scans', ['url' => SITE]);

    expect(Scan::sole())
        ->status_code->toBeNull()
        ->grade->toBeNull()
        ->error->toStartWith('The site could not be loaded.');
});

it('ignores a grade sent by the visitor', function () {
    Http::fake([SITE => Http::response()]);

    $this->post('/scans', ['url' => SITE, 'grade' => 'A']);

    expect(Scan::sole()->grade)->toBe('F');
});

it('lists past scans and shows each header on the detail page', function () {
    Http::fake([SITE => Http::response('', 200, ['Referrer-Policy' => '<script>alert(1)</script>'])]);
    $this->post('/scans', ['url' => SITE]);
    $scan = Scan::sole();

    $this->get('/')->assertOk()->assertSee(SITE)->assertSee("/scans/{$scan->id}");

    $this->get("/scans/{$scan->id}")
        ->assertOk()
        ->assertSeeInOrder(['Content-Security-Policy', 'Missing', 'Referrer-Policy', 'Present'])
        ->assertDontSee('<script>', false);
});

it('answers 404 for a scan that does not exist', function (string $id) {
    $this->get("/scans/{$id}")->assertNotFound();
})->with(['1', '01a26c06-a83a-773b-b23a-000000000000']);
