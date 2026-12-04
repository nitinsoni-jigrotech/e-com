<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartAddRequest;
use App\Http\Requests\CartCouponRequest;
use App\Http\Requests\CartUpdateRequest;
use App\Models\CartItem;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cartService) {}

    public function index(Request $request): View
    {
        $cart = $this->cartService->current($request);
        $summary = $this->cartService->summarize($cart);

        return view('storefront.cart.index', [
            'cart' => $cart,
            'summary' => $summary,
        ]);
    }

    public function addItem(CartAddRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->cartService->addItem(
            $request,
            (int) $data['product_id'],
            isset($data['product_variant_id']) ? (int) $data['product_variant_id'] : null,
            (int) $data['qty'],
        );

        return redirect()->route('cart.index')->with('status', 'Part added to your wholesale cart.');
    }

    public function updateItem(CartUpdateRequest $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->cartService->current($request);
        if (! $cart) {
            return redirect()->route('cart.index');
        }

        $this->cartService->updateItemQty($cart, $cartItem, (int) $request->validated('qty'));

        return redirect()->route('cart.index')->with('status', 'Cart quantity updated.');
    }

    public function removeItem(Request $request, CartItem $cartItem): RedirectResponse
    {
        $cart = $this->cartService->current($request);
        if ($cart) {
            $this->cartService->removeItem($cart, $cartItem);
        }

        return redirect()->route('cart.index')->with('status', 'Item removed from cart.');
    }

    public function applyCoupon(CartCouponRequest $request): RedirectResponse
    {
        $cart = $this->cartService->current($request, createIfMissing: true);
        $this->cartService->applyCoupon($cart, $request->validated('code'));

        return redirect()->route('cart.index')->with('status', 'Coupon applied successfully.');
    }

    public function removeCoupon(Request $request): RedirectResponse
    {
        $cart = $this->cartService->current($request);
        if ($cart) {
            $this->cartService->removeCoupon($cart);
        }

        return redirect()->route('cart.index')->with('status', 'Coupon removed.');
    }
}
