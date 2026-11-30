<?php

use Geocodio\Geocodio;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

beforeEach(function (): void {
    $this->handler = new MockHandler([new Response(200, [], '{}')]);
    $this->geocoder = (new Geocodio(new Client([
        'handler' => HandlerStack::create($this->handler),
    ])))->setApiKey('test-key');
});

it('serializes filtered origins and destinations as JSON arrays', function (bool $async): void {
    $origins = array_filter(['', '123 Main St', '456 Main St']);
    $destinations = array_filter(['789 Main St', '', '101 Main St']);

    if ($async) {
        $this->geocoder->createDistanceMatrixJob('Test job', $origins, $destinations);
    } else {
        $this->geocoder->distanceMatrix($origins, $destinations);
    }

    $payload = json_decode((string) $this->handler->getLastRequest()->getBody(), flags: JSON_THROW_ON_ERROR);

    expect([$payload->origins, $payload->destinations])->toBe([
        ['123 Main St', '456 Main St'],
        ['789 Main St', '101 Main St'],
    ]);
})->with(['synchronous' => [false], 'asynchronous' => [true]]);

it('serializes distance matrix job list IDs as integers', function (): void {
    $this->geocoder->createDistanceMatrixJob('Test job', 123, 456);

    $payload = json_decode((string) $this->handler->getLastRequest()->getBody(), flags: JSON_THROW_ON_ERROR);

    expect($payload->origins)->toBe(123)
        ->and($payload->destinations)->toBe(456);
});
