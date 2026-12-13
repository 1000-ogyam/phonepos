<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class BranchContext
{
    public static function id(): ?int
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        if ($user->isOwner()) {
            $selected = session('branch_id');

            return $selected ? (int) $selected : null;
        }

        return $user->branch_id ? (int) $user->branch_id : null;
    }

    public static function requiredId(): int
    {
        $id = self::id();

        if (! $id) {
            throw ValidationException::withMessages([
                'branch' => 'Select a branch in the top bar before continuing.',
            ]);
        }

        return $id;
    }
}
