<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Models\BorrowingSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BorrowingSettingController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);
        $settings = BorrowingSetting::firstOrCreate(
            ['branch_id' => $branch->id],
            ['borrowing_fee_per_book' => 0, 'late_fee_per_day' => 0]
        );

        return response()->json(['data' => $settings]);
    }

    public function update(Request $request): JsonResponse
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $validated = $request->validate([
            'borrowing_fee_per_book' => ['required', 'numeric', 'min:0'],
            'late_fee_per_day' => ['required', 'numeric', 'min:0'],
        ]);

        $settings = BorrowingSetting::updateOrCreate(
            ['branch_id' => $branch->id],
            [...$validated, 'updated_by' => $request->user()->id]
        );

        return response()->json([
            'message' => __('messages.settings_updated'),
            'data' => $settings,
        ]);
    }
}
