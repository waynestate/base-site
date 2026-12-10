<?php

namespace App\Support;

use App\Services\ApiCallCounter;
use Waynestate\Api\News;

class TrackedNews extends News
{
    public function __construct(protected ApiCallCounter $counter)
    {
        parent::__construct();
    }

    public function request($method = '', $params = [])
    {
        $this->counter->increment();

        return parent::request($method, $params);
    }
}
