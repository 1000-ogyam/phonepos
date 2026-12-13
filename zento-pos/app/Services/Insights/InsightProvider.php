<?php

namespace App\Services\Insights;

interface InsightProvider
{
    /**
     * Rule-based today. Bind another implementation when an LLM provider is added.
     *
     * @return list<Insight>
     */
    public function generate(?int $branchId): array;
}
