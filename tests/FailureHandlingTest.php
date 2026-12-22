<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Tests;

use BeSmartAndPro\TikTokBusinessSdk\Client;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ListRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ReportRequest;
use BeSmartAndPro\TikTokBusinessSdk\Enum\ReportLevel;
use BeSmartAndPro\TikTokBusinessSdk\Exception\ApiException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\AuthenticationException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\HttpException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\InvalidResponseException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\RateLimitException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\SdkException;
use BeSmartAndPro\TikTokBusinessSdk\Exception\TransportException;
use BeSmartAndPro\TikTokBusinessSdk\Http\ApiConfiguration;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Tests\Support\Fixture;
use BeSmartAndPro\TikTokBusinessSdk\Tests\Support\QueueClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientExceptionInterface;

final class FailureHandlingTest extends TestCase
{
    /** @param class-string<SdkException> $expected */
    #[DataProvider('errors')]
    public function testErrorsRetainSafeMetadata(
        int $status,
        string $body,
        string $expected,
        int|null $apiCode,
        string|null $requestId,
    ): void {
        $http = new QueueClient([new Response($status, [], $body)]);
        $sdk = $this->sdk($http);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('An exception was expected.');
        } catch (SdkException $exception) {
            self::assertInstanceOf($expected, $exception);
            self::assertSame($apiCode, $exception->apiCode);
            self::assertSame($requestId, $exception->requestId);
            self::assertStringNotContainsString('secret-value', (string) $exception);
            self::assertNull($exception->getPrevious());
        }

