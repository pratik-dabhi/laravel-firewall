<?php

namespace PratikDabhi\Firewall\Services\Rules;

/**
 * Implemented by rules whose block is temporary.
 */
interface ProvidesRetryAfter
{
    /**
     * Seconds until the IP may try again.
     */
    public function retryAfter(string $ip): int;
}
