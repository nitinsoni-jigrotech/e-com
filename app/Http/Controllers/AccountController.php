<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $recentOrders = $user->orders()
            ->withCount('items')
            ->latest()
            ->limit(5)
            ->get();

        return view('storefront.account.index', compact('user', 'recentOrders'));
    }
}
