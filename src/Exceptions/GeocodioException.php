<?php

namespace Geocodio\Exceptions;

use Exception;
use Throwable;

class GeocodioException extends Exception
{
    /**
     * Non-fatal advisories returned alongside the error, from the `_warnings` response key.
     *
     * @var array<int, string>
     */
    private array $warnings = [];

    private ?int $statusCode = null;

    /**
     * The string fields of the error response body.
     *
     * @var array<string, string>
     */
    private array $details = [];

    public static function fileNotFound(string $filename, ?Throwable $previous = null): GeocodioException
    {
        return new GeocodioException(
            sprintf('File (%s) not found', $filename),
            previous: $previous
        );
    }

    /**
     * @param  array<int, string>  $warnings
     * @param  array<string, mixed>  $body  Decoded error response
     */
    public static function requestError(string $message, ?Throwable $previous = null, array $warnings = [], ?int $statusCode = null, array $body = []): GeocodioException
    {
        $exception = new GeocodioException(
            sprintf('Request Error: %s', $message),
            previous: $previous
        );

        $exception->warnings = $warnings;
        $exception->statusCode = $statusCode;
        $exception->details = array_filter($body, is_string(...));

        return $exception;
    }

    /**
     * Non-fatal advisories the API returned alongside the error.
     *
     * The API appends a `_warnings` key to error responses just as it does to
     * successful ones, e.g. to point out a misspelled field name in a request
     * that failed for an unrelated reason.
     *
     * @return array<int, string>
     */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * Machine-readable reason for the rejection, such as `credits_exhausted`.
     */
    public function errorCode(): ?string
    {
        return $this->details['code'] ?? null;
    }

    /**
     * HTTP status of the error response.
     */
    public function statusCode(): ?int
    {
        return $this->statusCode;
    }

    /**
     * URL of the documentation for this error.
     */
    public function reference(): ?string
    {
        return $this->details['reference'] ?? null;
    }

    /**
     * ISO 8601 time when the exhausted allowance resets.
     */
    public function resetsAt(): ?string
    {
        return $this->details['resets_at'] ?? null;
    }

    /**
     * URL where the account owner can resolve the error.
     */
    public function actionUrl(): ?string
    {
        return $this->details['action_url'] ?? null;
    }
}
