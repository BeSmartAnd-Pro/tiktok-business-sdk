<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Tests;

use BeSmartAndPro\TikTokBusinessSdk\Client;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdCreative;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdGroupCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdGroupUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\CampaignCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\CampaignUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ListRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\MutationResult;
use BeSmartAndPro\TikTokBusinessSdk\Dto\Pagination;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ReportRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\StatusUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Enum\BudgetMode;
use BeSmartAndPro\TikTokBusinessSdk\Enum\OperationStatus;
use BeSmartAndPro\TikTokBusinessSdk\Enum\ReportLevel;
use BeSmartAndPro\TikTokBusinessSdk\Http\ApiConfiguration;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Resource\Authentication;
use BeSmartAndPro\TikTokBusinessSdk\Tests\Support\Fixture;
use BeSmartAndPro\TikTokBusinessSdk\Tests\Support\QueueClient;
use Closure;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HttpContractTest extends TestCase
{
    private const string ADV = '1800000000000000';
    private const string CAMPAIGN = '1800000000000001';
    private const string GROUP = '1800000000000002';
    private const string AD = '1800000000000003';

    public function testAuthorizationPreservesPortalSettingsAndReplacesState(): void
    {
        $http = new QueueClient([]);
        $auth = new Authentication($this->transport($http));
        $portal = 'https://business-api.tiktok.com/portal/auth?app_id=123'
            . '&redirect_uri=https%3A%2F%2Fexample.com%2Fcallback&state=old';

        $url = $auth->authorizationUrl($portal, 'a state & unicode ą');
        $queryString = parse_url($url, PHP_URL_QUERY);

        self::assertIsString($queryString);
        parse_str($queryString, $query);

        self::assertSame('https://business-api.tiktok.com/portal/auth', strtok($url, '?'));
        self::assertSame('123', $query['app_id']);
        self::assertSame('https://example.com/callback', $query['redirect_uri']);
        self::assertSame('a state & unicode ą', $query['state']);
        self::assertSame(0, $http->count());
    }

    public function testTokenExchangeHasNoAccessTokenHeaderAndMapsScopes(): void
    {
        $http = new QueueClient([new Response(200, [], Fixture::read('token'))]);
        $auth = new Authentication($this->transport($http));

        $token = $auth->exchangeCode('123', 'test-secret', 'single-use-code');
        $request = $http->request();

        self::assertSame('POST', $request->getMethod());
        self::assertSame(
            'https://business-api.tiktok.com/open_api/v1.3/oauth2/access_token/',
            (string) $request->getUri(),
        );
        self::assertFalse($request->hasHeader('Access-Token'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertJsonStringEqualsJsonString(
            '{"app_id":"123","secret":"test-secret","auth_code":"single-use-code"}',
            (string) $request->getBody(),
        );
        self::assertSame('fixture-token-not-a-credential', $token->accessToken);
        self::assertSame([self::ADV], $token->advertiserIds);
        self::assertSame([4], $token->scopes);
        self::assertSame('test-request-001', $token->requestId);
        self::assertSame(['accessToken' => '[redacted]'], $token->__debugInfo());
    }

    public function testAvailableAdvertisersUseSecretInQueryAndTokenInHeader(): void
    {
        $http = new QueueClient([new Response(200, [], Fixture::read('advertisers'))]);
        $sdk = new Client($this->transport($http), 'test-token');

        $advertisers = $sdk->advertisers->accessible('123', 'secret with & symbols');
        $request = $http->request();
        parse_str($request->getUri()->getQuery(), $query);

        self::assertSame('GET', $request->getMethod());
        self::assertSame('/open_api/v1.3/oauth2/advertiser/get/', $request->getUri()->getPath());
        self::assertSame(['app_id' => '123', 'secret' => 'secret with & symbols'], $query);
        self::assertSame('test-token', $request->getHeaderLine('Access-Token'));
        self::assertSame('', (string) $request->getBody());
        self::assertSame(self::ADV, $advertisers[0]->id);
        self::assertSame('Example advertiser', $advertisers[0]->name);
    }

    public function testAdvertiserInfoEncodesIdsAsJsonAndMapsDifferentNameField(): void
    {
        $http = new QueueClient([new Response(200, [], Fixture::read('advertiser-info'))]);
        $sdk = new Client($this->transport($http), 'test-token');

        $advertisers = $sdk->advertisers->info([self::ADV], ['name', 'currency']);
        parse_str($http->request()->getUri()->getQuery(), $query);

        self::assertSame('/open_api/v1.3/advertiser/info/', $http->request()->getUri()->getPath());
        self::assertSame('["' . self::ADV . '"]', $query['advertiser_ids']);
        self::assertSame('["name","currency","advertiser_id"]', $query['fields']);
        self::assertSame('Example advertiser', $advertisers[0]->name);
        self::assertSame('USD', $advertisers[0]->data->string('currency'));
    }

    public function testCampaignQueryAndPaginationRoundTrip(): void
    {
        $first = str_replace('"total_page": 1', '"total_page": 2', Fixture::read('campaigns'));
        $second = str_replace('"page": 1', '"page": 2', Fixture::read('campaigns'));
        $http = new QueueClient([new Response(200, [], $first), new Response(200, [], $second)]);
        $sdk = new Client($this->transport($http), 'test-token');
        $input = new ListRequest(self::ADV, fields: ['campaign_name'], campaignIds: [self::CAMPAIGN]);

        $page = $sdk->campaigns->list($input);
        $next = $page->pageInfo->next();

        self::assertNotNull($next);
        self::assertSame(2, $next->page);
        self::assertSame(100, $next->pageSize);
        self::assertSame(self::CAMPAIGN, $page->items[0]->id);
        self::assertSame('Traffic campaign', $page->items[0]->name);
        self::assertSame('TRAFFIC', $page->items[0]->objectiveType);
        self::assertSame('test-request-001', $page->requestId);
        parse_str($http->request()->getUri()->getQuery(), $query);
        self::assertSame('1', $query['page']);
        self::assertSame('100', $query['page_size']);
        self::assertSame('{"campaign_ids":["' . self::CAMPAIGN . '"]}', $query['filtering']);
        self::assertSame('["campaign_name","campaign_id"]', $query['fields']);
        self::assertFalse($http->request()->hasHeader('Content-Type'));
        self::assertSame('application/json', $http->request()->getHeaderLine('Accept'));

        $last = $sdk->campaigns->list(new ListRequest(self::ADV, $next));

        self::assertNull($last->pageInfo->next());
        self::assertStringContainsString('page=2', $http->request(1)->getUri()->getQuery());
    }

    public function testAdGroupsAndAdsMapTheirParentIds(): void
    {
        $http = new QueueClient([
            new Response(200, [], Fixture::read('adgroups')),
            new Response(200, [], Fixture::read('ads')),
        ]);
        $sdk = new Client($this->transport($http), 'test-token');

        $groups = $sdk->adGroups->list(new ListRequest(self::ADV, campaignIds: [self::CAMPAIGN]));
        $ads = $sdk->ads->list(new ListRequest(self::ADV, adGroupIds: [self::GROUP], adIds: [self::AD]));

        self::assertSame(self::GROUP, $groups->items[0]->id);
        self::assertSame(self::CAMPAIGN, $groups->items[0]->campaignId);
        self::assertSame(self::AD, $ads->items[0]->id);
        self::assertSame(self::GROUP, $ads->items[0]->adGroupId);
        self::assertSame('/open_api/v1.3/adgroup/get/', $http->request()->getUri()->getPath());
        self::assertSame('/open_api/v1.3/ad/get/', $http->request(1)->getUri()->getPath());
        parse_str($http->request(1)->getUri()->getQuery(), $query);
        self::assertSame(
            '{"adgroup_ids":["' . self::GROUP . '"],"ad_ids":["' . self::AD . '"]}',
            $query['filtering'],
        );
    }

    public function testReportEncodesDimensionsMetricsDatesAndKeepsDecimalStrings(): void
    {
        $http = new QueueClient([new Response(200, [], Fixture::read('report'))]);
        $sdk = new Client($this->transport($http), 'test-token');
        $input = new ReportRequest(
            self::ADV,
            '2026-01-01',
            '2026-01-31',
            ReportLevel::Campaign,
            ['campaign_id', 'stat_time_day'],
            ['spend', 'impressions', 'clicks'],
            new Pagination(2, 1000),
        );

        $page = $sdk->reporting->synchronous($input);
        parse_str($http->request()->getUri()->getQuery(), $query);

        self::assertSame('GET', $http->request()->getMethod());
        self::assertSame('/open_api/v1.3/report/integrated/get/', $http->request()->getUri()->getPath());
        self::assertSame([
            'advertiser_id' => self::ADV,
            'report_type' => 'BASIC',
            'service_type' => 'AUCTION',
            'data_level' => 'AUCTION_CAMPAIGN',
            'dimensions' => '["campaign_id","stat_time_day"]',
            'metrics' => '["spend","impressions","clicks"]',
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-31',
            'page' => '2',
            'page_size' => '1000',
        ], $query);
        self::assertSame('12.34', $page->items[0]->metrics['spend']);
        self::assertSame(self::CAMPAIGN, $page->items[0]->dimensions['campaign_id']);
    }

    /** @param Closure(Client): MutationResult $operation */
    #[DataProvider('mutations')]
    public function testMutationHttpContracts(Closure $operation, string $path, string $body, string $fixture): void
    {
        $http = new QueueClient([new Response(200, [], Fixture::read($fixture))]);
        $sdk = new Client($this->transport($http), 'test-token');

        $result = $operation($sdk);
        $request = $http->request();

        self::assertSame('POST', $request->getMethod());
        self::assertSame('/open_api/v1.3/' . $path . '/', $request->getUri()->getPath());
        self::assertSame('', $request->getUri()->getQuery());
        self::assertSame('test-token', $request->getHeaderLine('Access-Token'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertJsonStringEqualsJsonString($body, (string) $request->getBody());
        self::assertSame('test-request-001', $result->requestId);
        self::assertJsonStringEqualsJsonString(
            Fixture::read($fixture),
            '{"code":0,"message":"OK","request_id":"test-request-001","data":' . $result->data->toJson() . '}',
        );
        self::assertSame(1, $http->count());
    }

    /** @return iterable<string, array{Closure(Client): MutationResult, string, string, string}> */
    public static function mutations(): iterable
    {
        yield 'campaign create' => [
            static fn (Client $sdk): MutationResult => $sdk->campaigns->create(new CampaignCreate(
                self::ADV,
                'Traffic campaign',
                'TRAFFIC',
                BudgetMode::Lifetime,
                500.0,
            )),
            'campaign/create',
            Fixture::read('Requests/campaign-create'),
            'campaign-created',
        ];
        yield 'campaign update' => [
            static fn (Client $sdk): MutationResult => $sdk->campaigns->update(new CampaignUpdate(
                self::ADV,
                self::CAMPAIGN,
                name: 'Renamed',
                budget: 600.0,
            )),
            'campaign/update',
            Fixture::read('Requests/campaign-update'),
            'campaign-created',
        ];
        yield 'campaign status' => [
            static fn (Client $sdk): MutationResult => $sdk->campaigns->updateStatus(new StatusUpdate(
                self::ADV,
                [self::CAMPAIGN],
                OperationStatus::Disable,
            )),
            'campaign/status/update',
            Fixture::read('Requests/campaign-status'),
            'campaign-status',
        ];
        yield 'ad group create' => [
            static fn (Client $sdk): MutationResult => $sdk->adGroups->create(new AdGroupCreate(
                self::ADV,
                self::CAMPAIGN,
                'Website visitors',
                50.0,
                BudgetMode::Daily,
                'CPC',
                'CLICK',
                'PACING_MODE_SMOOTH',
                'SCHEDULE_FROM_NOW',
                '2026-01-01 00:00:00',
                ['6252001'],
                'WEBSITE',
                bidType: 'BID_TYPE_NO_BID',
            )),
            'adgroup/create',
            Fixture::read('Requests/adgroup-create'),
            'adgroup-created',
        ];
        yield 'ad group update' => [
            static fn (Client $sdk): MutationResult => $sdk->adGroups->update(new AdGroupUpdate(
                self::ADV,
                self::GROUP,
                budget: 75.0,
            )),
            'adgroup/update',
            Fixture::read('Requests/adgroup-update'),
            'adgroup-created',
        ];
        yield 'ad group status' => [
            static fn (Client $sdk): MutationResult => $sdk->adGroups->updateStatus(new StatusUpdate(
                self::ADV,
                [self::GROUP],
                OperationStatus::Enable,
            )),
            'adgroup/status/update',
            Fixture::read('Requests/adgroup-status'),
            'adgroup-status',
        ];
        yield 'ad create' => [
            static fn (Client $sdk): MutationResult => $sdk->ads->create(new AdCreate(
                self::ADV,
                self::GROUP,
                [new AdCreative(
                    'Video creative',
                    'SINGLE_VIDEO',
                    'Visit our website',
                    'TT_USER',
                    'identity-id',
                    'https://example.com',
                    'LEARN_MORE',
                    'uploaded-video-id',
                )],
            )),
            'ad/create',
            Fixture::read('Requests/ad-create'),
            'ad-created',
        ];
        yield 'ad update' => [
            static fn (Client $sdk): MutationResult => $sdk->ads->update(new AdUpdate(
                self::ADV,
                self::GROUP,
                self::AD,
                name: 'Renamed ad',
            )),
            'ad/update',
            Fixture::read('Requests/ad-update'),
            'ad-created',
        ];
        yield 'ad status' => [
            static fn (Client $sdk): MutationResult => $sdk->ads->updateStatus(new StatusUpdate(
                self::ADV,
                [self::AD],
                OperationStatus::Delete,
            )),
            'ad/status/update',
            Fixture::read('Requests/ad-status'),
            'ad-status',
        ];
    }

    private function transport(QueueClient $http): Transport
    {
        $factory = new Psr17Factory();

        return new Transport($http, $factory, $factory, new ApiConfiguration());
    }
}
