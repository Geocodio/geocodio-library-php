<?php

declare(strict_types=1);

namespace Geocodio\Tests;

use Geocodio\Exceptions\GeocodioException;
use Geocodio\Geocodio;
use Geocodio\Tests\TestDoubles\Client;
use GuzzleHttp\Psr7\Response;

function geocoderResponding(Response ...$responses): Geocodio
{
    $geocoder = new Geocodio(Client::create($responses)->client());
    $geocoder->setApiKey('test-key');

    return $geocoder;
}

/**
 * @param  array<string, string>  $headers
 */
function balanceResponse(array $headers = [], int $status = 200): Response
{
    return new Response($status, $headers, json_encode($status === 200 ? ['results' => []] : ['error' => 'Rejected']));
}

it('has no balance until a response carries a balance header', function (): void {
    $geocoder = geocoderResponding(balanceResponse());

    expect($geocoder->balance())->toBeNull();

    $geocoder->geocode('20003');

    expect($geocoder->balance())->toBeNull();
});

it('reads every balance header from a successful response', function (): void {
    $geocoder = geocoderResponding(balanceResponse([
        'X-Included-Lookups-Remaining' => '2400',
        'X-Credits-Remaining' => '0',
        'X-Usage-Limit-Remaining' => '500',
        'X-Usage-Reset' => '2026-12-23T00:00:00+00:00',
    ]));

    $geocoder->geocode('20003');

    expect($geocoder->balance())->toBe([
        'included_lookups_remaining' => 2400,
        'credits_remaining' => 0,
        'usage_limit_remaining' => 500,
        'usage_reset' => '2026-12-23T00:00:00+00:00',
    ]);
});

it('replaces the balance as a whole', function (): void {
    $geocoder = geocoderResponding(
        balanceResponse(['X-Included-Lookups-Remaining' => '10', 'X-Usage-Reset' => '2026-12-23T00:00:00+00:00']),
        balanceResponse(['X-Credits-Remaining' => '99']),
    );

    $geocoder->geocode('20003');
    $geocoder->geocode('20003');

    expect($geocoder->balance())->toBe([
        'included_lookups_remaining' => null,
        'credits_remaining' => 99,
        'usage_limit_remaining' => null,
        'usage_reset' => null,
    ]);
});

it('reads the balance from an error response', function (): void {
    $geocoder = geocoderResponding(balanceResponse(['X-Credits-Remaining' => '5'], 422));

    expect(fn (): array => $geocoder->geocode('20003'))->toThrow(GeocodioException::class);
    expect($geocoder->balance()['credits_remaining'])->toBe(5);
});

it('keeps the balance after a response without balance headers', function (): void {
    $geocoder = geocoderResponding(
        balanceResponse(['X-Credits-Remaining' => '5']),
        balanceResponse(),
        balanceResponse(status: 403),
    );

    $geocoder->geocode('20003');
    $geocoder->geocode('20003');

    expect(fn (): array => $geocoder->geocode('20003'))->toThrow(GeocodioException::class);
    expect($geocoder->balance()['credits_remaining'])->toBe(5);
});

it('clears the balance when the API key changes', function (): void {
    $geocoder = geocoderResponding(balanceResponse(['X-Credits-Remaining' => '5']));
    $geocoder->geocode('20003');

    $geocoder->setApiKey('test-key');
    expect($geocoder->balance()['credits_remaining'])->toBe(5);

    $geocoder->setApiKey('another-key');
    expect($geocoder->balance())->toBeNull();
});
