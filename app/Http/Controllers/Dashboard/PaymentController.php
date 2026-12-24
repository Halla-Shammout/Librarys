<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Models\OrderItemCopy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function confirmLateFee(Request $request, int $copy): JsonResponse
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $itemCopy = OrderItemCopy::query()
            ->whereKey($copy)
            ->where('late_fee_status', 'unpaid')
            ->whereHas('orderItem.order', fn ($query) => $query
                ->where('branch_id', $branch->id)
                ->where('library_id', $branch->library_id))
            ->firstOrFail();

        $itemCopy->update([
            'late_fee_status' => 'paid',
            'late_fee_paid_at' => now(),
            'late_fee_confirmed_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => __('messages.late_fee_paid'),
            'late_fee_status' => 'paid',
        ]);
    }
}
