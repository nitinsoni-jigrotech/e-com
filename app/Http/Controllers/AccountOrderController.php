<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\SettingsService;
use App\Services\WhatsAppMessageBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AccountOrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()
            ->orders()
            ->withCount('items')
            ->latest()
            ->paginate(15);

        return view('storefront.account.orders.index', compact('orders'));
    }

    public function show(
        Request $request,
        Order $order,
        SettingsService $settings,
        WhatsAppMessageBuilder $whatsApp,
    ): View {
        Gate::authorize('view', $order);

        $order->load(['items', 'statusLogs']);

        $whatsappTarget = (string) $settings->get('whatsapp_order_number', env('WHATSAPP_FALLBACK_NUMBER', ''));
        $whatsAppOrderUrl = $whatsApp->buildWaMeUrl(
            $whatsappTarget,
            $whatsApp->buildCustomerOrderMessage($order)
        );

        return view('storefront.account.orders.show', compact('order', 'whatsAppOrderUrl'));
    }
}
