<?php

namespace App\Services\Insights;

class Insight
{
    public function __construct(
        public string $title,
        public string $body,
        public string $tone,
        public ?string $url = null,
    ) {}
}
