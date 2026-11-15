<?php
namespace App\Policies;
use App\Models\{User, BorrowingRecord};
class BorrowingRecordPolicy
{
    public function create(User $user): bool { return $user->role === 'Student'; }
    public function update(User $user, BorrowingRecord $record): bool {
        return $user->role === 'Student' && $user->user_id === $record->user_id && $record->status === 'Pending';
    }
    public function delete(User $user, BorrowingRecord $record): bool { return $this->update($user, $record); }
    public function process(User $user, BorrowingRecord $record): bool { return $user->role === 'Administrator' && $record->status === 'Pending'; }
}
