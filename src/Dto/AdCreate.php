<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use InvalidArgumentException;

final readonly class AdCreate
{
    /** @var non-empty-list<AdCreative> */
    public array $creatives;

    /** @param array<array-key, AdCreative> $creatives */
    public function __construct(public string $advertiserId, public string $adGroupId, array $creatives)
    {
        Validate::text($advertiserId, 'advertiserId');
        Validate::text($adGroupId, 'adGroupId');

        if (!array_is_list($creatives) || count($creatives) < 1 || count($creatives) > 20) {
            throw new InvalidArgumentException('Pass between 1 and 20 creatives.');
        }

        $this->creatives = $creatives;
    }

    public function toJson(): string
    {
        return json_encode([
            'advertiser_id' => $this->advertiserId,
            'adgroup_id' => $this->adGroupId,
            'creatives' => array_map(static fn (AdCreative $creative): array => $creative->payload(), $this->creatives),
        ], JSON_THROW_ON_ERROR);
    }
}
