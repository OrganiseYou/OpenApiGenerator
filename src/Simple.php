<?php

declare(strict_types=1);

namespace OrganiseYou\OpenApi;

class Simple
{
    /**
     * Example method to sum
     *
     * @param float $a Give a float value
     * @param float $b Give a float value
     *
     * @return float
     */
    public function sum(float $a, float $b)
    {
        return $a + $b;
    }
}
