<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Exception;

class SdkException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int|null $apiCode = null,
        public readonly string|null $requestId = null,
        public readonly int|null $httpStatus = null,
    ) {
        parent::__construct($message);
    }
}
