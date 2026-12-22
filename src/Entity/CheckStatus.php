<?php

namespace App\Entity;

/**
 * Result of testing one control. A control without a stored CheckResult counts as untested.
 */
enum CheckStatus: string
{
    case Untested = 'untested';
    case Ok = 'ok';
    case Fault = 'fault';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }
}
