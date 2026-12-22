<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use InvalidArgumentException;

final readonly class CampaignUpdate
{
    public function __construct(
        public string $advertiserId,
        public string $id,
        public string|null $name = null,
        public float|null $budget = null,
    ) {
        Validate::text($advertiserId, 'advertiserId');
        Validate::text($id, 'id');
        Validate::budget($budget);

        if ($name !== null) {
            Validate::text($name, 'name');
        }

        if ($name === null && $budget === null) {
            throw new InvalidArgumentException('At least one update is required.');
        }
    }

    public function toJson(): string
    {
        return json_encode(array_filter([
            'advertiser_id' => $this->advertiserId,
            'campaign_id' => $this->id,
            'campaign_name' => $this->name,
            'budget' => $this->budget,
        ], static fn (string|float|null $value): bool => $value !== null), JSON_THROW_ON_ERROR);
    }
}
