<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\JsonObject;

final readonly class ReportRow
{
    /** @var array<array-key, string|int|float|bool|null> */
    public array $dimensions;
    /** @var array<array-key, string|int|float|bool|null> */
    public array $metrics;

    public function __construct(public JsonObject $data)
    {
        $this->dimensions = $data->object('dimensions')->scalars();
        $this->metrics = $data->object('metrics')->scalars();
    }
}
