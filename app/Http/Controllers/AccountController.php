<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.index', [
            'user' => $user,
            'orders' => $user->orders()->withCount('items')->latest('id')->paginate(10),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150']], ['name.required' => 'Нэрээ оруулна уу.']);
        $request->user()->update($data);

        return to_route('account')->with('notice', 'Мэдээлэл хадгалагдлаа.');
    }
}
