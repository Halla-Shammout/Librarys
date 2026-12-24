<?php

namespace App\Services;

use App\Enums\BookCopyStatus;
use App\Enums\OrderStatus;
use App\Models\BookCopy;
use App\Models\Order;
use App\Models\OrderBarcode;
use App\Models\OrderCopyBarcode;
use App\Models\OrderItem;
use App\Models\OrderItemCopy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderBarcodeService
{
    public function generateForReadyPickup(Order $order): OrderBarcode
    {
        return DB::transaction(function () use ($order) {

            $order = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($order->status !== OrderStatus::Preparing) {
                throw ValidationException::withMessages([
                    'order' => __('messages.barcode_wrong_status'),
                ]);
            }

            if (OrderBarcode::where('order_id', $order->id)->exists()) {
                throw ValidationException::withMessages([
                    'order' => __('messages.barcode_exists'),
                ]);
            }

            $items = OrderItem::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'order' => __('messages.barcode_empty_order'),
                ]);
            }

            $copies = collect();

            foreach ($items as $item) {

                $itemCopies = OrderItemCopy::query()
                    ->where('order_item_id', $item->id)
                    ->lockForUpdate()
                    ->get();

                if ($itemCopies->count() !== $item->quantity) {
                    throw ValidationException::withMessages([
                        'order' => __('messages.barcode_copies_required'),
                    ]);
                }

                foreach ($itemCopies as $itemCopy) {

                    if (
                        $itemCopy->status !== 'reserved' ||
                        $itemCopy->library_id !== $order->library_id
                    ) {
                        throw ValidationException::withMessages([
                            'order' => __('messages.barcode_copy_invalid'),
                        ]);
                    }

                    $bookCopy = BookCopy::query()
                        ->whereKey($itemCopy->book_copy_id)
                        ->lockForUpdate()
                        ->first();

                    if (
                        ! $bookCopy ||
                        $bookCopy->status !== BookCopyStatus::Reserved ||
                        $bookCopy->branch_id !== $order->branch_id ||
                        $bookCopy->library_id !== $order->library_id
                    ) {
                        throw ValidationException::withMessages([
                            'order' => __('messages.barcode_copy_branch'),
                        ]);
                    }

                    $copies->push($itemCopy);
                }
            }

            $parentToken = bin2hex(random_bytes(32));

            $orderBarcode = OrderBarcode::create([
                'order_id' => $order->id,
                'token' => $parentToken,
                'token_hash' => hash('sha256', $parentToken),
                'is_active' => true,
            ]);

            foreach ($copies as $itemCopy) {

                $copyToken = bin2hex(random_bytes(32));

                OrderCopyBarcode::create([
                    'order_barcode_id' => $orderBarcode->id,
                    'order_item_copy_id' => $itemCopy->id,
                    'token' => $copyToken,
                    'token_hash' => hash('sha256', $copyToken),
                    'is_active' => true,
                ]);
            }

            $order->update([
                'status' => OrderStatus::ReadyForPickup,
                'ready_for_pickup_at' => now(),
            ]);

            return $orderBarcode->load('copyBarcodes');
        });
    }
}
