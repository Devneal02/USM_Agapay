<?php

namespace App\Domain\Auth\Enums;

/**
 * PresentationProfile
 *
 * Frontend composition metadata attached to a role. A presentation profile
 * only controls how the Dashboard, Reports, and landing experience are
 * composed for that role — it is NEVER an authorization mechanism. Every
 * action remains gated by Spatie permissions and the Laravel policies.
 */
enum PresentationProfile: string
{
    case CLIENT = 'CLIENT';
    case STAFF = 'STAFF';
    case OFFICE = 'OFFICE';
    case SYSTEM = 'SYSTEM';

    /**
     * The profile a role falls back to when none is stored.
     */
    public static function default(): self
    {
        return self::CLIENT;
    }

    /**
     * @return array<string, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}
