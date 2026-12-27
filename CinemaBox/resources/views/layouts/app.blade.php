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
        <!-- Application Alerts -->

    <div id="alertArea">

        <div id="successAlert"
            class="alert alert-success alert-dismissible d-none"
            role="alert">

            <span id="successMessage"></span>

            <button type="button" class="btn-close"
                    aria-label="Close"></button>

        </div>

        <div id="errorAlert"
            class="alert alert-danger alert-dismissible d-none"
            role="alert">

            <span id="errorMessage"></span>

            <button type="button" class="btn-close"
                    aria-label="Close"></button>

        </div>

    </div>
        @yield('content')
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Application Alert Functions -->

    <script>

        function hideAlerts() {
            document.getElementById('successAlert').classList.add('d-none');
            document.getElementById('errorAlert').classList.add('d-none');
        }

        function showSuccess(message) {
            hideAlerts();

            document.getElementById('successMessage').textContent = message;
            document.getElementById('successAlert').classList.remove('d-none');
        }

        function showError(message) {
            hideAlerts();

            document.getElementById('errorMessage').textContent = message;
            document.getElementById('errorAlert').classList.remove('d-none');
        }

        document.querySelectorAll('#alertArea .btn-close')
            .forEach(button => {
                button.addEventListener('click', hideAlerts);
            });

    </script>
    
    @yield('scripts')
</body>
</html>
