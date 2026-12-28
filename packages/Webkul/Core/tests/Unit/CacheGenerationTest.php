<?php

use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Octane\Events\RequestReceived;
use Laravel\Octane\Events\TaskReceived;
use Laravel\Octane\Events\TickReceived;
use Webkul\Core\Helpers\CacheGeneration;
use Webkul\Core\Listeners\FlushCacheGeneration;

/**
 * A repository name no other test holds a token for.
 */
function probeRepository(): string
{
    return 'Webkul\\Probe\\Repositories\\'.Str::studly(Str::random(8)).'Repository';
}

/**
 * The key a repository's token is kept under in the cache.
 */
function generationKeyOf(string $repository): string
{
    return 'repository-generation:'.$repository;
}

// ============================================================================
// Tokens
// ============================================================================

it('should hand out a token and keep it for the rest of the request', function (): void {
    $repository = probeRepository();

    $token = CacheGeneration::get($repository);

    expect($token)->toBeString()->toHaveLength(16)
        ->and(CacheGeneration::get($repository))->toBe($token)
        ->and(Cache::get(generationKeyOf($repository)))->toBe($token);
});

it('should resolve the persisted token again once the request tokens are flushed', function (): void {
    $repository = probeRepository();

    $token = CacheGeneration::get($repository);

    CacheGeneration::flush();

    expect(CacheGeneration::get($repository))->toBe($token);
});

it('should adopt a token another request has already persisted', function (): void {
    $repository = probeRepository();

    Cache::forever(generationKeyOf($repository), 'persisted-token');

    expect(CacheGeneration::get($repository))->toBe('persisted-token');
});

it('should replace a persisted token that is not a string', function (): void {
    $repository = probeRepository();

    Cache::forever(generationKeyOf($repository), 42);

    $token = CacheGeneration::get($repository);

    expect($token)->toBeString()->toHaveLength(16)
        ->and(Cache::get(generationKeyOf($repository)))->toBe($token);
});

// ============================================================================
// Bumping
// ============================================================================

it('should move a repository on to a new token when bumped', function (): void {
    $repository = probeRepository();

    $token = CacheGeneration::get($repository);

    CacheGeneration::bump($repository);

    $bumped = CacheGeneration::get($repository);

    expect($bumped)->not->toBe($token)
        ->and(Cache::get(generationKeyOf($repository)))->toBe($bumped);

    CacheGeneration::flush();

    expect(CacheGeneration::get($repository))->toBe($bumped);
});

it('should keep the tokens of different repositories apart', function (): void {
    $first = probeRepository();

    $second = probeRepository();

    $secondToken = CacheGeneration::get($second);

    expect(CacheGeneration::get($first))->not->toBe($secondToken);

    CacheGeneration::bump($first);

    expect(CacheGeneration::get($second))->toBe($secondToken);
});

// ============================================================================
// Long-Running Workers
// ============================================================================

it('should read a token another process has written once the next queue job starts', function (): void {
    $repository = probeRepository();

    CacheGeneration::get($repository);

    Cache::forever(generationKeyOf($repository), 'written-by-another-process');

    expect(CacheGeneration::get($repository))->not->toBe('written-by-another-process');

    event(new JobProcessing('sync', Mockery::mock(Job::class, ['payload' => []])->shouldIgnoreMissing()));

    expect(CacheGeneration::get($repository))->toBe('written-by-another-process');
});

it('should forget the remembered tokens when an Octane request, task or tick starts', function (string $event): void {
    expect(app('events')->getRawListeners()[$event] ?? [])->toContain(FlushCacheGeneration::class);
})->with([
    'request' => [RequestReceived::class],
    'task' => [TaskReceived::class],
    'tick' => [TickReceived::class],
]);
