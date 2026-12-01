<?php

namespace App\Modules\Organizations;

/**
 * Fixed organization-level role enum (docs/03-architecture.md §5).
 * Ordered from most to least privileged — rank() exists so Policies can
 * do "at least Admin" checks without a chain of OR comparisons.
 */
enum OrganizationRole: string
{
    case Owner = 'owner';
    case Admin = 'admin';
    case ProjectManager = 'project_manager';
    case Developer = 'developer';
    case Viewer = 'viewer';

    public function rank(): int
    {
        return match ($this) {
            self::Owner => 4,
            self::Admin => 3,
            self::ProjectManager => 2,
            self::Developer => 1,
            self::Viewer => 0,
        };
    }

    public function atLeast(self $other): bool
    {
        return $this->rank() >= $other->rank();
    }

    /** Roles that can be granted via an invitation (Owner is never invited — see FR-6/FR-9). */
    public static function invitable(): array
    {
        return [self::Admin, self::ProjectManager, self::Developer, self::Viewer];
    }
}
