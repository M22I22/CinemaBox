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

    <table class="table table-bordered text-center align-middle">

        <thead class="table-dark">
            <tr>
                <th>Cinema</th>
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
                                class="table-primary">

                                <strong>{{ $screening->movie->title }}</strong>

                                <br>

                                {{ substr($screening->start_time, 0, 5) }}
                                -
                                {{ substr($screening->end_time, 11, 5) }}

                            </td>

                            @php
                                $i += $screening->slots_required - 1;
                            @endphp

                        @else

                            <td class="bg-light py-4">
                                <span class="text-muted">+ Assign Movie</span>
                            </td>

                        @endif

                    @endfor

                </tr>

            @endforeach

        </tbody>

    </table>

@endsection