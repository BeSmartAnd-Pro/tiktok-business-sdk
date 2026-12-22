<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Http;

use InvalidArgumentException;

final readonly class ApiConfiguration
{
    public function __construct(
        public string $baseUrl = 'https://business-api.tiktok.com/open_api',
        public string $version = 'v1.3',
        public int $maxRetries = 0,
    ) {
        $parts = parse_url($baseUrl);

        if (
            $parts === false || ($parts['scheme'] ?? '') !== 'https'
            || !isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || isset($parts['query']) || isset($parts['fragment'])
        ) {
            throw new InvalidArgumentException(
                'Use an absolute HTTPS API URL without credentials, query or fragment.',
            );
        }

        if (!preg_match('/^v[0-9]+\.[0-9]+$/D', $version) || $maxRetries < 0 || $maxRetries > 3) {
            throw new InvalidArgumentException('Invalid API version or retry count (0..3).');
        }
    }

    public function url(string $path): string
    {
        return rtrim($this->baseUrl, '/') . '/' . $this->version . '/' . ltrim($path, '/');
    }
}
