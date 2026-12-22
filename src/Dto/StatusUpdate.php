<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Enum\OperationStatus;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;

final readonly class StatusUpdate
{
    /** @param list<string> $ids */
    public function __construct(public string $advertiserId, public array $ids, public OperationStatus $status)
    {
        Validate::text($advertiserId, 'advertiserId');
        Validate::strings($ids, 'ids');
    }

    /** @param 'campaign_ids'|'adgroup_ids'|'ad_ids' $idField */
    public function toJson(string $idField): string
    {
        return json_encode([
            'advertiser_id' => $this->advertiserId,
            $idField => $this->ids,
            'operation_status' => $this->status->value,
        ], JSON_THROW_ON_ERROR);
    }
}
