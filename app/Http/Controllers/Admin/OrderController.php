<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderPaymentRequest;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\WhatsAppMessageBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly WhatsAppMessageBuilder $whatsApp,
    ) {}

    public function index(Request $request): View
    {
        $orders = Order::query()
            ->withCount('items')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('payment_status', $request->string('payment_status')->toString()))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = '%' . $request->string('q')->trim() . '%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('order_number', 'like', $term)
                        ->orWhere('customer_phone', 'like', $term)
                        ->orWhere('customer_name', 'like', $term)
                        ->orWhere('shop_name', 'like', $term);
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'statusLogs.changedByUser', 'coupon', 'user']);

        $allowedNextStatuses = Order::ALLOWED_TRANSITIONS[$order->status] ?? [];
        $whatsAppMessage = $this->whatsApp->buildAdminStatusUpdateMessage($order);
        $whatsAppUpdateUrl = $this->whatsApp->buildWaMeUrl($order->customer_phone, $whatsAppMessage);

        return view('admin.orders.show', compact('order', 'allowedNextStatuses', 'whatsAppUpdateUrl'));
    }

    public function updateStatus(OrderStatusRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();

        $this->orderService->transitionStatus(
            $order,
            $data['status'],
            $request->user()?->id,
            $data['note'] ?? null,
        );

        return back()->with('status', "Order {$order->order_number} status updated to " . strtoupper($data['status']) . '.');
    }

    public function updatePayment(OrderPaymentRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();

        $order->update([
            'payment_status' => $data['payment_status'],
            'payment_note' => $data['payment_note'] ?? null,
        ]);

        return back()->with('status', "Payment status updated to " . strtoupper($data['payment_status']) . '.');
    }
}
