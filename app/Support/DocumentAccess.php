<?php

namespace App\Support;

use App\Models\Offerte;
use App\Models\Order;
use App\Models\User;

/**
 * Bepaalt wie een offerte of order mag openen, bewerken, downloaden of verwijderen.
 */
class DocumentAccess
{
    public static function allows(?User $user, Offerte|Order|null $document): bool
    {
        if (! $user || ! $document) {
            return false;
        }

        if ($user->is_admin || (int) $document->user_id === (int) $user->id) {
            return true;
        }

        // Van een collega: alleen binnen hetzelfde bedrijf
        if ($user->is_architect || $user->is_production_employee || (int) $user->bedrijf_id <= 0) {
            return false;
        }

        $owner = User::find($document->user_id);

        return $owner !== null && (int) $owner->bedrijf_id === (int) $user->bedrijf_id;
    }

    public static function authorize(Offerte|Order|null $document): void
    {
        abort_if($document === null, 404);
        abort_unless(self::allows(auth()->user(), $document), 403);
    }

    public static function isStaff(?User $user): bool
    {
        return $user !== null && ($user->is_admin || $user->is_production_employee);
    }
}
