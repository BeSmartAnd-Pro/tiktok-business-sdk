<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;

/** Patch one ad's name or text without replacing the other creative fields. */
final readonly class AdUpdate
{
    public function __construct(
        public string $advertiserId,
        public string $adGroupId,
        public string $adId,
        public string|null $name = null,
        public string|null $text = null,
    ) {
        Validate::text($advertiserId, 'advertiserId');
        Validate::text($adGroupId, 'adGroupId');
        Validate::text($adId, 'adId');

        if ($name === null && $text === null) {
            throw new \InvalidArgumentException('At least one creative update is required.');
        }

        if ($name !== null) {
            Validate::text($name, 'name');
        }

        if ($text !== null) {
            Validate::text($text, 'text');
        }
    }

    public function toJson(): string
    {
        return json_encode([
            'advertiser_id' => $this->advertiserId,
            'adgroup_id' => $this->adGroupId,
            'patch_update' => true,
            'creatives' => [array_filter([
                'ad_id' => $this->adId,
                'ad_name' => $this->name,
                'ad_text' => $this->text,
            ], static fn (string|null $value): bool => $value !== null)],
        ], JSON_THROW_ON_ERROR);
    }
}
