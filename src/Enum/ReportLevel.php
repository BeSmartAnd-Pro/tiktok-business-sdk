<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Enum;

enum ReportLevel: string
{
    case Advertiser = 'AUCTION_ADVERTISER';
    case Campaign = 'AUCTION_CAMPAIGN';
    case AdGroup = 'AUCTION_ADGROUP';
    case Ad = 'AUCTION_AD';
}
