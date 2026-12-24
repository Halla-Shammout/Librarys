<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderBarcodeResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class OrderBarcodeController extends Controller
{
    public function show(Order $order): JsonResponse
    {
        Gate::authorize('viewBarcodes', $order);

        $barcode = $order->orderBarcode()->with([
            'order',
            'copyBarcodes.orderItemCopy.orderItem.book.translations',
        ])->first();

        if (! $barcode) {
            return response()->json([
                'message' => __('messages.barcodes_missing'),
            ], 404);
        }

        return (new OrderBarcodeResource($barcode))->response();
    }
}
