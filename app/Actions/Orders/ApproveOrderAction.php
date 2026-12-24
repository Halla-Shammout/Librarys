<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\OrderDecisionNotification;
use App\Services\OrderBarcodeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveOrderAction
{
    public function __construct(
        private OrderBarcodeService $barcodeService
    ) {}

    public function execute(Order $order): Order
    {
        $order = DB::transaction(function () use ($order) {
            $order = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($order->status !== OrderStatus::Preparing) {
                throw ValidationException::withMessages([
                    'order' => [__('messages.order_must_prepare')],
                ]);
            }

            $this->barcodeService->generateForReadyPickup($order);

            return $order->fresh();
        });

        $order->borrower->notify(new OrderDecisionNotification(
            $order,
            __('messages.order_approved_notice')
        ));

        return $order;
    }
}
