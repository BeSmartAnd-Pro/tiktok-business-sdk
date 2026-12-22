<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Resource;

use BeSmartAndPro\TikTokBusinessSdk\Dto\Campaign;
use BeSmartAndPro\TikTokBusinessSdk\Dto\CampaignCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\CampaignUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ListRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\MutationResult;
use BeSmartAndPro\TikTokBusinessSdk\Dto\Page;
use BeSmartAndPro\TikTokBusinessSdk\Dto\PageInfo;
use BeSmartAndPro\TikTokBusinessSdk\Dto\StatusUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Campaigns
{
    public function __construct(private Transport $transport, #[\SensitiveParameter] private string $token)
    {
    }

    /** @return Page<Campaign> */
    public function list(ListRequest $request): Page
    {
        if ($request->adGroupIds !== [] || $request->adIds !== []) {
            throw new \InvalidArgumentException('The selected filters do not apply to this resource.');
        }

        $query = $request->query();

        if ($request->fields !== []) {
            $query['fields'] = json_encode(
                array_values(array_unique([...$request->fields, 'campaign_id'])),
                JSON_THROW_ON_ERROR,
            );
        }

        $data = $this->transport->get('campaign/get/', $this->token, $query);

        return new Page(
            array_map(static fn (JsonObject $item): Campaign => new Campaign($item), $data->objects('list')),
            PageInfo::fromJson($data->object('page_info')),
            $data->requestId,
        );
    }

    public function create(CampaignCreate $request): MutationResult
    {
        $data = $this->transport->post('campaign/create/', $this->token, $request->toJson());

        return new MutationResult($data, $data->requestId);
    }

    public function update(CampaignUpdate $request): MutationResult
    {
        $data = $this->transport->post('campaign/update/', $this->token, $request->toJson());

        return new MutationResult($data, $data->requestId);
    }

    public function updateStatus(StatusUpdate $request): MutationResult
    {
        $data = $this->transport->post('campaign/status/update/', $this->token, $request->toJson('campaign_ids'));

        return new MutationResult($data, $data->requestId);
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['token' => '[redacted]'];
    }
}
