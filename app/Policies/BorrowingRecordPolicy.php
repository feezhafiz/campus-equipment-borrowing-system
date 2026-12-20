<?php

namespace App\Policies;

use App\Models\BorrowingRecord;
use App\Models\User;

class BorrowingRecordPolicy
{
    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    public function update(User $user, BorrowingRecord $record): bool
    {
        return $user->isStudent() && $user->user_id === $record->user_id && $record->status === 'Pending';
    }

    public function delete(User $user, BorrowingRecord $record): bool
    {
        return $this->update($user, $record);
    }

    /** Permohonan yang diluluskan boleh dibatalkan sebelum barang dikutip. */
    public function cancel(User $user, BorrowingRecord $record): bool
    {
        return $record->status === 'Approved' && ($user->isAdmin() || $user->user_id === $record->user_id);
    }

    public function process(User $user, BorrowingRecord $record): bool
    {
        return $user->isAdmin() && $record->status === 'Pending';
    }
}
