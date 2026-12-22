<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class MutationResult
{
    public function __construct(public JsonObject $data, public string|null $requestId)
    {
    }
}
