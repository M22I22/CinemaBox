@extends('layouts.app')

@section('title', 'Reservations')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Reservations</h2>
        <a href="/" class="btn btn-outline-dark">Back to Dashboard</a>
    </div>

    <div class="d-flex gap-2 mb-3">
        <input type="search" id="ticketSearch" class="form-control"
               placeholder="Search reservations..." oninput="searchTickets()">

        <button type="button" id="mobileButton" class="btn btn-outline-dark text-nowrap"
                onclick="toggleMobile()">
            Show Mobile Numbers
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-striped table-hover align-middle" id="ticketTable">
            <thead class="table-dark">
                <tr>
                    @foreach (['Ticket ID', 'Booking Reference', 'Movie', 'Cinema', 'Date', 'Time', 'Seat', 'First Name', 'Surname', 'Mobile Number', 'Price', 'Status'] as $column => $heading)
                        <th>
                            <button type="button" class="btn btn-link text-white text-decoration-none p-0 text-start fw-bold"
                                    onclick="sortTickets({{ $column }})">
                                {{ $heading }} <span class="sort-arrow">↕</span>
                            </button>
                        </th>
                    @endforeach
                    <th>Action</th>
                </tr>
            </thead>

            <tbody id="ticketRows">
                @foreach ($tickets as $ticket)
                    <tr>
                        <td>{{ $ticket->id }}</td>
                        <td class="small text-break">{{ $ticket->booking_reference }}</td>
                        <td>{{ $ticket->screening->movie->title }}</td>
                        <td>{{ $ticket->screening->cinema->name }}</td>
                        <td class="text-nowrap">{{ $ticket->screening->screening_date }}</td>
                        <td>{{ substr($ticket->screening->start_time, 0, 5) }}</td>
                        <td>{{ $ticket->seat_number }}</td>
                        <td>{{ $ticket->first_name }}</td>
                        <td>{{ $ticket->last_name }}</td>
                        <td class="mobile-number text-nowrap"
                            data-mobile="{{ $ticket->country_code }} {{ $ticket->mobile_number }}">••••••••</td>
                        <td data-sort="{{ $ticket->ticket_price }}">€{{ number_format($ticket->ticket_price, 2) }}</td>
                        <td>
                            @if ($ticket->status === 'Cancelled')
                                <span class="badge bg-danger">Cancelled</span>
                            @else
                                <span class="badge bg-success">{{ $ticket->status }}</span>
                            @endif
                        </td>
                        <td>
                            @if ($ticket->status === 'Reserved')
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#cancelModal"
                                        onclick="selectTicket({{ $ticket->id }})">
                                    Cancel
                                </button>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <p id="noResults" class="text-muted text-center" @if ($tickets->isNotEmpty()) hidden @endif>
        No reservations found.
    </p>

    <!-- Manager PIN popup -->
    <div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cancelTitle">Cancel Ticket</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <p id="cancelDetails"></p>
                    <p>Enter the manager PIN to confirm cancellation.</p>
                    <label for="managerPin" class="form-label">Manager PIN</label>
                    <input type="password" id="managerPin" class="form-control"
                           maxlength="4" inputmode="numeric" autocomplete="off">
                    <div id="cancelError" class="alert alert-danger mt-3 d-none" role="alert"></div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Back</button>
                    <button type="button" id="cancelButton" class="btn btn-danger" onclick="cancelTicket()">
                        Confirm Cancellation
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let mobileVisible = false;
        let sortColumn = -1;
        let ascending = true;
        let selectedTicket = null;
        let cancelling = false;

        // Show the cancellation success message after the page reloads.
        document.addEventListener('DOMContentLoaded', function() {
            let message = sessionStorage.getItem('reservationsSuccess');

            if (message) {
                sessionStorage.removeItem('reservationsSuccess');
                showSuccess(message);
            }
        });

        function showCancelError(message) {
            let error = document.getElementById('cancelError');
            error.textContent = message;
            error.classList.remove('d-none');
        }

        function hideCancelError() {
            let error = document.getElementById('cancelError');
            error.textContent = '';
            error.classList.add('d-none');
        }

        // Search all displayed ticket information.
        function searchTickets() {
            let query = document.getElementById('ticketSearch').value.toLowerCase().trim();
            let rows = document.querySelectorAll('#ticketRows tr');
            let matches = 0;

            rows.forEach(row => {
                let text = '';

                for (let i = 0; i < row.cells.length - 1; i++) {
                    text += row.cells[i].textContent + ' ';
                }

                let match = text.toLowerCase().includes(query);
                row.hidden = !match;

                if (match) {
                    matches++;
                }
            });

            document.getElementById('noResults').hidden = matches > 0;
        }

        // Sort by clicking a table heading.
        function sortTickets(column) {
            if (column === sortColumn) {
                ascending = !ascending;
            } else {
                sortColumn = column;
                ascending = true;
            }

            let body = document.getElementById('ticketRows');
            let rows = Array.from(body.rows);

            rows.sort((a, b) => {
                let first = a.cells[column].dataset.sort || a.cells[column].textContent.trim();
                let second = b.cells[column].dataset.sort || b.cells[column].textContent.trim();
                let result = first.localeCompare(second, undefined, { numeric: true, sensitivity: 'base' });

                return ascending ? result : -result;
            });

            rows.forEach(row => body.appendChild(row));

            let arrows = document.querySelectorAll('.sort-arrow');
            arrows.forEach(arrow => arrow.textContent = '↕');
            arrows[column].textContent = ascending ? '↑' : '↓';
        }

        // Hide or reveal all mobile numbers.
        function toggleMobile() {
            mobileVisible = !mobileVisible;

            document.querySelectorAll('.mobile-number').forEach(cell => {
                cell.textContent = mobileVisible ? cell.dataset.mobile : '••••••••';
            });

            document.getElementById('mobileButton').textContent =
                mobileVisible ? 'Hide Mobile Numbers' : 'Show Mobile Numbers';

            searchTickets();
        }

        // Remember the individual ticket selected for cancellation.
        function selectTicket(id) {
            selectedTicket = id;
            document.getElementById('cancelDetails').textContent = 'Cancel ticket #' + id + '?';
            document.getElementById('managerPin').value = '';
            hideCancelError();
        }

        // Send the ticket ID and PIN to the existing controller.
        async function cancelTicket() {
            if (cancelling || selectedTicket === null) {
                return;
            }

            let pin = document.getElementById('managerPin').value;
            let button = document.getElementById('cancelButton');

            if (!/^\d{4}$/.test(pin)) {
                showCancelError('Please enter a four-digit PIN.');
                return;
            }

            cancelling = true;
            button.disabled = true;
            hideCancelError();

            try {
                let response = await fetch('/tickets/' + selectedTicket + '/cancel', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ pin: pin })
                });

                if (!response.ok) {
                    let data = await response.json();
                    showCancelError(data.message || 'Unable to cancel ticket.');
                    return;
                }

                sessionStorage.setItem('reservationsSuccess', 'Ticket successfully cancelled.');
                window.location.reload();

            } catch (e) {
                showCancelError('Unable to cancel ticket.');
            } finally {
                cancelling = false;
                button.disabled = false;
            }
        }
    </script>

@endsection
