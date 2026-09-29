<?php

namespace App\Http\Controllers;

use App\Rules\SecurePin;
use App\Services\CustomerAuthService;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request, CustomerAuthService $auth): View
    {
        $user = $request->user();

        return view('account.index', [
            'user' => $user,
            'orders' => $user->orders()->withCount('items')->latest('id')->paginate(10),
            'canLinkGoogle' => ! $user->google_id && $auth->googleEnabled(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:150']], ['name.required' => 'Нэрээ оруулна уу.']);
        $request->user()->update($data);

        return to_route('account')->with('notice', 'Мэдээлэл хадгалагдлаа.');
    }

    /** Changes the password, or lets a Google-only customer add a phone and password. */
    public function password(Request $request, CustomerAuthService $auth, PhoneNormalizer $phones): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => [$user->password ? 'required' : 'nullable', 'string', 'max:20'],
            'phone' => [$user->phone ? 'nullable' : 'required', 'string', 'max:40'],
            'password' => ['required', 'confirmed', new SecurePin],
        ], [
            'current_password.required' => 'Одоогийн кодоо оруулна уу.', 'phone.required' => 'Утасны дугаараа оруулна уу.',
            'password.required' => 'Шинэ 6 оронтой код оруулна уу.', 'password.confirmed' => 'Давтан оруулсан код таарахгүй байна.',
        ]);
        $phone = filled($data['phone'] ?? null) && ! $user->phone ? $phones->normalize($data['phone']) : null;
        $hadPassword = (bool) $user->password;
        $auth->updateCredentials($user, $phone, $data['password'], $data['current_password'] ?? null);

        return to_route('account')->with('notice', $hadPassword ? 'Нэвтрэх код солигдлоо.' : 'Утас, кодоор нэвтрэх боломжтой боллоо.');
    }
}
