<?php

namespace App\Actions\Orders;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\BookCopy;
use App\Models\Order;
use App\Models\OrderCopyBarcode;
use App\Models\OrderItemCopy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReturnCopyAction
{
    public function execute(User $staff, string $token, string $condition): OrderItemCopy
    {
        return DB::transaction(function () use ($staff, $token, $condition) {
            $barcode = OrderCopyBarcode::query()
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()
                ->first();

            if (! $barcode || ! $barcode->is_active) {
                throw ValidationException::withMessages([
                    'token' => [__('messages.return_token_invalid')],
                ]);
            }

            $itemCopy = OrderItemCopy::query()
                ->whereKey($barcode->order_item_copy_id)
                ->lockForUpdate()
                ->firstOrFail();

            $order = Order::query()
                ->whereKey($itemCopy->orderItem()->value('order_id'))
                ->lockForUpdate()
                ->firstOrFail();

            $branch = $staff->staffBranch();

            if (
                ! $branch
                || $order->branch_id !== $branch->id
                || $itemCopy->status !== 'borrowed'
                || ! in_array($order->status, [OrderStatus::Received, OrderStatus::PartiallyReturned], true)
            ) {
                throw ValidationException::withMessages([
                    'token' => [__('messages.return_not_allowed')],
                ]);
            }

            $lateFee = $this->lateFee($order, $itemCopy);
            $copyStatus = match ($condition) {
                'damaged' => BookCopyStatus::Damaged,
                'lost' => BookCopyStatus::Lost,
                default => BookCopyStatus::Available,
            };

            $itemCopy->update([
                'status' => $condition === 'lost' ? 'lost' : 'returned',
                'returned_at' => $condition === 'lost' ? null : now(),
                'lost_at' => $condition === 'lost' ? now() : null,
                'return_condition' => $condition === 'lost' ? null : $condition,
                'deposit_status' => $condition === 'good' ? 'refunded' : 'retained',
                'deposit_refunded_at' => $condition === 'good' ? now() : null,
                'deposit_refunded_by' => $condition === 'good' ? $staff->id : null,
                'late_fee_amount' => $lateFee,
                'late_fee_status' => $lateFee > 0 ? 'unpaid' : 'not_applicable',
            ]);

            BookCopy::query()->whereKey($itemCopy->book_copy_id)->update([
                'status' => $copyStatus,
            ]);

            $barcode->update(['is_active' => false]);

            $remaining = OrderItemCopy::query()
                ->whereIn('order_item_id', $order->items()->pluck('id'))
                ->where('status', 'borrowed')
                ->exists();

            $order->update([
                'status' => $remaining ? OrderStatus::PartiallyReturned : OrderStatus::Completed,
                'completed_at' => $remaining ? null : now(),
            ]);

            return $itemCopy->fresh(['orderItem.book.translations', 'bookCopy']);
        });
    }

    private function lateFee(Order $order, OrderItemCopy $itemCopy): float
    {
        if (! $itemCopy->due_at) {
            return 0;
        }

        $overdueDays = $itemCopy->due_at->copy()->startOfDay()->diffInDays(now()->startOfDay(), false);
        $billableDays = max(0, $overdueDays - 1);

        return round($billableDays * (float) $order->late_fee_per_day_snapshot, 2);
    }
}
