<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Tests;

use BeSmartAndPro\TikTokBusinessSdk\Client;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdGroupUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\CampaignCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\CampaignUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ListRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\Pagination;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ReportRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\StatusUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Enum\BudgetMode;
use BeSmartAndPro\TikTokBusinessSdk\Enum\OperationStatus;
use BeSmartAndPro\TikTokBusinessSdk\Enum\ReportLevel;
use BeSmartAndPro\TikTokBusinessSdk\Http\ApiConfiguration;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Tests\Support\QueueClient;
use Closure;
use InvalidArgumentException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidationTest extends TestCase
{
    /** @param Closure(): object $input */
    #[DataProvider('invalidInputs')]
    public function testInvalidInputsAreRejected(Closure $input): void
    {
        $this->expectException(InvalidArgumentException::class);

        $input();
    }

    /** @return iterable<string, array{Closure(): object}> */
    public static function invalidInputs(): iterable
    {
        yield 'page zero' => [static fn (): Pagination => new Pagination(0)];
        yield 'page size zero' => [static fn (): Pagination => new Pagination(1, 0)];
        yield 'page size limit' => [static fn (): Pagination => new Pagination(1, 1001)];
        yield 'empty advertiser id' => [static fn (): ListRequest => new ListRequest(' ')];
        yield 'empty filter id' => [static fn (): ListRequest => new ListRequest('123', campaignIds: [''])];
        yield 'too many filter ids' => [
            static fn (): ListRequest => new ListRequest('123', adIds: array_fill(0, 101, '1')),
        ];
        yield 'empty status ids' => [
            static fn (): StatusUpdate => new StatusUpdate('123', [], OperationStatus::Disable),
        ];
        yield 'too many status ids' => [
            static fn (): StatusUpdate => new StatusUpdate(
                '123',
                array_fill(0, 1001, '1'),
                OperationStatus::Disable,
            ),
        ];
        yield 'invalid campaign budget' => [
            static fn (): CampaignCreate => new CampaignCreate('123', 'Name', 'TRAFFIC', budget: -1),
        ];
        yield 'non finite budget' => [
            static fn (): CampaignCreate => new CampaignCreate('123', 'Name', 'TRAFFIC', budget: INF),
        ];
        yield 'missing capped budget' => [
            static fn (): CampaignCreate => new CampaignCreate('123', 'Name', 'TRAFFIC', BudgetMode::Daily),
        ];
        yield 'deleted initial status' => [
            static fn (): CampaignCreate => new CampaignCreate(
                '123',
                'Name',
                'TRAFFIC',
                status: OperationStatus::Delete,
            ),
        ];
        yield 'empty campaign update' => [static fn (): CampaignUpdate => new CampaignUpdate('123', '456')];
        yield 'empty group update' => [static fn (): AdGroupUpdate => new AdGroupUpdate('123', '456')];
        yield 'empty ad update' => [static fn (): AdUpdate => new AdUpdate('123', '456', '789')];
        yield 'empty creatives' => [static fn (): AdCreate => new AdCreate('123', '456', [])];
        yield 'wrong date format' => [
            static fn (): ReportRequest => new ReportRequest(
                '123',
                '2026-1-01',
                '2026-01-02',
                ReportLevel::Campaign,
                ['campaign_id'],
                ['spend'],
            ),
        ];
        yield 'impossible date' => [
            static fn (): ReportRequest => new ReportRequest(
                '123',
                '2026-02-30',
                '2026-03-01',
                ReportLevel::Campaign,
                ['campaign_id'],
                ['spend'],
            ),
        ];
        yield 'reversed date range' => [
            static fn (): ReportRequest => new ReportRequest(
                '123',
                '2026-01-02',
                '2026-01-01',
                ReportLevel::Campaign,
                ['campaign_id'],
                ['spend'],
            ),
        ];
        yield 'no metrics' => [
            static fn (): ReportRequest => new ReportRequest(
                '123',
                '2026-01-01',
                '2026-01-02',
                ReportLevel::Campaign,
                ['campaign_id'],
                [],
            ),
        ];
        yield 'insecure origin' => [static fn (): ApiConfiguration => new ApiConfiguration('http://example.com')];
        yield 'origin credentials' => [
            static fn (): ApiConfiguration => new ApiConfiguration('https://user@example.com'),
        ];
        yield 'origin query' => [
            static fn (): ApiConfiguration => new ApiConfiguration('https://example.com?token=hidden'),
        ];
        yield 'invalid version' => [static fn (): ApiConfiguration => new ApiConfiguration(version: '../v1.3')];
        yield 'negative retries' => [static fn (): ApiConfiguration => new ApiConfiguration(maxRetries: -1)];
        yield 'unbounded retries' => [static fn (): ApiConfiguration => new ApiConfiguration(maxRetries: 4)];
    }

    #[DataProvider('invalidAuthorizationUrls')]
    public function testAuthorizationRejectsInvalidPortalUrl(string $url): void
    {
        $http = new QueueClient([]);
        $factory = new Psr17Factory();
        $sdk = new Client(new Transport($http, $factory, $factory), 'test-token');

        $this->expectException(InvalidArgumentException::class);

        $sdk->authentication->authorizationUrl($url, 'state');
    }

    /** @return iterable<string, array{string}> */
    public static function invalidAuthorizationUrls(): iterable
    {
        yield 'wrong host' => ['https://example.com/portal/auth?app_id=1&redirect_uri=https%3A%2F%2Fexample.com'];
        yield 'insecure scheme' => [
            'http://business-api.tiktok.com/portal/auth?app_id=1&redirect_uri=https%3A%2F%2Fexample.com',
        ];
        yield 'missing app settings' => ['https://business-api.tiktok.com/portal/auth'];
        yield 'invalid app setting' => ['https://business-api.tiktok.com/portal/auth?app_id[]=1&redirect_uri=x'];
    }

    public function testWrongResourceFiltersFailBeforeHttpRequest(): void
    {
        $http = new QueueClient([]);
        $factory = new Psr17Factory();
        $sdk = new Client(new Transport($http, $factory, $factory), 'test-token');

        try {
            $sdk->campaigns->list(new ListRequest('123', adIds: ['789']));
            self::fail('Expected invalid filter.');
        } catch (InvalidArgumentException) {
            self::assertSame(0, $http->count());
        }
    }

    public function testBoundaryPageSizesAreAccepted(): void
    {
        $minimum = new Pagination(1, 1);
        $maximum = new Pagination(1, 1000);

        self::assertSame(1, $minimum->pageSize);
        self::assertSame(1000, $maximum->pageSize);
    }
}
