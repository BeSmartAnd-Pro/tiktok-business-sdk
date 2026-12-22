<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Resource;

use BeSmartAndPro\TikTokBusinessSdk\Dto\Token;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use InvalidArgumentException;

final readonly class Authentication
{
    public function __construct(private Transport $transport)
    {
    }

    /** Use the advertiser authorization URL generated in My Apps, preserving its app and redirect settings. */
    public function authorizationUrl(string $portalAuthorizationUrl, string $state): string
    {
        Validate::text($state, 'state');
        $parts = parse_url($portalAuthorizationUrl);

        if (
            $parts === false || ($parts['scheme'] ?? '') !== 'https'
            || ($parts['host'] ?? '') !== 'business-api.tiktok.com'
            || ($parts['path'] ?? '') !== '/portal/auth'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port']) || isset($parts['fragment'])
        ) {
            throw new InvalidArgumentException('Use the advertiser authorization URL from TikTok My Apps.');
        }

        parse_str($parts['query'] ?? '', $query);

        if (!is_string($query['app_id'] ?? null) || !is_string($query['redirect_uri'] ?? null)) {
            throw new InvalidArgumentException('Authorization URL requires app_id and redirect_uri.');
        }

        Validate::text($query['app_id'], 'app_id');
        Validate::text($query['redirect_uri'], 'redirect_uri');
        $query['state'] = $state;

        return 'https://business-api.tiktok.com/portal/auth?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode(
        string $appId,
        #[\SensitiveParameter] string $secret,
        #[\SensitiveParameter] string $authCode,
    ): Token {
        Validate::text($appId, 'appId');
        Validate::text($secret, 'secret');
        Validate::text($authCode, 'authCode');
        $json = json_encode(['app_id' => $appId, 'secret' => $secret, 'auth_code' => $authCode], JSON_THROW_ON_ERROR);

        return Token::fromJson($this->transport->post('oauth2/access_token/', null, $json));
    }
}
