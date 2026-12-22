<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class Token
{
    /**
     * @param list<string> $advertiserIds
     * @param list<int> $scopes
     */
    public function __construct(
        #[\SensitiveParameter] public string $accessToken,
        public array $advertiserIds,
        public array $scopes,
        public string|null $requestId,
    ) {
    }

    public static function fromJson(#[\SensitiveParameter] JsonObject $data): self
    {
        return new self(
            $data->string('access_token'),
            $data->strings('advertiser_ids'),
            $data->integers('scope'),
            $data->requestId,
        );
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['accessToken' => '[redacted]'];
    }
}
