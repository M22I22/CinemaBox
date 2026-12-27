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
                <hr>

                <!-- Customer details -->
                <h5>Customer Details</h5>

                <form id="reservationForm">
                    @csrf

                    <div class="mb-3">
                        <label for="firstName" class="form-label">First name</label>
                        <input type="text" id="firstName" class="form-control"
                               maxlength="50" required @if ($hasStarted) disabled @endif>
                    </div>

                    <div class="mb-3">
                        <label for="lastName" class="form-label">Surname</label>
                        <input type="text" id="lastName" class="form-control"
                               maxlength="50" required @if ($hasStarted) disabled @endif>
                    </div>

                    <div class="mb-3">
                        <label for="mobileNumber" class="form-label">Mobile number</label>
                        <div class="input-group">
                            <input type="tel" id="countryCode" class="form-control"
                                   style="max-width: 85px;" value="+356"
                                   aria-label="Country code" pattern="\+[0-9]{1,4}"
                                   maxlength="5" required @if ($hasStarted) disabled @endif>

                            <input type="password" id="mobileNumber" class="form-control"
                                   inputmode="numeric" pattern="[0-9]{1,20}"
                                   maxlength="20" required @if ($hasStarted) disabled @endif>

                            <button type="button" id="mobileToggle" class="btn btn-outline-secondary"
                                    onclick="toggleMobile()" @if ($hasStarted) disabled @endif>
                                Show
                            </button>
                        </div>
                    </div>

                    <div id="reservationError" class="alert alert-danger d-none" role="alert"></div>

                    <button type="submit" id="printButton" class="btn btn-dark w-100" disabled>
                        Print Tickets
                    </button>
                </form>
            </div>
        </div>

    </div>

    <!-- Successful reservation popup -->
    <div class="modal fade" id="confirmationModal" tabindex="-1"
         data-bs-backdrop="static" data-bs-keyboard="false"
         aria-labelledby="confirmationTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmationTitle">Reservation Successful</h5>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success" role="alert">
                        Tickets reserved successfully.
                    </div>
                    <p>Booking reference: <strong id="bookingReference"></strong></p>
                    <p>Movie: <strong>{{ $screening->movie->title }}</strong></p>
                    <p>Cinema: {{ $screening->cinema->name }}</p>
                    <p>Date: {{ $screening->screening_date }}</p>
                    <p>Time: {{ substr($screening->start_time, 0, 5) }}</p>
                    <p>Seats: <strong id="confirmedSeats"></strong></p>
                    <p>Total: <strong id="confirmedTotal"></strong></p>
                    <p class="text-muted small mb-0">Ticket printing is simulated.</p>
                </div>
                <div class="modal-footer">
                    <a href="{{ url('/') . '?date=' . $screening->screening_date }}"
                       class="btn btn-dark">Back to Dashboard</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedSeats = [];
        let submitting = false;
        let completed = false;
        const hasStarted = @json($hasStarted);
        const reservationForm = document.getElementById('reservationForm');

        reservationForm.addEventListener('input', updatePrintButton);
        reservationForm.addEventListener('submit', printTickets);

        function toggleSeat(button) {
            if (button.disabled || submitting || completed) {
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

            updatePrintButton();
        }

        function toggleMobile() {
            let mobile = document.getElementById('mobileNumber');
            let button = document.getElementById('mobileToggle');

            if (mobile.type === 'password') {
                mobile.type = 'text';
                button.textContent = 'Hide';
            } else {
                mobile.type = 'password';
                button.textContent = 'Show';
            }
        }

        function updatePrintButton() {
            let firstName = document.getElementById('firstName').value.trim();
            let lastName = document.getElementById('lastName').value.trim();

            document.getElementById('printButton').disabled =
                hasStarted || submitting || completed || selectedSeats.length === 0 ||
                firstName === '' || lastName === '' || !reservationForm.checkValidity();
        }

        function showReservationError(message) {
            let error = document.getElementById('reservationError');
            error.textContent = message;
            error.classList.remove('d-none');
        }

        async function printTickets(event) {
            event.preventDefault();
            updatePrintButton();

            let button = document.getElementById('printButton');

            if (button.disabled) {
                return;
            }

            submitting = true;
            updatePrintButton();
            button.textContent = 'Processing...';
            document.getElementById('reservationError').classList.add('d-none');

            try {
                let response = await fetch('/screenings/{{ $screening->id }}/tickets', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        first_name: document.getElementById('firstName').value.trim(),
                        last_name: document.getElementById('lastName').value.trim(),
                        country_code: document.getElementById('countryCode').value,
                        mobile_number: document.getElementById('mobileNumber').value,
                        seats: selectedSeats
                    })
                });

                let data = await response.json();

                if (!response.ok) {
                    showReservationError(data.message || 'Unable to reserve tickets.');
                    return;
                }

                completed = true;

                document.getElementById('bookingReference').textContent = data.booking_reference;
                document.getElementById('confirmedSeats').textContent = selectedSeats.join(', ');
                document.getElementById('confirmedTotal').textContent =
                    '€' + (selectedSeats.length * 8).toFixed(2);

                let modal = new bootstrap.Modal(document.getElementById('confirmationModal'));
                modal.show();

            } catch (error) {
                if (completed) {
                    showReservationError('Tickets were reserved. Return to the dashboard.');
                } else {
                    showReservationError('Unable to confirm the reservation. Check seat availability before retrying.');
                }
            } finally {
                submitting = false;
                button.textContent = completed ? 'Tickets Reserved' : 'Print Tickets';
                updatePrintButton();
            }
        }
    </script>

@endsection
