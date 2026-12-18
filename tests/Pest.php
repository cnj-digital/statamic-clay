<?php

declare(strict_types=1);

use Cnj\StatamicClay\Tests\TestCase;
use Illuminate\Support\Facades\Http;

pest()->extend(TestCase::class)
    ->beforeEach(function (): void {
        Http::preventStrayRequests();
    })
    ->in('Feature', 'Unit');
