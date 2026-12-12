<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function home(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->to($this->homeFor(Auth::user()));
        }

        return view('home', [
            'tab' => $request->query('tab') === 'register' ? 'register' : 'login',
        ]);
    }

    public function showLogin(): RedirectResponse
    {
        return redirect()->route('home', ['tab' => 'login']);
    }

    public function showRegister(): RedirectResponse
    {
        return redirect()->route('home', ['tab' => 'register']);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return redirect()
                ->route('home', ['tab' => 'login'])
                ->withErrors(['email' => 'Invalid credentials.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended($this->homeFor(Auth::user()));
    }

    public function register(Request $request): RedirectResponse
    {
        $validator = validator($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:32', 'unique:users,phone'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('home', ['tab' => 'register'])
                ->withErrors($validator)
                ->withInput();
        }

        $data = $validator->validated();

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
            'role' => UserRole::Customer,
            'status' => 'active',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('restaurants.index');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function homeFor(?User $user): string
    {
        if ($user === null) {
            return route('home');
        }

        if ($user->isPlatformAdmin()) {
            return route('admin.restaurants.pending');
        }

        if ($user->isDeliveryPartner()) {
            return route('delivery.assignments');
        }

        if ($user->isRestaurantOperator()) {
            return route('restaurant.kitchen');
        }

        return route('restaurants.index');
    }
}