        self::assertSame(1, $http->count());
    }

    /** @return iterable<string, array{int, string, class-string<SdkException>, int|null, string|null}> */
    public static function errors(): iterable
    {
        yield 'HTTP 500 non JSON' => [500, '<html>secret-value</html>', HttpException::class, null, null];
        yield 'HTTP error with malformed request ID' => [
            500,
            '{"code":50000,"request_id":123}',
            HttpException::class,
            50000,
            null,
        ];
        yield 'HTTP 400 with API metadata' => [
            400,
            '{"code":40002,"message":"secret-value","request_id":"r1"}',
            HttpException::class,
            40002,
            'r1',
        ];
        yield 'API error with HTTP 200' => [
            200,
            '{"code":40002,"message":"secret-value","request_id":"r2"}',
            ApiException::class,
            40002,
            'r2',
        ];
        yield 'expired token' => [
            200,
            '{"code":40102,"message":"secret-value","request_id":"r3"}',
            AuthenticationException::class,
            40102,
            'r3',
        ];
        yield 'HTTP 401' => [401, '', AuthenticationException::class, null, null];
        yield 'HTTP 403' => [403, '', AuthenticationException::class, null, null];
        yield 'HTTP 429' => [429, '', RateLimitException::class, null, null];
        yield 'application rate limit' => [
            200,
            '{"code":40100,"request_id":"r4"}',
            RateLimitException::class,
            40100,
            'r4',
        ];
        yield 'advertiser rate limit' => [
            200,
            '{"code":40133,"request_id":"r5"}',
            RateLimitException::class,
            40133,
            'r5',
        ];
        yield 'future error code' => [
            200,
            '{"code":987654,"request_id":"r6"}',
            ApiException::class,
            987654,
            'r6',
        ];
        yield 'malformed JSON' => [200, '{', InvalidResponseException::class, null, null];
        yield 'JSON array' => [200, '[]', InvalidResponseException::class, null, null];
        yield 'JSON null' => [200, 'null', InvalidResponseException::class, null, null];
        yield 'missing code' => [200, '{"request_id":"r7","data":{}}', InvalidResponseException::class, null, 'r7'];
        yield 'string code' => [200, '{"code":"0"}', InvalidResponseException::class, null, null];
        yield 'missing data' => [200, '{"code":0,"request_id":"r8"}', InvalidResponseException::class, null, 'r8'];
        yield 'missing list' => [
            200,
            '{"code":0,"request_id":"r9","data":{}}',
            InvalidResponseException::class,
            null,
            'r9',
        ];
        yield 'missing campaign id' => [
            200,
            '{"code":0,"request_id":"r10","data":{"list":[{"campaign_name":"No ID"}]}}',
            InvalidResponseException::class,
            null,
            'r10',
        ];
        yield 'wrong field type' => [
            200,
            '{"code":0,"request_id":"r11","data":{"list":[{"campaign_id":123}]}}',
            InvalidResponseException::class,
            null,
            'r11',
        ];
        yield 'missing page info' => [
            200,
            '{"code":0,"request_id":"r12","data":{"list":[]}}',
            InvalidResponseException::class,
            null,
            'r12',
        ];
    }

    public function testFutureStatusAndNestedFieldsRemainAvailable(): void
    {
        $body = str_replace('"ENABLE"', '"FUTURE_STATUS"', Fixture::read('campaigns'));
        $body = str_replace(
            '"objective_type": "TRAFFIC"',
            '"future": {"enabled":true}, "objective_type": "FUTURE_OBJECTIVE"',
            $body,
        );
        $http = new QueueClient([new Response(200, [], $body)]);
        $sdk = $this->sdk($http);

        $page = $sdk->campaigns->list(new ListRequest('123'));

        self::assertSame('FUTURE_STATUS', $page->items[0]->operationStatus);
        self::assertSame('FUTURE_OBJECTIVE', $page->items[0]->objectiveType);
        self::assertSame(['enabled' => true], $page->items[0]->data->object('future')->scalars());
    }

    public function testUnknownReportMetricsPreserveValueTypesAndPrecision(): void
    {
        $body = str_replace(
            '"clicks": "42"',
            '"future":null,"count":42,"ratio":1.25,"flag":false,"large":"18446744073709551616"',
            Fixture::read('report'),
        );
        $http = new QueueClient([new Response(200, [], $body)]);
        $sdk = $this->sdk($http);

        $page = $sdk->reporting->synchronous($this->report());

        self::assertSame([
            'spend' => '12.34',
            'impressions' => '1000',
            'future' => null,
            'count' => 42,
            'ratio' => 1.25,
            'flag' => false,
            'large' => '18446744073709551616',
        ], $page->items[0]->metrics);
    }

    public function testNestedReportMetricIsRejectedInsteadOfSilentlyCoerced(): void
    {
        $body = str_replace('"spend": "12.34"', '"spend": {"unexpected":1}', Fixture::read('report'));
        $http = new QueueClient([new Response(200, [], $body)]);
        $sdk = $this->sdk($http);

        $this->expectException(InvalidResponseException::class);

        $sdk->reporting->synchronous($this->report());
    }

    public function testEmptyPageIsAValidResult(): void
    {
        $body = '{"code":0,"data":{"list":[],"page_info":{"page":1,"page_size":100,"total_number":0,"total_page":0}}}';
        $http = new QueueClient([new Response(200, [], $body)]);
        $sdk = $this->sdk($http);

        $page = $sdk->campaigns->list(new ListRequest('123'));

        self::assertSame([], $page->items);
        self::assertNull($page->pageInfo->next());
        self::assertNull($page->requestId);
    }

    #[DataProvider('retryableStatuses')]
    public function testReadRetryIsBoundedAndRecreatesRequest(int $status, string $body): void
    {
        $http = new QueueClient([
            new Response($status, ['Retry-After' => '0'], $body),
            new Response(200, [], Fixture::read('campaigns')),
        ]);
        $sdk = $this->sdk($http, 1);

        $page = $sdk->campaigns->list(new ListRequest('123'));

        self::assertCount(1, $page->items);
        self::assertSame(2, $http->count());
        self::assertNotSame($http->request(), $http->request(1));
        self::assertSame((string) $http->request()->getUri(), (string) $http->request(1)->getUri());
        self::assertSame('test-token', $http->request(1)->getHeaderLine('Access-Token'));
    }

    /** @return iterable<string, array{int, string}> */
    public static function retryableStatuses(): iterable
    {
        yield 'HTTP 429' => [429, ''];
        yield 'HTTP 503' => [503, ''];
        yield 'API 40100' => [200, '{"code":40100}'];
    }

    public function testExhaustedRetryPreservesFinalRateLimitMetadata(): void
    {
        $response = new Response(200, ['Retry-After' => '0'], '{"code":40100,"request_id":"final-id"}');
        $http = new QueueClient([$response, $response]);
        $sdk = $this->sdk($http, 1);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('Expected rate limiting.');
        } catch (RateLimitException $exception) {
            self::assertSame('final-id', $exception->requestId);
            self::assertSame(40100, $exception->apiCode);
        }

        self::assertSame(2, $http->count());
    }

    public function testInvalidPaginationRetainsRequestId(): void
    {
        $body = str_replace('"total_page": 1', '"total_page": -1', Fixture::read('campaigns'));
        $http = new QueueClient([new Response(200, [], $body)]);
        $sdk = $this->sdk($http);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('Expected invalid pagination.');
        } catch (InvalidResponseException $exception) {
            self::assertSame('test-request-001', $exception->requestId);
        }
    }

    public function testHttpDateRetryAfterIsHonoured(): void
    {
        $pastDate = gmdate('D, d M Y H:i:s', time() - 5) . ' GMT';
        $http = new QueueClient([
            new Response(429, ['Retry-After' => $pastDate]),
            new Response(200, [], Fixture::read('campaigns')),
        ]);
        $sdk = $this->sdk($http, 1);

        $sdk->campaigns->list(new ListRequest('123'));

        self::assertSame(2, $http->count());
    }

    public function testMalformedRetryAfterStopsRetries(): void
    {
        $http = new QueueClient([new Response(429, ['Retry-After' => 'tomorrow'])]);
        $sdk = $this->sdk($http, 1);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('Expected rate limiting.');
        } catch (RateLimitException) {
            self::assertSame(1, $http->count());
        }
    }

    public function testLongRetryAfterDoesNotCausePrematureRetry(): void
    {
        $http = new QueueClient([new Response(429, ['Retry-After' => '120'], '')]);
        $sdk = $this->sdk($http, 3);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('Expected rate limiting.');
        } catch (RateLimitException) {
            self::assertSame(1, $http->count());
        }
    }

    public function testReportsAreNotRetriedAfterTimeout(): void
    {
        $http = new QueueClient([new Response(504)]);
        $sdk = $this->sdk($http, 3);

        try {
            $sdk->reporting->synchronous($this->report());
            self::fail('Expected HTTP failure.');
        } catch (HttpException $exception) {
            self::assertSame(504, $exception->httpStatus);
        }

        self::assertSame(1, $http->count());
    }

    /** @param \Closure(Client): \BeSmartAndPro\TikTokBusinessSdk\Dto\MutationResult $operation */
    #[DataProvider('writeOperations')]
    public function testNoWriteIsRetried(\Closure $operation): void
    {
        $http = new QueueClient([new Response(429, ['Retry-After' => '0'])]);
        $sdk = $this->sdk($http, 3);

        try {
            $operation($sdk);
            self::fail('Expected rate limiting.');
        } catch (RateLimitException) {
            self::assertSame(1, $http->count());
        }
    }

    /** @return iterable<string, array{\Closure(Client): \BeSmartAndPro\TikTokBusinessSdk\Dto\MutationResult}> */
    public static function writeOperations(): iterable
    {
        foreach (HttpContractTest::mutations() as $name => [$operation]) {
            yield $name => [$operation];
        }
    }

    public function testTokenExchangeIsNotRetried(): void
    {
        $http = new QueueClient([new Response(503)]);
        $sdk = $this->sdk($http, 3);

        try {
            $sdk->authentication->exchangeCode('123', 'secret-value', 'single-use');
            self::fail('Expected HTTP failure.');
        } catch (HttpException) {
            self::assertSame(1, $http->count());
        }
    }

    public function testInvalidJsonDoesNotLeakBodyThroughExceptionArguments(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');
        $http = new QueueClient([new Response(200, [], 'secret-value invalid JSON')]);
        $sdk = $this->sdk($http);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('Expected invalid JSON.');
        } catch (InvalidResponseException $exception) {
            self::assertStringNotContainsString('secret-value', (string) $exception);
        } finally {
            if ($previous !== false) {
                ini_set('zend.exception_ignore_args', $previous);
            }
        }
    }

    public function testTransportFailureDoesNotLeakOriginalException(): void
    {
        $failure = new class ('secret-value in PSR exception') extends \RuntimeException implements
            ClientExceptionInterface
        {
        };
        $http = new QueueClient([$failure]);
        $sdk = $this->sdk($http, 3);

        try {
            $sdk->campaigns->list(new ListRequest('123'));
            self::fail('Expected transport failure.');
        } catch (TransportException $exception) {
            self::assertNull($exception->getPrevious());
            self::assertStringNotContainsString('secret-value', (string) $exception);
        }

        self::assertSame(1, $http->count());
    }

    public function testCustomOriginAndVersionAreIndependentFromResourcePaths(): void
    {
        $http = new QueueClient([new Response(200, [], Fixture::read('campaigns'))]);
        $factory = new Psr17Factory();
        $transport = new Transport($http, $factory, $factory, new ApiConfiguration('https://example.com/api/', 'v9.9'));
        $sdk = new Client($transport, 'test-token');

        $sdk->campaigns->list(new ListRequest('123'));

        self::assertSame('example.com', $http->request()->getUri()->getHost());
        self::assertSame('/api/v9.9/campaign/get/', $http->request()->getUri()->getPath());
    }

    private function sdk(QueueClient $http, int $retries = 0): Client
    {
        $factory = new Psr17Factory();
        $transport = new Transport($http, $factory, $factory, new ApiConfiguration(maxRetries: $retries));

        return new Client($transport, 'test-token');
    }

    private function report(): ReportRequest
    {
        return new ReportRequest('123', '2026-01-01', '2026-01-02', ReportLevel::Campaign, ['campaign_id'], ['spend']);
    }
}
