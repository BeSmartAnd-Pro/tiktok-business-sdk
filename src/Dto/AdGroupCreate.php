<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Enum\BudgetMode;
use BeSmartAndPro\TikTokBusinessSdk\Enum\OperationStatus;
use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;
use InvalidArgumentException;

/** A standard auction ad group; objective-specific combinations are validated by TikTok. */
final readonly class AdGroupCreate
{
    /**
     * @param list<string> $locationIds
     * @param list<string> $placements
     */
    public function __construct(
        public string $advertiserId,
        public string $campaignId,
        public string $name,
        public float $budget,
        public BudgetMode $budgetMode,
        public string $billingEvent,
        public string $optimizationGoal,
        public string $pacing,
        public string $scheduleType,
        public string $scheduleStartTime,
        public array $locationIds,
        public string $promotionType,
        public string $placementType = 'PLACEMENT_TYPE_AUTOMATIC',
        public array $placements = [],
        public string|null $scheduleEndTime = null,
        public string|null $bidType = null,
        public float|null $bidPrice = null,
        public string|null $pixelId = null,
        public string|null $optimizationEvent = null,
        public OperationStatus $status = OperationStatus::Disable,
    ) {
        $requiredFields = [
            'advertiserId' => $advertiserId,
            'campaignId' => $campaignId,
            'name' => $name,
            'billingEvent' => $billingEvent,
            'optimizationGoal' => $optimizationGoal,
            'pacing' => $pacing,
            'scheduleType' => $scheduleType,
            'scheduleStartTime' => $scheduleStartTime,
            'promotionType' => $promotionType,
            'placementType' => $placementType,
        ];

        foreach ($requiredFields as $key => $value) {
            Validate::text($value, $key);
        }

        Validate::budget($budget);
        Validate::budget($bidPrice);
        Validate::strings($locationIds, 'locationIds');

        if ($placements !== []) {
            Validate::strings($placements, 'placements');
        }

        if ($budgetMode === BudgetMode::Unlimited || $status === OperationStatus::Delete) {
            throw new InvalidArgumentException(
                'Ad group creation requires a capped budget and an ENABLE or DISABLE status.',
            );
        }
    }

    public function toJson(): string
    {
        return json_encode(array_filter([
            'advertiser_id' => $this->advertiserId,
            'campaign_id' => $this->campaignId,
            'adgroup_name' => $this->name,
            'budget' => $this->budget,
            'budget_mode' => $this->budgetMode->value,
            'billing_event' => $this->billingEvent,
            'optimization_goal' => $this->optimizationGoal,
            'pacing' => $this->pacing,
            'schedule_type' => $this->scheduleType,
            'schedule_start_time' => $this->scheduleStartTime,
            'schedule_end_time' => $this->scheduleEndTime,
            'location_ids' => $this->locationIds,
            'promotion_type' => $this->promotionType,
            'placement_type' => $this->placementType,
            'placements' => $this->placements === [] ? null : $this->placements,
            'bid_type' => $this->bidType,
            'bid_price' => $this->bidPrice,
            'pixel_id' => $this->pixelId,
            'optimization_event' => $this->optimizationEvent,
            'operation_status' => $this->status->value,
        ], static fn (string|float|array|null $value): bool => $value !== null), JSON_THROW_ON_ERROR);
    }
}
