# Changelog

All notable changes to `geocodio-library-php` will be documented in this file

## 3.6.0 - 2026-12-22

- Added `errorCode()`, `statusCode()`, `reference()`, `resetsAt()` and `actionUrl()` to `GeocodioException`, so code can tell why the API rejected a request
- Added `Geocodio::balance()`, holding the last-seen remaining balance from the API's response headers
- Fixed a `TypeError` when the API sends validation errors as an object of field messages. It is now a `GeocodioException`
- Fixed rate limit (429) responses being reported as `unknown error`. The message is now `Request Error: Too many requests`

## 3.5.0 - 2026-12-01

- Updated default API version to v2.2

## 3.4.2 - 2026-11-17

- Fixed `orderBy` and `sortOrder` (and the `distanceOrderBy`/`distanceSortOrder` options on `geocode()` and `reverse()`) being ignored unless a max/min filter was also set

## 3.4.1 - 2026-11-04

- Added `country` option to `distance()`, for addresses whose country cannot be inferred from the text

## 3.4.0 - 2026-11-04

- README updates only. This version was published by mistake and does not include the `country` option

## 3.3.0 - 2026-10-12

- Added `calculationType` option to `distanceMatrix()` and `createDistanceMatrixJob()`, with a new `DistanceCalculationType` enum (`Matrix`, `Pairs`). `Pairs` measures origin i against destination i only, instead of every origin against every destination

## 3.2.0 - 2026-10-06

- Documented the API's `_warnings` response key, including where warnings appear on single, batch, per-result, lists and distance matrix job responses
- Added `GeocodioException::warnings()`, exposing warnings attached to error responses that were previously discarded
- Added tests locking in `_warnings` passthrough on every response shape
- Bumped SDK version to 3.2.0

## 3.0.0 - 2026-06-05

- **Breaking**: Migrated to Geocodio API v2
- **Breaking**: Top-level `input` object removed from `/geocode` and `/reverse` responses; parsed address is now found inside `results[].address_components`
- **Breaking**: Renamed address component keys: `zip` → `postal_code`, `state` → `state_province`, `secondaryunit` → `unit_type`, `secondarynumber` → `unit_number` (applies to both `address_components` and `address_components_secondary`)
- Added `state_province` to the address component input parameter allowlist (alongside the still-accepted `state`)
- Bumped SDK version to 3.0.0

## 2.9 - 2026-03-12

- Updated default API version to v1.11

## 2.8 - 2026-02-24

- Update to use Geocodio API v1.10

## 2.6 - 2025-12-19

- Added separate `listDownloadTimeoutMs` timeout for list downloads (30 minutes default) to handle large file downloads

## 2.5 - 2025-08-19

- Update to use Geocodio API v1.9

## 2.4 - 2025-08-19

- Added configurable HTTP timeouts for API requests
- Fixed return type declarations for geocode and reverse methods

## 2.3 - 2025-05-20

- Update to use Geocodio API v1.8

## 2.2 - 2025-05-06

- Added fields support for list geocoding

## 2.1 - 2025-03-06

- Now using `Authorization` header instead of `api_key` query parameter for authentication

## 2.0 - 2024-09-20

- Added support for list geocoding
- Breaking: all method responses now return an associative array rather than a JSON decoded object
- Breaking: Dropped support for unsupported PHP versions
  - Minimum supported version of PHP is now 8.2

## 1.7.0 - 2024-09-02

- Added support for the `format` parameter, thanks to pull request [#7](https://github.com/Geocodio/geocodio-library-php/pull/7) by [@kirilldakhniuk](https://github.com/kirilldakhniuk)

## 1.6.0 - 2023-09-27

- Fix: Unintalized variable (minor)

## 1.5.0 - 2021-11-13

- Update to use Geocodio API v1.7

## 1.4.0 - 2021-03-23

- Added support for PHP 8

## 1.3.0 - 2020-10-01

- Added compatibility with Guzzle 7 (Laravel 8)

## 1.2.0 - 2020-06-03

- Update to use Geocodio API v1.6

## 1.1.0 - 2020-05-14

- Update to use Geocodio API v1.5

## 1.0.2 - 2019-09-19

- First official release
