<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk;

use BeSmartAndPro\TikTokBusinessSdk\Http\Transport;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use BeSmartAndPro\TikTokBusinessSdk\Resource\AdGroups;
use BeSmartAndPro\TikTokBusinessSdk\Resource\Ads;
use BeSmartAndPro\TikTokBusinessSdk\Resource\Advertisers;
use BeSmartAndPro\TikTokBusinessSdk\Resource\Authentication;
use BeSmartAndPro\TikTokBusinessSdk\Resource\Campaigns;
use BeSmartAndPro\TikTokBusinessSdk\Resource\Reporting;

final readonly class Client
{
    public Authentication $authentication;
    public Advertisers $advertisers;
    public Campaigns $campaigns;
    public AdGroups $adGroups;
    public Ads $ads;
    public Reporting $reporting;

    public function __construct(Transport $transport, #[\SensitiveParameter] string $accessToken)
    {
        Validate::text($accessToken, 'accessToken');
        $this->authentication = new Authentication($transport);
        $this->advertisers = new Advertisers($transport, $accessToken);
        $this->campaigns = new Campaigns($transport, $accessToken);
        $this->adGroups = new AdGroups($transport, $accessToken);
        $this->ads = new Ads($transport, $accessToken);
        $this->reporting = new Reporting($transport, $accessToken);
    }
}
