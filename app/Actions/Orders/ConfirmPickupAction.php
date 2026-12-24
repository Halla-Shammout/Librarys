<?php

namespace App\Actions\Orders;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\BookCopy;
use App\Models\Order;
use App\Models\OrderBarcode;
use App\Models\OrderItemCopy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ConfirmPickupAction
{
    public function execute(User $staff, string $token): Order
    {
        return DB::transaction(function () use ($staff, $token) {
            $barcode = OrderBarcode::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (! $barcode || ! $barcode->is_active) {
                throw ValidationException::withMessages([
                    'token' => [__('messages.pickup_token_invalid')],
                ]);
            }

            $order = Order::query()->whereKey($barcode->order_id)->lockForUpdate()->firstOrFail();
            $branch = $staff->staffBranch();

            if (! $branch || $order->branch_id !== $branch->id || $order->status !== OrderStatus::ReadyForPickup) {
                throw ValidationException::withMessages([
                    'token' => [__('messages.pickup_not_allowed')],
                ]);
            }

            $itemCopies = OrderItemCopy::query()
                ->whereIn('order_item_id', $order->items()->pluck('id'))
                ->lockForUpdate()
                ->get();

            foreach ($itemCopies as $itemCopy) {
                $days = $itemCopy->orderItem()->value('borrow_days');

                $itemCopy->update([
                    'status' => 'borrowed',
                    'borrowed_at' => now(),
                    'due_at' => now()->addDays($days),
                    'deposit_status' => 'held',
                ]);

                BookCopy::query()->whereKey($itemCopy->book_copy_id)->update([
                    'status' => BookCopyStatus::Borrowed,
                ]);
            }

            $barcode->update(['is_active' => false]);

            $order->update([
                'status' => OrderStatus::Received,
                'received_at' => now(),
                'payment_status' => 'paid',
                'payment_confirmed_at' => now(),
                'payment_confirmed_by' => $staff->id,
            ]);

            return $order->fresh(['items.book.translations', 'items.copies']);
        });
    }
}
