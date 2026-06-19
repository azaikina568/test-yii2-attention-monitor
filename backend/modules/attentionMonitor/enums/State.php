<?php

declare(strict_types=1);

namespace app\modules\attentionMonitor\enums;

final class State
{
    public const ENGAGED = 'engaged';
    public const DISTRACTED = 'distracted';
    public const ABSENT = 'absent';

    public static function all(): array
    {
        return [self::ENGAGED, self::DISTRACTED, self::ABSENT];
    }

    public static function isValid(mixed $value): bool
    {
        return in_array($value, self::all(), true);
    }
}
