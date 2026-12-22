<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class AdGroup
{
    public string $id;
    public string|null $name;
    public string|null $operationStatus;
    public string|null $campaignId;

    public function __construct(public JsonObject $data)
    {
        $this->id = $data->string('adgroup_id');
        $this->name = $data->optionalString('adgroup_name');
        $this->operationStatus = $data->optionalString('operation_status');
        $this->campaignId = $data->optionalString('campaign_id');
    }
}
