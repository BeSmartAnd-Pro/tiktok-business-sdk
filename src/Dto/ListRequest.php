<?php

declare(strict_types=1);

namespace BeSmartAndPro\TikTokBusinessSdk\Dto;

use BeSmartAndPro\TikTokBusinessSdk\Internal\Validate;

final readonly class ListRequest
{
    /**
     * @param list<string> $fields
     * @param list<string> $campaignIds
     * @param list<string> $adGroupIds
     * @param list<string> $adIds
     */
    public function __construct(
        public string $advertiserId,
        public Pagination $pagination = new Pagination(),
        public array $fields = [],
        public array $campaignIds = [],
        public array $adGroupIds = [],
        public array $adIds = [],
    ) {
        Validate::text($advertiserId, 'advertiserId');

        $lists = [
            'fields' => $fields,
            'campaignIds' => $campaignIds,
            'adGroupIds' => $adGroupIds,
            'adIds' => $adIds,
        ];

        foreach ($lists as $key => $values) {
            if ($values !== []) {
                Validate::strings($values, $key, 100);
            }
        }
    }

    /** @return array<string, string|int> */
    public function query(): array
    {
        $query = [
            'advertiser_id' => $this->advertiserId,
            'page' => $this->pagination->page,
            'page_size' => $this->pagination->pageSize,
        ];
        $filter = [];

        $idFilters = [
            'campaign_ids' => $this->campaignIds,
            'adgroup_ids' => $this->adGroupIds,
            'ad_ids' => $this->adIds,
        ];

        foreach ($idFilters as $key => $ids) {
            if ($ids !== []) {
                $filter[$key] = $ids;
            }
        }

        if ($filter !== []) {
            $query['filtering'] = json_encode($filter, JSON_THROW_ON_ERROR);
        }

        if ($this->fields !== []) {
            $query['fields'] = json_encode($this->fields, JSON_THROW_ON_ERROR);
        }

        return $query;
    }
}
