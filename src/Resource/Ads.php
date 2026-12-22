<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Resource;

use BeSmartAndPro\TikTokBusinessSdk\Dto\Ad;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdCreate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\AdUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Dto\ListRequest;
use BeSmartAndPro\TikTokBusinessSdk\Dto\MutationResult;
use BeSmartAndPro\TikTokBusinessSdk\Dto\Page;
use BeSmartAndPro\TikTokBusinessSdk\Dto\PageInfo;
use BeSmartAndPro\TikTokBusinessSdk\Dto\StatusUpdate;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Ads
{
    public function __construct(private Transport $transport, #[\SensitiveParameter] private string $token)
    {
    }

    /** @return Page<Ad> */
    public function list(ListRequest $request): Page
    {
        $query = $request->query();

        if ($request->fields !== []) {
            $query['fields'] = json_encode(
                array_values(array_unique([...$request->fields, 'ad_id'])),
                JSON_THROW_ON_ERROR,
            );
        }

        $data = $this->transport->get('ad/get/', $this->token, $query);

        return new Page(
            array_map(static fn (JsonObject $item): Ad => new Ad($item), $data->objects('list')),
            PageInfo::fromJson($data->object('page_info')),
            $data->requestId,
        );
    }

    public function create(AdCreate $request): MutationResult
    {
        $data = $this->transport->post('ad/create/', $this->token, $request->toJson());

        return new MutationResult($data, $data->requestId);
    }

    public function update(AdUpdate $request): MutationResult
    {
        $data = $this->transport->post('ad/update/', $this->token, $request->toJson());

        return new MutationResult($data, $data->requestId);
    }

    public function updateStatus(StatusUpdate $request): MutationResult
    {
        $data = $this->transport->post('ad/status/update/', $this->token, $request->toJson('ad_ids'));

        return new MutationResult($data, $data->requestId);
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['token' => '[redacted]'];
    }
}
