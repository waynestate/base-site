<?php

namespace App\Support;

use App\Services\ApiCallCounter;
use Waynestate\Api\Connector;

class TrackedConnector extends Connector
{
    public function __construct(?string $apiKey, protected ApiCallCounter $counter)
    {
        parent::__construct($apiKey);
    }

    public function sendRequest($method = null, $args = null, $postmethod = 'get', $tryagain = true, $buildquery = true)
    {
        $this->counter->increment();

        return parent::sendRequest($method, $args, $postmethod, $tryagain, $buildquery);
    }
}
