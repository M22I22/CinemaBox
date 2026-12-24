<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CinemaBox - @yield('title')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/cinemabox.css') }}" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark cinemabox-nav">
        <div class="container-fluid px-4 py-2">
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">CinemaBox</a>
            <div class="navbar-nav flex-row gap-2">
                <a class="nav-link {{ request()->is('/') || request()->is('screenings/*/tickets/create') ? 'active' : '' }}"
                   href="{{ url('/') }}">Dashboard</a>
                <a class="nav-link {{ request()->is('reservations') ? 'active' : '' }}"
                   href="{{ url('/reservations') }}">Reservations</a>
            </div>
        </div>
    </nav>
    <main class="container-fluid px-4 py-4">
        @yield('content')
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @yield('scripts')
</body>
</html>
