<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Enum;

enum BudgetMode: string
{
    case Daily = 'BUDGET_MODE_DAY';
    case Lifetime = 'BUDGET_MODE_TOTAL';
    case Unlimited = 'BUDGET_MODE_INFINITE';
}
