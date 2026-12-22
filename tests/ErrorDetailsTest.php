<?php

declare(strict_types=1);

namespace Geocodio\Tests;

use Geocodio\Exceptions\GeocodioException;
use Geocodio\Geocodio;
use Geocodio\Tests\TestDoubles\Client;
use GuzzleHttp\Client as Http;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

/**
 * Run a geocode request against a mocked response and return the exception it throws.
 */
function exceptionFor(Response $response): GeocodioException
{
    $geocoder = new Geocodio(Client::create([$response])->client());
    $geocoder->setApiKey('test-key');

    try {
        $geocoder->geocode('1109 N Highland St, Arlington VA');
    } catch (GeocodioException $e) {
        return $e;
    }

    throw new \RuntimeException('Expected a GeocodioException to be thrown');
}

it('uses the message as the text when the error is an object of field messages', function (): void {
    $exception = exceptionFor(new Response(422, ['Content-Type' => 'application/json'], json_encode([
        'message' => 'The name field is required.',
        'error' => ['name' => ['The name field is required.']],
        'code' => 'validation_failed',
    ])));

    expect($exception->getMessage())->toBe('Request Error: The name field is required.');
});

it('exposes the details of a rejected request', function (): void {
    $exception = exceptionFor(new Response(403, ['Content-Type' => 'application/json'], json_encode([
        'error' => 'You have used all of your free lookups for today.',
        'code' => 'free_tier_exhausted',
        'reference' => 'https://www.geocod.io/docs/#errors',
        'resets_at' => '2026-12-23T00:00:00+00:00',
        'action_url' => 'https://dash.geocod.io/billing',
    ])));

    expect($exception->getMessage())->toBe('Request Error: You have used all of your free lookups for today.')
        ->and($exception->errorCode())->toBe('free_tier_exhausted')
        ->and($exception->statusCode())->toBe(403)
        ->and($exception->reference())->toBe('https://www.geocod.io/docs/#errors')
        ->and($exception->resetsAt())->toBe('2026-12-23T00:00:00+00:00')
        ->and($exception->actionUrl())->toBe('https://dash.geocod.io/billing')
        ->and($exception->getCode())->toBe(0);
});

it('returns null for details the API did not send', function (): void {
    $exception = exceptionFor(new Response(403, ['Content-Type' => 'application/json'], json_encode([
        'error' => 'Invalid API key',
    ])));

    expect($exception->getMessage())->toBe('Request Error: Invalid API key')
        ->and($exception->statusCode())->toBe(403)
        ->and($exception->errorCode())->toBeNull()
        ->and($exception->reference())->toBeNull()
        ->and($exception->resetsAt())->toBeNull()
        ->and($exception->actionUrl())->toBeNull();
});

it('passes an unknown code through unchanged', function (): void {
    $exception = exceptionFor(new Response(422, ['Content-Type' => 'application/json'], json_encode([
        'error' => 'Something new happened',
        'code' => 'a_code_added_later',
    ])));

    expect($exception->errorCode())->toBe('a_code_added_later');
});

it('reports a rate limit whose body is an HTML page', function (): void {
    $exception = exceptionFor(new Response(429, ['Content-Type' => 'text/html'], '<html><body>429 Too Many Requests</body></html>'));

    expect($exception->getMessage())->toBe('Request Error: Too many requests')
        ->and($exception->statusCode())->toBe(429)
        ->and($exception->errorCode())->toBeNull();
});

it('keeps the status of any other error whose body is not JSON', function (): void {
    $exception = exceptionFor(new Response(502, ['Content-Type' => 'text/html'], '<html><body>Bad Gateway</body></html>'));

    expect($exception->getMessage())->toBe('Request Error: unknown error')
        ->and($exception->statusCode())->toBe(502);
});

it('returns null for every detail when there was no response', function (): void {
    $handler = new MockHandler([new ConnectException('Connection timed out', new Request('GET', 'geocode'))]);
    $geocoder = new Geocodio(new Http(['handler' => HandlerStack::create($handler)]));
    $geocoder->setApiKey('test-key');

    try {
        $geocoder->geocode('1109 N Highland St, Arlington VA');

        $this->fail('Expected a GeocodioException to be thrown');
    } catch (GeocodioException $e) {
        expect($e->getMessage())->toBe('Connection timed out')
            ->and($e->statusCode())->toBeNull()
            ->and($e->errorCode())->toBeNull()
            ->and($e->reference())->toBeNull()
            ->and($e->resetsAt())->toBeNull()
            ->and($e->actionUrl())->toBeNull();
    }
});
