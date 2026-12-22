<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Resource;

use BeSmartAndPro\TikTokBusinessSdk\Dto\Advertiser;
use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;

final readonly class Advertisers
{
    public function __construct(private Transport $transport, #[\SensitiveParameter] private string $token)
    {
    }

    /** @return list<Advertiser> */
    public function accessible(string $appId, #[\SensitiveParameter] string $secret): array
    {
        Validate::text($appId, 'appId');
        Validate::text($secret, 'secret');
        $data = $this->transport->get(
            'oauth2/advertiser/get/',
            $this->token,
            ['app_id' => $appId, 'secret' => $secret],
        );

        return array_map(static fn (JsonObject $item): Advertiser => new Advertiser($item), $data->objects('list'));
    }

    /**
     * @param list<string> $advertiserIds
     * @param list<string> $fields
     * @return list<Advertiser>
     */
    public function info(array $advertiserIds, array $fields = []): array
    {
        Validate::strings($advertiserIds, 'advertiserIds', 100);
        $query = ['advertiser_ids' => json_encode($advertiserIds, JSON_THROW_ON_ERROR)];

        if ($fields !== []) {
            Validate::strings($fields, 'fields');
            $query['fields'] = json_encode(
                array_values(array_unique([...$fields, 'advertiser_id'])),
                JSON_THROW_ON_ERROR,
            );
        }

        $data = $this->transport->get('advertiser/info/', $this->token, $query);

        return array_map(static fn (JsonObject $item): Advertiser => new Advertiser($item), $data->objects('list'));
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['token' => '[redacted]'];
    }
}
