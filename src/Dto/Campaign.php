<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Campaign
{
    public string $id;
    public string|null $name;
    public string|null $operationStatus;
    public string|null $objectiveType;

    public function __construct(public JsonObject $data)
    {
        $this->id = $data->string('campaign_id');
        $this->name = $data->optionalString('campaign_name');
        $this->operationStatus = $data->optionalString('operation_status');
        $this->objectiveType = $data->optionalString('objective_type');
    }
}
