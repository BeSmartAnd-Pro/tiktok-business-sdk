<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Resource;

use BeSmartAndPro\TikTokBusinessSdk\Dto\Page;
use BeSmartAndPro\TikTokBusinessSdk\Dto\PageInfo;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ReportRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ReportRow;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Reporting
{
    public function __construct(private Transport $transport, #[\SensitiveParameter] private string $token)
    {
    }

    /** @return Page<ReportRow> */
    public function synchronous(ReportRequest $request): Page
    {
        $data = $this->transport->get('report/integrated/get/', $this->token, $request->query());

        return new Page(
            array_map(static fn (JsonObject $item): ReportRow => new ReportRow($item), $data->objects('list')),
            PageInfo::fromJson($data->object('page_info')),
            $data->requestId,
        );
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['token' => '[redacted]'];
    }
}
