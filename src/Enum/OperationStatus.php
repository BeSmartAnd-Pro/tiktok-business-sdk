<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Enum;

enum OperationStatus: string
{
    case Enable = 'ENABLE';
    case Disable = 'DISABLE';
    case Delete = 'DELETE';
}
