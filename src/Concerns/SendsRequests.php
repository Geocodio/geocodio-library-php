<?php

declare(strict_types=1);

namespace Geocodio\Concerns;

use Geocodio\Data\Coordinate;
use Geocodio\Enums\DistanceCalculationType;
use Geocodio\Enums\DistanceMode;
use Geocodio\Enums\DistanceOrderBy;
use Geocodio\Enums\DistanceSortOrder;
use Geocodio\Enums\DistanceUnits;
use Geocodio\Exceptions\GeocodioException;
use Geocodio\Geocodio;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;
use Psr\Http\Message\ResponseInterface;
use Throwable;

trait SendsRequests
{
    /**
     * @throws GeocodioException
     */
    protected function sendRequest(string $method, string $uri, array $options = [], ?int $timeoutMs = null): ResponseInterface
    {
        try {
            $response = $this->client->request(
                $method,
                $this->formatUrl($uri),
                $this->resolveOptions($options, $timeoutMs)
            );

            $this->recordBalance($response);

            return $response;
        } catch (Throwable $e) {
            $this->handleException($e);
        }
    }

    /**
     * @throws GeocodioException
     */
    protected function handleException(Throwable $e): never
    {
        if ($e instanceof RequestException && $e->hasResponse()) {

            $this->recordBalance($e->getResponse());

            $status = $e->getResponse()->getStatusCode();
            $decoded = json_decode((string) $e->getResponse()->getBody(), true);
            $body = is_array($decoded) ? $decoded : [];

            // Validation errors carry an object of field messages in `error`, and the text in `message`
            $message = $body['error'] ?? null;

            if (! is_string($message)) {
                $message = $body['message'] ?? null;
            }

            // The rate limit response is an HTML page
            if (! is_string($message)) {
                $message = $status === 429 && ! is_array($decoded) ? 'Too many requests' : 'unknown error';
            }

            throw GeocodioException::requestError(
                $message,
                $e,
                $body['_warnings'] ?? [],
                $status,
                $body
            );
        }

        throw new GeocodioException($e->getMessage(), previous: $e);
    }

    protected function recordBalance(ResponseInterface $response): void
    {
        $integer = function (string $header) use ($response): ?int {
            $value = $response->getHeaderLine($header);

            return is_numeric($value) ? (int) $value : null;
        };

        $balance = [
            'included_lookups_remaining' => $integer('X-Included-Lookups-Remaining'),
            'credits_remaining' => $integer('X-Credits-Remaining'),
            'usage_limit_remaining' => $integer('X-Usage-Limit-Remaining'),
            'usage_reset' => $response->getHeaderLine('X-Usage-Reset') ?: null,
        ];

        // A response without balance headers says nothing about the balance
        if (array_filter($balance, fn (int|string|null $value): bool => $value !== null) !== []) {
            $this->balance = $balance;
        }
    }

    protected function resolveOptions(array $options, ?int $timeoutMs = null): array
    {
        $options[RequestOptions::HEADERS] = array_merge(
            $this->getHeaders(),
            $options[RequestOptions::HEADERS] ?? [],
        );

        if ($timeoutMs !== null) {
            $options[RequestOptions::TIMEOUT] = $timeoutMs / 1000; // Convert ms to seconds for Guzzle
        }

        return $options;
    }

    protected function formatUrl(string $endpoint): string
    {
        return vsprintf('https://%s/%s/%s', [
            $this->hostname,
            $this->apiVersion,
            $endpoint,
        ]);
    }

    protected function formattedReverseQuery($query)
    {
        if (is_array($query) && count($query) === 2) {
            [$latitude, $longitude] = $query;

            if (is_numeric($latitude) && is_numeric($longitude)) {
                return $latitude.','.$longitude;
            }
        }

        return $query;
    }

    /**
     * Format coordinate as string for GET requests.
     */
    protected function formatCoordinateAsString(Coordinate|string|array $coordinate): string
    {
        if ($coordinate instanceof Coordinate) {
            return $coordinate->toString();
        }

        if (is_string($coordinate)) {
            // Validate it's a coordinate format, not an address
            if ($this->isCoordinateString($coordinate)) {
                return $coordinate;
            }

            // Return as-is for addresses
            return $coordinate;
        }

        // Array format: [lat, lng] or [lat, lng, id]
        return Coordinate::fromArray($coordinate)->toString();
    }

    /**
     * Format coordinate as object for POST requests.
     *
     * Returns either:
     * - array{lat: float, lng: float, id?: string} for coordinates
     * - string for addresses (passed through)
     *
     * @return array{lat: float, lng: float, id?: string}|string
     */
    protected function formatCoordinateAsObject(Coordinate|string|array $coordinate): array|string
    {
        if ($coordinate instanceof Coordinate) {
            return $coordinate->toArray();
        }

        if (is_string($coordinate)) {
            // Check if it's a coordinate string
            if ($this->isCoordinateString($coordinate)) {
                return Coordinate::fromString($coordinate)->toArray();
            }

            // Return as-is for addresses
            return $coordinate;
        }

        // Array format: [lat, lng] or [lat, lng, id]
        return Coordinate::fromArray($coordinate)->toArray();
    }

    /**
     * Check if a string looks like a coordinate (lat,lng or lat,lng,id).
     *
     * Validates that:
     * - At least 2 comma-separated parts exist
     * - First two parts are numeric (the coordinate values)
     * - Values are within valid geographic ranges
     */
    protected function isCoordinateString(string $value): bool
    {
        $parts = explode(',', $value);

        if (count($parts) < 2) {
            return false;
        }

        $lat = trim($parts[0]);
        $lng = trim($parts[1]);

        if (! is_numeric($lat) || ! is_numeric($lng)) {
            return false;
        }

        $latFloat = (float) $lat;
        $lngFloat = (float) $lng;

        // Validate lat/lng ranges
        return $latFloat >= -90 && $latFloat <= 90
            && $lngFloat >= -180 && $lngFloat <= 180;
    }

    /**
     * Get string value from distance mode enum or string.
     */
    protected function normalizeDistanceMode(string|DistanceMode $mode): string
    {
        return $mode instanceof DistanceMode ? $mode->value : $mode;
    }

    /**
     * Get string value from enum or string
     */
    protected function enumValue(string|DistanceUnits|DistanceOrderBy|DistanceSortOrder|DistanceCalculationType $value): string
    {
        if ($value instanceof DistanceUnits || $value instanceof DistanceOrderBy || $value instanceof DistanceSortOrder || $value instanceof DistanceCalculationType) {
            return $value->value;
        }

        return $value;
    }

    protected function getHeaders(): array
    {
        return [
            'Authorization' => sprintf('Bearer %s', $this->apiKey),
            'User-Agent' => sprintf('geocodio-library-php/%s', Geocodio::SDK_VERSION),
            'Accept' => 'application/json',
        ];
    }
}
