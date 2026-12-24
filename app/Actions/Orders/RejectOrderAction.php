<?php

namespace App\Actions\Orders;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\BookCopy;
use App\Models\Order;
use App\Models\OrderItemCopy;
use App\Notifications\OrderDecisionNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectOrderAction
{
    public function execute(Order $order, string $reason): Order
    {
        $order = DB::transaction(function () use ($order, $reason) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Preparing, OrderStatus::ReadyForPickup], true)) {
                throw ValidationException::withMessages([
                    'order' => [__('messages.order_cannot_reject')],
                ]);
            }

            $itemCopies = OrderItemCopy::query()
                ->whereIn('order_item_id', $order->items()->pluck('id'))
                ->where('status', 'reserved')
                ->lockForUpdate()
                ->get();

            foreach ($itemCopies as $itemCopy) {
                BookCopy::query()
                    ->whereKey($itemCopy->book_copy_id)
                    ->where('status', BookCopyStatus::Reserved)
                    ->lockForUpdate()
                    ->update(['status' => BookCopyStatus::Available]);
            }

            $order->orderBarcode()?->update(['is_active' => false]);
            $order->orderBarcode?->copyBarcodes()->update(['is_active' => false]);

            $order->update([
                'status' => OrderStatus::Rejected,
                'rejected_at' => now(),
                'rejection_reason' => $reason,
            ]);

            return $order->fresh();
        });

        $order->borrower->notify(new OrderDecisionNotification(
            $order,
            __('messages.order_rejected_notice')
        ));

        return $order;
    }
}
