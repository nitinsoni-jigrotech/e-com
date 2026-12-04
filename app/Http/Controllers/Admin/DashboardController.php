<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $pendingOrdersCount = Order::query()->where('status', Order::STATUS_PENDING)->count();
        $unpaidOrdersTotal = (float) Order::query()
            ->where('payment_status', Order::PAYMENT_UNPAID)
            ->where('status', '!=', Order::STATUS_CANCELLED)
            ->sum('total_amount');
        $totalOrdersCount = Order::query()->count();
        $activeProductsCount = Product::query()->where('is_active', true)->count();

        $lowStockProducts = Product::query()
            ->where('has_variants', false)
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->limit(8)
            ->get();

        $lowStockVariants = ProductVariant::query()
            ->with('product')
            ->where('stock', '<=', 10)
            ->orderBy('stock')
            ->limit(8)
            ->get();

        $recentOrders = Order::query()
            ->latest()
            ->limit(8)
            ->get();

        return view('admin.dashboard', compact(
            'pendingOrdersCount',
            'unpaidOrdersTotal',
            'totalOrdersCount',
            'activeProductsCount',
            'lowStockProducts',
            'lowStockVariants',
            'recentOrders',
        ));
    }
}
