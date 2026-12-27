@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">

        <h2>Screening Timetable</h2>

        <form method="GET" action="/" class="d-flex gap-2">

            <input type="date" name="date"
                   value="{{ $date }}" class="form-control">

            <button type="submit" class="btn btn-dark">
                View
            </button>

        </form>

    </div>

    @php
        $slots = ['10:00', '13:00', '16:00', '19:00'];
    @endphp


    <!-- Screening Timetable -->

    <div class="table-responsive">
    <table class="table table-bordered text-center align-middle screening-table"
           style="table-layout: fixed;">

        <thead class="table-dark">
            <tr>
                <th style="width: 12%;">Cinema</th>
                <th>10:00 - 13:00</th>
                <th>13:00 - 16:00</th>
                <th>16:00 - 19:00</th>
                <th>19:00 - 22:00</th>
            </tr>
        </thead>

        <tbody>

            @foreach ($cinemas as $cinema)

                <tr>

                    <th>{{ $cinema->name }}</th>

                    @for ($i = 0; $i < count($slots); $i++)

                        @php
                            $screening = $screenings
                                ->where('cinema_id', $cinema->id)
                                ->where('start_time', $slots[$i] . ':00')
                                ->first();
                        @endphp

                        @if ($screening)

                            <td colspan="{{ $screening->slots_required }}"
                                class="table-primary p-3">

                                <div class="d-flex align-items-center gap-3 text-start">

                                    <!-- Movie Poster -->

                                    @if ($screening->movie->poster_path)

                                        <img src="https://image.tmdb.org/t/p/w185{{ $screening->movie->poster_path }}"
                                             width="75"
                                             class="rounded"
                                             alt="{{ $screening->movie->title }}">

                                    @endif


                                    <!-- Movie Information -->

                                    <div>

                                        <strong>
                                            {{ $screening->movie->title }}
                                        </strong>

                                        <div class="small mt-1">

                                            {{ substr($screening->start_time, 0, 5) }}
                                            -
                                            {{ substr($screening->end_time, 11, 5) }}

                                        </div>


                                        <!-- Available Seats -->

                                        @if ($screening->available_seats > 0)

                                            <span class="badge bg-success mt-2">
                                                {{ $screening->available_seats }}
                                                /
                                                {{ $cinema->capacity }}
                                                seats available
                                            </span>

                                        @else

                                            <span class="badge bg-danger mt-2">
                                                Sold Out
                                            </span>

                                        @endif

                                    </div>

                                </div>


                                <!-- Seat Reservation -->

                                @if (\Carbon\Carbon::parse($date . ' ' . $slots[$i], 'Europe/Malta') > now('Europe/Malta'))

                                    <div class="mt-3 text-start">
                                        <a href="{{ url('/screenings/' . $screening->id . '/tickets/create') }}"
                                           class="btn btn-dark btn-sm">
                                            {{ $screening->available_seats > 0 ? 'Reserve Seats' : 'View Seats' }}
                                        </a>
                                    </div>

                                @endif


                                <!-- Screening Management -->

                                @if ($screening->can_modify)

                                    <div class="d-flex gap-2 mt-3">

                                        <button type="button"
                                                class="btn btn-outline-dark btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#movieModal"
                                                onclick="replaceSlot(
                                                    {{ $screening->id }},
                                                    {{ $cinema->id }},
                                                    '{{ $slots[$i] }}'
                                                )">
                                            Replace
                                        </button>

                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm"
                                                data-bs-toggle="modal"
                                                data-bs-target="#removeModal"
                                                onclick="selectRemoval({{ $screening->id }})">
                                            Remove
                                        </button>

                                    </div>

                                @endif

                            </td>

                            @php
                                $i += $screening->slots_required - 1;
                            @endphp

                        @else

                            <td class="bg-light py-4">

                                @if (\Carbon\Carbon::parse($date . ' ' . $slots[$i], 'Europe/Malta') > now('Europe/Malta'))

                                    <button type="button"
                                            class="btn btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#movieModal"
                                            onclick="selectSlot({{ $cinema->id }}, '{{ $slots[$i] }}')">

                                        + Assign Movie

                                    </button>

                                @else

                                    <span class="text-muted">Slot Expired</span>

                                @endif

                            </td>

                        @endif

                    @endfor

                </tr>

            @endforeach

        </tbody>

    </table>
    </div>


    <!-- Movie Search Popup -->

    <div class="modal fade" id="movieModal" tabindex="-1">

        <div class="modal-dialog modal-lg modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="movieModalTitle">
                        Assign Movie
                    </h5>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal">
                    </button>

                </div>

                <div class="modal-body">

                    <p id="selectedSlot"></p>

                    <div class="d-flex gap-2 mb-3">

                        <input type="text" id="movieQuery"
                               class="form-control"
                               placeholder="Enter movie title">

                        <button type="button" class="btn btn-dark"
                                onclick="searchMovies()">
                            Search
                        </button>

                    </div>

                    <div id="movieError" class="alert alert-danger d-none"
                         role="alert"></div>

                    <div id="movieResults"></div>

                </div>

            </div>

        </div>

    </div>


    <!-- Remove Screening Confirmation -->

    <div class="modal fade" id="removeModal" tabindex="-1"
         aria-labelledby="removeModalTitle"
         data-bs-backdrop="static" data-bs-keyboard="false">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <div class="modal-header">

                    <h5 class="modal-title" id="removeModalTitle">Remove Screening</h5>

                    <button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Close"></button>

                </div>

                <div class="modal-body">

                    <p class="fw-semibold">Are you sure you want to remove this screening?</p>
                    <p class="text-muted mb-0">This action cannot be undone.</p>

                    <div id="removeError" class="alert alert-danger d-none mt-3"
                         role="alert"></div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-secondary"
                            data-bs-dismiss="modal">Cancel</button>

                    <button type="button" id="confirmRemoveButton"
                            class="btn btn-danger" onclick="removeScreening()">
                        Remove Screening
                    </button>

                </div>

            </div>

        </div>

    </div>


    <!-- JavaScript -->

    <script>

        let selectedCinema;
        let selectedTime;
        let selectedScreening = null;
        let assigningMovie = false;
        let selectedRemoval = null;


        // Display errors inside the movie search popup

        function showMovieError(message) {
            let alertBox = document.getElementById('movieError');
            alertBox.textContent = message;
            alertBox.classList.remove('d-none');
        }

        function hideMovieError() {
            let alertBox = document.getElementById('movieError');
            alertBox.classList.add('d-none');
            alertBox.textContent = '';
        }


        // Display the success message once after reloading

        document.addEventListener('DOMContentLoaded', function() {
            let message = sessionStorage.getItem('dashboardSuccess');

            if (message) {
                sessionStorage.removeItem('dashboardSuccess');
                showSuccess(message);
            }
        });


        // Select an empty screening slot

        function selectSlot(cinema, time) {

            hideMovieError();
            selectedCinema = cinema;
            selectedTime = time;
            selectedScreening = null;

            document.getElementById('movieModalTitle').textContent =
                'Assign Movie';

            document.getElementById('selectedSlot').textContent =
                'Cinema ' + cinema + ' - ' + time;

            document.getElementById('movieQuery').value = '';

            document.getElementById('movieResults').innerHTML = '';
        }


        // Select an existing screening to replace

        function replaceSlot(screening, cinema, time) {

            selectSlot(cinema, time);

            selectedScreening = screening;

            document.getElementById('movieModalTitle').textContent =
                'Replace Movie';
        }


        // Search for movies using TMDB

        function searchMovies() {

            hideMovieError();

            let query = document.getElementById('movieQuery').value;

            let results = document.getElementById('movieResults');

            if (query.trim() === '') {
                results.textContent = '';
                showMovieError('Please enter a movie title.');
                return;
            }

            results.textContent = 'Searching...';

            fetch('/movies/search?query=' + encodeURIComponent(query), {
                headers: {
                    'Accept': 'application/json'
                }
            })

            .then(response => {

                if (!response.ok) {
                    throw new Error('Search failed');
                }

                return response.json();
            })

            .then(data => {

                results.innerHTML = '';

                if (data.results.length === 0) {
                    results.textContent = 'No movies found.';
                }

                data.results.forEach(movie => {

                    let item = document.createElement('div');

                    item.className =
                        'border rounded p-2 mb-2 d-flex align-items-center gap-3';


                    // Movie poster

                    if (movie.poster_path) {

                        let poster = document.createElement('img');

                        poster.src =
                            'https://image.tmdb.org/t/p/w92' + movie.poster_path;

                        poster.width = 50;
                        poster.className = 'rounded';
                        poster.alt = movie.title;

                        item.appendChild(poster);
                    }


                    // Movie title and release date

                    let details = document.createElement('div');

                    let title = document.createElement('strong');
                    title.textContent = movie.title;

                    let date = document.createElement('div');
                    date.className = 'text-muted small';

                    date.textContent =
                        movie.release_date || 'Release date unavailable';

                    details.appendChild(title);
                    details.appendChild(date);

                    item.appendChild(details);


                    // Select movie button

                    let button = document.createElement('button');

                    button.type = 'button';
                    button.className = 'btn btn-dark btn-sm ms-auto';
                    button.textContent = 'Select';

                    button.onclick = function() {
                        assignMovie(movie.id);
                    };

                    item.appendChild(button);

                    results.appendChild(item);

                });

            })

            .catch(error => {

                results.textContent = '';
                showMovieError('Unable to retrieve movies.');

            });
        }


        // Assign or replace a movie

        async function assignMovie(tmdb_id) {

            if (assigningMovie) {
                return;
            }

            assigningMovie = true;

            hideMovieError();

            let url = '/screenings';
            let method = 'POST';

            if (selectedScreening !== null) {

                url = '/screenings/' + selectedScreening;
                method = 'PATCH';
            }

            try {

                let response = await fetch(url, {

                    method: method,

                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content
                    },

                    body: JSON.stringify({
                        tmdb_id: tmdb_id,
                        cinema_id: selectedCinema,
                        screening_date: @json($date),
                        start_time: selectedTime
                    })

                });

                let data = await response.json();

                if (!response.ok) {
                    showMovieError(data.message || 'Unable to save screening.');
                    return;
                }

                sessionStorage.setItem('dashboardSuccess',
                    method === 'PATCH'
                        ? 'Movie successfully replaced.'
                        : 'Movie successfully assigned.'
                );

                window.location.reload();

            } catch (error) {

                showMovieError('Unable to save screening.');

            } finally {

                assigningMovie = false;
            }
        }


        // Remember the screening selected for removal

        function selectRemoval(screening) {

            selectedRemoval = screening;
            document.getElementById('removeError').textContent = '';
            document.getElementById('removeError').classList.add('d-none');
        }


        // Remove the screening after confirmation

        async function removeScreening() {

            if (assigningMovie || selectedRemoval === null) {
                return;
            }

            assigningMovie = true;

            let errorBox = document.getElementById('removeError');
            let buttons = document.querySelectorAll('#removeModal button');
            let confirmButton = document.getElementById('confirmRemoveButton');

            errorBox.classList.add('d-none');
            errorBox.textContent = '';
            buttons.forEach(button => button.disabled = true);
            confirmButton.textContent = 'Removing...';

            try {

                let response = await fetch('/screenings/' + selectedRemoval, {

                    method: 'DELETE',

                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector(
                            'meta[name="csrf-token"]'
                        ).content
                    }

                });

                if (!response.ok) {
                    let data = await response.json();
                    errorBox.textContent = data.message || 'Unable to remove screening.';
                    errorBox.classList.remove('d-none');
                    return;
                }

                sessionStorage.setItem('dashboardSuccess',
                    'Screening successfully removed.'
                );

                window.location.reload();

            } catch (error) {

                errorBox.textContent = 'Unable to remove screening.';
                errorBox.classList.remove('d-none');

            } finally {

                assigningMovie = false;
                buttons.forEach(button => button.disabled = false);
                confirmButton.textContent = 'Remove Screening';
            }
        }

    </script>

@endsection
