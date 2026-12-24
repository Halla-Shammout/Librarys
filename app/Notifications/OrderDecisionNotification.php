<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

class OrderDecisionNotification extends Notification
{
    public function __construct(
        private Order $order,
        private string $message
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'status' => $this->order->status->value,
            'message' => $this->message,
            'rejection_reason' => $this->order->rejection_reason,
        ];
    }
}
