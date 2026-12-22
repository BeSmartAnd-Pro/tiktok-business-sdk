<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use InvalidArgumentException;

/** Standard video or image creative. Uploads and identity discovery belong to the application. */
final readonly class AdCreative
{
    /** @param list<string> $imageIds */
    public function __construct(
        public string $name,
        public string $format,
        public string $text,
        public string $identityType,
        public string $identityId,
        public string $landingPageUrl,
        public string $callToAction,
        public string|null $videoId = null,
        public array $imageIds = [],
    ) {
        $requiredFields = [
            'name' => $name,
            'format' => $format,
            'text' => $text,
            'identityType' => $identityType,
            'identityId' => $identityId,
            'landingPageUrl' => $landingPageUrl,
            'callToAction' => $callToAction,
        ];

        foreach ($requiredFields as $key => $value) {
            Validate::text($value, $key);
        }

        if ($videoId === null && $imageIds === []) {
            throw new InvalidArgumentException('A creative requires uploaded video or image IDs.');
        }

        if ($videoId !== null) {
            Validate::text($videoId, 'videoId');
        }

        if ($imageIds !== []) {
            Validate::strings($imageIds, 'imageIds');
        }
    }

    /** @return array<string, string|list<string>> */
    public function payload(): array
    {
        return array_filter([
            'ad_name' => $this->name,
            'ad_format' => $this->format,
            'ad_text' => $this->text,
            'identity_type' => $this->identityType,
            'identity_id' => $this->identityId,
            'landing_page_url' => $this->landingPageUrl,
            'call_to_action' => $this->callToAction,
            'video_id' => $this->videoId,
            'image_ids' => $this->imageIds === [] ? null : $this->imageIds,
        ], static fn (string|array|null $value): bool => $value !== null);
    }
}
