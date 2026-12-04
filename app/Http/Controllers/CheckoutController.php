<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\SettingsService;
use App\Services\WhatsAppMessageBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cartService,
        private readonly OrderService $orderService,
        private readonly SettingsService $settings,
        private readonly WhatsAppMessageBuilder $whatsApp,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $cart = $this->cartService->current($request);
        $summary = $this->cartService->summarize($cart);

        if ($summary['items']->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Your wholesale cart is empty.');
        }

        $user = $request->user();
        $idempotencyKey = Str::uuid()->toString();

        return view('storefront.checkout.index', compact('summary', 'user', 'idempotencyKey'));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->cartService->current($request);
        if (! $cart) {
            return redirect()->route('cart.index')->with('error', 'Your wholesale cart is empty.');
        }

        $order = $this->orderService->placeOrder(
            $cart,
            $request->validated(),
            $request->user()?->id,
        );

        return redirect()->route('checkout.success', [
            'order' => $order->order_number,
            'token' => $order->access_token,
        ]);
    }

    public function success(Request $request, Order $order): View
    {
        $token = (string) $request->query('token', '');
        $ownsOrder = $request->user() && $request->user()->can('view', $order);

        if (! $ownsOrder && ! hash_equals($order->access_token, $token)) {
            abort(403);
        }

        $order->load(['items', 'statusLogs']);

        $whatsappTarget = (string) $this->settings->get('whatsapp_order_number', env('WHATSAPP_FALLBACK_NUMBER', ''));
        $message = $this->whatsApp->buildCustomerOrderMessage($order);
        $whatsAppOrderUrl = $this->whatsApp->buildWaMeUrl($whatsappTarget, $message);

        return view('storefront.checkout.success', compact('order', 'whatsAppOrderUrl'));
    }
}
