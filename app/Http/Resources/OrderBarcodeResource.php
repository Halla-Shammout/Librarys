<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderBarcodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $isManager = (bool) $request->user()?->isBranchStaff();
        $isBorrower = $request->user()?->id === $this->order->borrower_id;

        return [
            'order_id' => $this->order_id,
            'status' => $this->when($isManager, fn () => $this->order->status),
            'order_status' => $this->when($isBorrower, fn () => $this->order->status),

            'barcode' => $this->when($isManager, fn () => [
                'id' => $this->id,
                'token' => $this->token,
                'is_active' => $this->is_active,
            ]),
            'pickup_barcode' => $this->when($isBorrower, fn () => [
                'token' => $this->token,
                'is_active' => $this->is_active,
            ]),

            'copy_barcodes' => $this->when($isManager, fn () => $this->copyBarcodes->map(fn ($copyBarcode) => [
                'id' => $copyBarcode->id,
                'order_item_copy_id' => $copyBarcode->order_item_copy_id,
                'token' => $copyBarcode->token,
                'is_active' => $copyBarcode->is_active,
            ])->values()),
            'return_barcodes' => $this->when($isBorrower, fn () => $this->copyBarcodes->map(fn ($copyBarcode) => [
                'token' => $copyBarcode->token,
                'is_active' => $copyBarcode->is_active,
                'order_item_copy_id' => $copyBarcode->order_item_copy_id,
                'book_title' => $copyBarcode->orderItemCopy?->orderItem?->book?->translation()?->title,
            ])->values()),
        ];
    }
}
