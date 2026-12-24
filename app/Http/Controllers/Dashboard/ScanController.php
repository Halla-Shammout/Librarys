<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Orders\ConfirmPickupAction;
use App\Actions\Orders\ReturnCopyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Dashboard\ScanTokenRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ScanController extends Controller
{
    public function pickup(ScanTokenRequest $request, ConfirmPickupAction $confirmPickup): JsonResponse
    {
        $order = $confirmPickup->execute($request->user(), $request->validated('token'));

        return response()->json([
            'message' => __('messages.pickup_confirmed'),
            'data' => new OrderResource($order),
        ]);
    }

    public function returnCopy(ScanTokenRequest $request, ReturnCopyAction $returnCopy): JsonResponse
    {
        $condition = $request->validated('condition') ?? 'good';

        if (! in_array($condition, ['good', 'damaged', 'lost'], true)) {
            throw ValidationException::withMessages([
                'condition' => [__('messages.return_condition_invalid')],
            ]);
        }

        $itemCopy = $returnCopy->execute($request->user(), $request->validated('token'), $condition);

        return response()->json([
            'message' => __('messages.return_recorded'),
            'data' => [
                'order_item_copy_id' => $itemCopy->id,
                'status' => $itemCopy->status,
                'deposit_status' => $itemCopy->deposit_status,
                'late_fee_amount' => $itemCopy->late_fee_amount,
                'late_fee_status' => $itemCopy->late_fee_status,
            ],
        ]);
    }
}
