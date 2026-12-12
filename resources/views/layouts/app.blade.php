<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FoodFlow')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/foodflow.css') }}">
</head>
<body class="@yield('body_class') {{ request()->routeIs('home') && auth()->guest() ? 'auth-gate' : '' }}">
    @unless(request()->routeIs('home') && auth()->guest())
        <header class="topbar">
            <div class="shell topbar-inner">
                <a class="brand" href="{{ auth()->user()?->isPlatformAdmin() ? route('admin.restaurants.pending') : (auth()->check() ? route('restaurants.index') : route('home')) }}">Food<span>Flow</span></a>
                <nav class="nav">
                    @auth
                        @if(auth()->user()->canShop())
                            <a href="{{ route('restaurants.index') }}" class="{{ request()->routeIs('restaurants.*') ? 'is-active' : '' }}">Restaurants</a>
                            <a href="{{ route('cart.show') }}">Cart</a>
                            <a href="{{ route('orders.index') }}">Orders</a>
                            <a href="{{ route('addresses.index') }}">Addresses</a>
                        @endif
                        @if(auth()->user()->isRestaurantOperator())
                            <a href="{{ route('restaurant.kitchen') }}">Kitchen</a>
                            <a href="{{ route('restaurant.menu') }}">Menu</a>
                        @endif
                        @if(auth()->user()->isDeliveryPartner())
                            <a href="{{ route('delivery.assignments') }}">Deliveries</a>
                        @endif
                        @if(auth()->user()->isPlatformAdmin())
                            <a href="{{ route('admin.restaurants.pending') }}">Admin</a>
                            <a href="{{ route('admin.orders') }}">All orders</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" style="display:inline">
                            @csrf
                            <button class="btn btn-ghost btn-sm" type="submit">Log out</button>
                        </form>
                    @else
                        <a href="{{ route('home', ['tab' => 'login']) }}">Log in</a>
                        <a class="btn btn-primary btn-sm" href="{{ route('home', ['tab' => 'register']) }}">Sign up</a>
                    @endauth
                </nav>
            </div>
        </header>
    @endunless

    @if(session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="flash flash-error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="flash flash-error">{{ $errors->first() }}</div>
    @endif

    @yield('content')

    <script src="{{ asset('js/foodflow.js') }}"></script>
</body>
</html>