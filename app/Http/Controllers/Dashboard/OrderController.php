<?php

namespace App\Http\Controllers\Dashboard;

use App\Actions\Orders\ApproveOrderAction;
use App\Actions\Orders\PrepareOrderAction;
use App\Actions\Orders\RejectOrderAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureActiveManagedBranch;
use App\Http\Requests\Dashboard\PrepareOrderRequest;
use App\Http\Requests\Dashboard\RejectOrderRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\OrderBarcodeResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderController extends Controller
{
    public function index(ListingRequest $request)
    {
        Gate::authorize('viewAny', Order::class);

        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        $orders = Order::query()
            ->where('branch_id', $branch->id)
            ->where('library_id', $branch->library_id)
            ->with(['borrower', 'items.book.translations'])
            ->when(
                in_array($request->query('status'), array_column(OrderStatus::cases(), 'value'), true),
                fn ($query) => $query->where('status', $request->query('status'))
            )
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Request $request, int $order)
    {
        $orderModel = $this->branchOrder($request, $order);
        Gate::authorize('view', $orderModel);

        return new OrderResource($orderModel->load(['borrower', 'items.book.translations']));
    }

    public function prepare(PrepareOrderRequest $request, PrepareOrderAction $prepareOrder, int $order): JsonResponse
    {
        $orderModel = $this->branchOrder($request, $order);
        Gate::authorize('approve', $orderModel);

        $orderModel = $prepareOrder->execute($orderModel, $request->validated('items'));

        return response()->json([
            'message' => __('messages.order_prepared'),
            'data' => new OrderResource($orderModel->load(['borrower', 'items.book.translations'])),
        ]);
    }

    public function approve(Request $request, ApproveOrderAction $approveOrder, int $order): JsonResponse
    {
        $orderModel = $this->branchOrder($request, $order);
        Gate::authorize('approve', $orderModel);

        $orderModel = $approveOrder->execute($orderModel);
        $barcode = $orderModel->orderBarcode()->with([
            'order',
            'copyBarcodes.orderItemCopy.orderItem.book.translations',
        ])->first();

        return (new OrderBarcodeResource($barcode))
            ->additional(['message' => __('messages.order_approved')])
            ->response()
            ->setStatusCode(200);
    }

    public function reject(RejectOrderRequest $request, RejectOrderAction $rejectOrder, int $order): JsonResponse
    {
        $orderModel = $this->branchOrder($request, $order);
        Gate::authorize('reject', $orderModel);

        $orderModel = $rejectOrder->execute($orderModel, $request->validated('reason'));

        return response()->json([
            'message' => __('messages.order_rejected'),
            'data' => new OrderResource($orderModel->load(['borrower', 'items.book.translations'])),
        ]);
    }

    private function branchOrder(Request $request, int $order): Order
    {
        $branch = $request->attributes->get(EnsureActiveManagedBranch::ATTRIBUTE);

        return Order::query()
            ->where('branch_id', $branch->id)
            ->where('library_id', $branch->library_id)
            ->findOrFail($order);
    }
}
