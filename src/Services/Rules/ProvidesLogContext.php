<?php

namespace PratikDabhi\Firewall\Services\Rules;

/**
 * Optional: a rule that can say more about the request it just blocked.
 */
interface ProvidesLogContext
{
    /**
     * @return array{rule_id?: int|null, country_code?: string|null}
     */
    public function logContext(): array;
}
