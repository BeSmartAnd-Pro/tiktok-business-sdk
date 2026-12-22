<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Enum\BudgetMode;
use BeSmartAndPro\TikTokBusinessSdk\Enum\OperationStatus;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use InvalidArgumentException;

final readonly class CampaignCreate
{
    public function __construct(
        public string $advertiserId,
        public string $name,
        public string $objectiveType,
        public BudgetMode $budgetMode = BudgetMode::Unlimited,
        public float|null $budget = null,
        public OperationStatus $status = OperationStatus::Disable,
        public string|null $appPromotionType = null,
    ) {
        Validate::text($advertiserId, 'advertiserId');
        Validate::text($name, 'name');
        Validate::text($objectiveType, 'objectiveType');
        Validate::budget($budget);

        if ($status === OperationStatus::Delete || ($budgetMode !== BudgetMode::Unlimited && $budget === null)) {
            throw new InvalidArgumentException(
                'Creation requires ENABLE or DISABLE and a budget for capped campaigns.',
            );
        }
    }

    public function toJson(): string
    {
        return json_encode(array_filter([
            'advertiser_id' => $this->advertiserId,
            'campaign_name' => $this->name,
            'objective_type' => $this->objectiveType,
            'budget_mode' => $this->budgetMode->value,
            'budget' => $this->budget,
            'operation_status' => $this->status->value,
            'app_promotion_type' => $this->appPromotionType,
        ], static fn (string|float|null $value): bool => $value !== null), JSON_THROW_ON_ERROR);
    }
}
