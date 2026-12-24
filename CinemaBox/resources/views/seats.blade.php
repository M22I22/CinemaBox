@extends('layouts.app')

@section('title', 'Seat Reservation')

@section('content')

    <style>
        .seat {
            width: 48px;
            height: 44px;
            border: 1px solid #6c757d;
            border-radius: 6px;
            font-weight: bold;
            color: #212529;
            flex-shrink: 0;
        }

        .seat-available { background-color: #ffe066; }
        .seat-cancelled { background-color: #74c0fc; }
        .seat-reserved { background-color: #adb5bd; }
        .seat-selected { background-color: #fd7e14; }
        .seat:disabled { cursor: not-allowed; }

        .legend-colour {
            display: inline-block;
            width: 18px;
            height: 18px;
            border: 1px solid #6c757d;
            border-radius: 4px;
            vertical-align: middle;
        }
    </style>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Seat Reservation</h2>
        <a href="{{ url('/') . '?date=' . $screening->screening_date }}"
           class="btn btn-outline-dark">Back to Dashboard</a>
    </div>

    <!-- Screening information -->
    <div class="card p-3 mb-4">
        <div class="d-flex align-items-center gap-3">

            @if ($screening->movie->poster_path)
                <img src="https://image.tmdb.org/t/p/w185{{ $screening->movie->poster_path }}"
                     width="85" class="rounded" alt="{{ $screening->movie->title }}">
            @endif

            <div>
                <h4>{{ $screening->movie->title }}</h4>
                <div>{{ $screening->cinema->name }}</div>
                <div>{{ $screening->screening_date }}</div>
                <div>
                    {{ substr($screening->start_time, 0, 5) }} -
                    {{ substr($screening->end_time, 11, 5) }}
                </div>
            </div>
        </div>
    </div>

    @if ($hasStarted)
        <div class="alert alert-secondary">
            This screening has already started. Seat selection is unavailable.
        </div>
    @endif

    <div class="row g-4">

        <!-- Seating layout -->
        <div class="col-lg-8">
            <div class="card p-4">
                <div class="bg-secondary text-white text-center rounded py-2 mb-4">
                    SCREEN
                </div>

                <div class="overflow-auto">
                    @foreach (['A', 'B', 'C'] as $row)
                        <div class="d-flex gap-2 mb-3 mx-auto" style="width: max-content;">

                            @for ($number = 1; $number <= 10; $number++)
                                @php
                                    $seat = $row . $number;
                                    $reserved = $reservedSeats->contains($seat);

                                    if ($reserved) {
                                        $seatClass = 'seat-reserved';
                                    } elseif ($cancelledSeats->contains($seat)) {
                                        $seatClass = 'seat-cancelled';
                                    } else {
                                        $seatClass = 'seat-available';
                                    }
                                @endphp

                                <button type="button"
                                        class="seat {{ $seatClass }}"
                                        data-seat="{{ $seat }}"
                                        aria-pressed="false"
                                        onclick="toggleSeat(this)"
                                        @if ($reserved || $hasStarted) disabled @endif>
                                    {{ $seat }}
                                </button>
                            @endfor

                        </div>
                    @endforeach
                </div>

                <!-- Seat colour legend -->
                <div class="d-flex justify-content-center flex-wrap gap-3 mt-4 small">
                    <span><span class="legend-colour seat-available"></span> Available</span>
                    <span><span class="legend-colour seat-selected"></span> Selected</span>
                    <span><span class="legend-colour seat-reserved"></span> Reserved</span>
                    <span><span class="legend-colour seat-cancelled"></span> Previously cancelled</span>
                </div>
            </div>
        </div>

        <!-- Reservation summary -->
        <div class="col-lg-4">
            <div class="card p-4">
                <h5>Reservation Summary</h5>
                <hr>
                <p>Selected seats: <strong id="selectedSeatList">None</strong></p>
                <p>Number of seats: <strong id="seatCount">0</strong></p>
                <p>Price per seat: <strong>€8.00</strong></p>
                <hr>
                <h4>Total: <span id="totalPrice">€0.00</span></h4>
                <p class="text-muted small mb-0">Ticket submission will be added in the next stage.</p>
            </div>
        </div>

    </div>

    <script>
        let selectedSeats = [];

        function toggleSeat(button) {
            if (button.disabled) {
                return;
            }

            let seat = button.dataset.seat;

            if (selectedSeats.includes(seat)) {
                selectedSeats = selectedSeats.filter(item => item !== seat);
                button.classList.remove('seat-selected');
                button.setAttribute('aria-pressed', 'false');
            } else {
                selectedSeats.push(seat);
                button.classList.add('seat-selected');
                button.setAttribute('aria-pressed', 'true');
            }

            updateSummary();
        }

        function updateSummary() {
            document.getElementById('selectedSeatList').textContent =
                selectedSeats.length > 0 ? selectedSeats.join(', ') : 'None';

            document.getElementById('seatCount').textContent = selectedSeats.length;

            document.getElementById('totalPrice').textContent =
                '€' + (selectedSeats.length * 8).toFixed(2);
        }
    </script>

@endsection
