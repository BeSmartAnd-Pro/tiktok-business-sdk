<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Advertiser
{
    public string $id;
    public string|null $name;
    public string|null $operationStatus;

    public function __construct(public JsonObject $data)
    {
        $this->id = $data->string('advertiser_id');
        $this->name = $data->optionalString('advertiser_name') ?? $data->optionalString('name');
        $this->operationStatus = $data->optionalString('operation_status');
    }
}
