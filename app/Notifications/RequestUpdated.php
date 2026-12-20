<?php

namespace App\Notifications;

use App\Models\BorrowingRecord;
use Illuminate\Notifications\Notification;

/** Notifikasi dalam sistem apabila admin mengubah status permohonan pelajar. */
class RequestUpdated extends Notification
{
    public function __construct(private BorrowingRecord $record) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $item = $this->record->equipment_name;

        return [
            'record_id' => $this->record->record_id,
            'status' => $this->record->status,
            'message' => match ($this->record->status) {
                'Approved' => "Your request for {$item} was approved.",
                'Rejected' => "Your request for {$item} was rejected.",
                'Cancelled' => "Your booking for {$item} was cancelled by an administrator.",
                'Returned' => "Your return of {$item} was recorded.",
            },
        ];
    }
}
