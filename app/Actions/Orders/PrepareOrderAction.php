<?php

namespace App\Actions\Orders;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\BookCopy;
use App\Models\Order;
use App\Models\OrderItemCopy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrepareOrderAction
{
    public function execute(Order $order, array $items): Order
    {
        return DB::transaction(function () use ($order, $items) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== OrderStatus::Pending) {
                throw ValidationException::withMessages([
                    'order' => [__('messages.order_cannot_prepare')],
                ]);
            }

            $orderItems = $order->items()->lockForUpdate()->get()->keyBy('id');

            if (count($items) !== $orderItems->count()) {
                throw ValidationException::withMessages([
                    'items' => [__('messages.prepare_all_items')],
                ]);
            }

            foreach ($items as $item) {
                $orderItem = $orderItems->get($item['order_item_id']);
                $copyIds = $item['copy_ids'] ?? [];

                if (! $orderItem || count($copyIds) !== $orderItem->quantity || count(array_unique($copyIds)) !== count($copyIds)) {
                    throw ValidationException::withMessages([
                        'items' => [__('messages.prepare_quantity_mismatch')],
                    ]);
                }

                foreach ($copyIds as $copyId) {
                    $copy = BookCopy::query()->whereKey($copyId)->lockForUpdate()->first();

                    if (
                        ! $copy
                        || $copy->status !== BookCopyStatus::Available
                        || $copy->book_id !== $orderItem->book_id
                        || $copy->branch_id !== $order->branch_id
                        || $copy->library_id !== $order->library_id
                    ) {
                        throw ValidationException::withMessages([
                            'items' => [__('messages.copy_unavailable')],
                        ]);
                    }

                    $copy->update(['status' => BookCopyStatus::Reserved]);

                    OrderItemCopy::create([
                        'library_id' => $order->library_id,
                        'order_item_id' => $orderItem->id,
                        'book_copy_id' => $copy->id,
                        'status' => 'reserved',
                        'reserved_at' => now(),
                        'deposit_amount_snapshot' => $orderItem->deposit_amount_per_copy_snapshot,
                    ]);
                }
            }

            $order->update([
                'status' => OrderStatus::Preparing,
                'prepared_at' => now(),
            ]);

            return $order->fresh(['items.book.translations', 'items.copies.bookCopy']);
        });
    }
}
