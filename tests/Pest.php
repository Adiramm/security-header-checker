<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    // Any request that a test didn't fake fails the test instead of reaching the internet
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');
