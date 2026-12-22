<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Ad
{
    public string $id;
    public string|null $name;
    public string|null $operationStatus;
    public string|null $adGroupId;
    public string|null $campaignId;

    public function __construct(public JsonObject $data)
    {
        $this->id = $data->string('ad_id');
        $this->name = $data->optionalString('ad_name');
        $this->operationStatus = $data->optionalString('operation_status');
        $this->adGroupId = $data->optionalString('adgroup_id');
        $this->campaignId = $data->optionalString('campaign_id');
    }
}
