<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartRequest;
use App\Services\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(): View
    {
        return view('cart.index', ['cart' => $this->cart->summary()]);
    }

    public function store(CartRequest $request): RedirectResponse
    {
        $this->cart->add((int) $request->validated('product_id'), (int) $request->validated('quantity'));

        return back()->with('success', 'Бүтээгдэхүүн сагсанд нэмэгдлээ.');
    }

    public function update(CartRequest $request, int $product): RedirectResponse
    {
        $this->cart->set($product, (int) $request->validated('quantity'));

        return to_route('cart.index')->with('success', 'Сагс шинэчлэгдлээ.');
    }

    public function destroy(int $product): RedirectResponse
    {
        $this->cart->remove($product);

        return to_route('cart.index')->with('success', 'Бүтээгдэхүүнийг сагснаас хаслаа.');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return to_route('cart.index')->with('success', 'Сагс цэвэрлэгдлээ.');
    }
}
