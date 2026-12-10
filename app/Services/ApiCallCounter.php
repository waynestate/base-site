<?php

namespace App\Services;

class ApiCallCounter
{
    protected int $count = 0;

    public function increment(): void
    {
        $this->count++;
    }

    public function count(): int
    {
        return $this->count;
    }

    public function reset(): void
    {
        $this->count = 0;
    }
}
