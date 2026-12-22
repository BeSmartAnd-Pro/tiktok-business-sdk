# TikTok Business SDK

PHP client for selected TikTok Marketing API v1.3 operations. Release target: 0.1.0.
Requires PHP 8.4 or 8.5, a PSR-18 HTTP client, and PSR-17 request and stream factories.

## Installation

This package has not been published. To use this checkout, configure a path repository
in your application's `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../tiktok-business-sdk",
            "options": {"versions": {"besmartand-pro/tiktok-business-sdk": "0.1.0"}}
        }
    ]
}
```

Then run:

```sh
composer require besmartand-pro/tiktok-business-sdk:0.1.0
```

No distribution licence has been selected. Composer's `proprietary` marker records
that no open-source licence is granted; it does not introduce a licence.

## Transport

Inject your implementations; the SDK has no dependency on a framework or HTTP vendor.
The following function accepts PSR implementations supplied by your application:

```php
use BeSmartAndPro\TikTokBusinessSdk\Client;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

function createTikTokClient(
    ClientInterface $http,
    RequestFactoryInterface $requests,
    StreamFactoryInterface $streams,
    #[\SensitiveParameter] string $accessToken,
): Client {
    return new Client(new Transport($http, $requests, $streams), $accessToken);
}
```

Configure timeouts, TLS verification and redirect policy in the injected HTTP client.
Disable automatic retries for writes and cross-origin redirects that forward credentials.
`ApiConfiguration` separates the HTTPS base URL from the API version. Only v1.3 resource
contracts are supported; changing the version string does not adapt schemas to v2.0.

## Authorization

Use `Authentication` without an access token for the initial exchange:

```php
use BeSmartAndPro\TikTokBusinessSdk\Resource\Authentication;

$transport = new \BeSmartAndPro\TikTokBusinessSdk\Http\Transport($http, $requests, $streams);
$auth = new Authentication($transport);
$url = $auth->authorizationUrl($advertiserAuthorizationUrlFromMyApps, $state);
// Redirect the advertiser to $url. On callback, validate state before using auth_code.
$token = $auth->exchangeCode($appId, $appSecret, $authCode);
$sdk = new \BeSmartAndPro\TikTokBusinessSdk\Client($transport, $token->accessToken);
$accounts = $sdk->advertisers->accessible($appId, $appSecret);
$details = $sdk->advertisers->info($token->advertiserIds);
```

The builder preserves the portal-generated app and redirect settings and replaces `state`.
The application generates and validates state and securely stores tokens.
This flow is for v1.3 advertiser tokens, with no automatic refresh. It does not implement
creator authentication or v2.0 short-term tokens. See the [contract notes](docs/api-contracts.md).
The developer app needs approval for the operations it calls, and the authorizing user
must grant access to the relevant ad accounts. Permissions are configured in My Apps,
not requested through a fabricated OAuth `scope` parameter.

## Campaigns and pagination

```php
use BeSmartAndPro\TikTokBusinessSdk\Dto\ListRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\Pagination;

$page = $sdk->campaigns->list(new ListRequest($advertiserId, new Pagination(1, 100)));

foreach ($page->items as $campaign) {
    echo $campaign->id . ': ' . ($campaign->name ?? '') . PHP_EOL;
}

$next = $page->pageInfo->next();

if ($next !== null) {
    $page = $sdk->campaigns->list(new ListRequest($advertiserId, $next));
}
```

`campaigns`, `adGroups` and `ads` expose `list`, `create`, `update` and `updateStatus`.
Requests use immutable DTOs in `Dto`. Creation supports standard auction campaigns,
basic website ad groups, and uploaded image/video creatives. Campaign and ad-group
updates change name/budget; ad updates patch name/text. Objective-specific eligibility,
minimum budgets and field combinations are enforced by TikTok.

Mutations return `MutationResult` with `requestId` and a read-only JSON object in `data`.
For example, campaign creation returns its ID through `$result->data->string('campaign_id')`.
Read DTOs expose common fields and preserve other response fields in `data`.
If `fields` is specified, the client also requests the resource ID needed for mapping.

## Synchronous reports

```php
use BeSmartAndPro\TikTokBusinessSdk\Dto\ReportRequest;
use BeSmartAndPro\TikTokBusinessSdk\Enum\ReportLevel;

$report = $sdk->reporting->synchronous(new ReportRequest(
    advertiserId: $advertiserId,
    startDate: '2026-01-01',
    endDate: '2026-01-31',
    level: ReportLevel::Campaign,
    dimensions: ['campaign_id', 'stat_time_day'],
    metrics: ['spend', 'impressions'],
));

foreach ($report->items as $row) {
    $spend = $row->metrics['spend'] ?? null;
}
```

Reports support single-advertiser BASIC auction data, date ranges, levels, dimensions,
metrics and explicit pagination. Metric names remain open. Values retain their JSON
scalar types, including decimal strings and nulls; the SDK does not convert currency to floats.
Dimension/metric compatibility and reporting limits remain subject to the API.

## Errors and retries

```php
use BeSmartAndPro\TikTokBusinessSdk\Exception\SdkException;

try {
    $page = $sdk->campaigns->list(new ListRequest($advertiserId));
} catch (SdkException $error) {
    // Safe metadata for application error handling:
    $apiCode = $error->apiCode;
    $requestId = $error->requestId;
    $httpStatus = $error->httpStatus;
}
```

Exception subclasses distinguish transport, HTTP, invalid JSON/schema, API,
authentication and rate-limit failures. API code and request ID are retained when
available. Error messages omit raw response bodies and upstream exception chains,
which can contain credentials. The SDK has no logger or persistent token storage.
Avoid logging HTTP requests: `/oauth2/advertiser/get/` requires the app secret in its query.

Retries are off by default. `new ApiConfiguration(maxRetries: 2)` enables at most two
retries for ordinary GET requests on throttling or HTTP 502/503/504. Retry-After values
up to 30 seconds are honoured; longer or invalid values stop retrying. Synchronous
reports, transport exceptions and every POST are never automatically retried.

## Coverage and limitations

[Endpoint contracts and sources](docs/api-contracts.md) list the implemented operations.
Business Center, Smart+, uploads, audience management and asynchronous reports are not included.
TikTok documents restrictions from January 1, 2027 on creating non-Search Legacy Manual
campaigns for Sales, App Promotion and Lead Generation, including their ad groups and ads.
Affected workflows require Upgraded Smart+ APIs, which this release does not implement.
See [TikTok's migration notice](https://business-api.tiktok.com/portal/docs/upgraded-smart-plus-campaigns-faqs/v1.3).

Tests use an in-memory PSR-18 client. No live TikTok API calls have been made.

## Development

```sh
composer install
composer validate --strict
composer check
composer audit
```

`check` runs syntax checks, PSR-12/Slevomat, PHPStan at maximum level and PHPUnit 12.
CI covers PHP 8.4 and 8.5 with current dependencies, plus lowest dependencies on PHP 8.4.
`composer cs-fix` applies available formatting fixes. The library lock file is not tracked.
