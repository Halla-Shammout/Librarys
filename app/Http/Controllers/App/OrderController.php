<?php

namespace App\Http\Controllers\App;

use App\Actions\Orders\CancelOrderAction;
use App\Actions\Orders\CreateOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\App\StoreOrderRequest;
use App\Http\Requests\ListingRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(ListingRequest $request)
    {
        $orders = $request->user()
            ->orders()
            ->with(['branch.translations', 'items.book.translations'])
            ->orderByDesc('id')
            ->paginate($request->perPage())
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function store(StoreOrderRequest $request, CreateOrderAction $createOrder): JsonResponse
    {
        $order = $createOrder->execute($request->user(), $request->validated());

        return response()->json([
            'message' => __('messages.order_created'),
            'data' => new OrderResource($order),
        ], 201);
    }

    public function show(Request $request, int $order)
    {
        $orderModel = Order::query()
            ->where('borrower_id', $request->user()->id)
            ->with(['branch.translations', 'items.book.translations', 'items.copies'])
            ->findOrFail($order);

        return new OrderResource($orderModel);
    }

    public function cancel(Request $request, CancelOrderAction $cancelOrder, int $order): JsonResponse
    {
        $orderModel = Order::query()
            ->where('borrower_id', $request->user()->id)
            ->findOrFail($order);

        $orderModel = $cancelOrder->execute($orderModel);

        return response()->json([
            'message' => __('messages.order_cancelled'),
            'data' => new OrderResource($orderModel),
        ]);
    }
}
