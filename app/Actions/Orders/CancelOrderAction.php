<?php

namespace App\Actions\Orders;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\BookCopy;
use App\Models\Order;
use App\Models\OrderItemCopy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelOrderAction
{
    public function execute(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! in_array($order->status, [OrderStatus::Pending, OrderStatus::Preparing, OrderStatus::ReadyForPickup], true)) {
                throw ValidationException::withMessages([
                    'order' => [__('messages.order_cannot_cancel')],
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
                    ->update(['status' => BookCopyStatus::Available]);
            }

            $order->orderBarcode()?->update(['is_active' => false]);
            $order->orderBarcode?->copyBarcodes()->update(['is_active' => false]);

            $order->update([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            return $order->fresh(['items.book.translations']);
        });
    }
}
