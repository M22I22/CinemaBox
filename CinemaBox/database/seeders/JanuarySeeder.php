<?php

namespace Database\Seeders;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Screening;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class JanuarySeeder extends Seeder
{
    public function run(): void
    {
        $movies = $this->getMovies();
        $slots = ['10:00', '13:00', '16:00', '19:00'];
        $cinemas = [];

        // Reuse the four cinemas if they already exist.
        for ($i = 1; $i <= 4; $i++) {
            $cinemas[] = Cinema::firstOrCreate(
                ['name' => 'Cinema ' . $i],
                ['capacity' => 30]
            );
        }

        // Generate screenings for every day in January 2027.
        for ($day = 1; $day <= 31; $day++) {
            $date = sprintf('2027-01-%02d', $day);

            foreach ($cinemas as $cinema) {

                // Do not change any existing cinema timetable.
                if (Screening::where('cinema_id', $cinema->id)
                    ->where('screening_date', $date)->exists()) {
                    continue;
                }

                for ($i = 0; $i < count($slots); $i++) {
                    $movie = $movies[($day + $cinema->id + $i) % count($movies)];
                    $slotsRequired = (int) ceil(($movie->runtime + 15) / 180);

                    // If the movie will not fit, use a shorter movie.
                    if ($i + $slotsRequired > count($slots)) {
                        $movie = $movies[0];
                        $slotsRequired = (int) ceil(($movie->runtime + 15) / 180);
                    }

                    if ($i + $slotsRequired > count($slots)) {
                        continue;
                    }

                    $start = Carbon::parse($date . ' ' . $slots[$i], 'Europe/Malta');
                    $end = $start->copy()->addMinutes($movie->runtime);

                    $screening = Screening::create([
                        'movie_id' => $movie->id,
                        'cinema_id' => $cinema->id,
                        'screening_date' => $date,
                        'start_time' => $start->format('H:i:s'),
                        'end_time' => $end->format('Y-m-d H:i:s'),
                        'slots_required' => $slotsRequired,
                        'status' => 'Scheduled'
                    ]);

                    $this->createTickets($screening, $day, $i);

                    // Skip the slots occupied by a longer movie.
                    $i += $slotsRequired - 1;
                }
            }
        }
    }

    private function getMovies(): array
    {
        // The first movie is short enough for a single slot.
        $tmdbIds = [102899, 1726, 324849, 502356, 19995, 272, 414906];
        $movies = [];

        foreach ($tmdbIds as $tmdbId) {
            $movie = Movie::where('tmdb_id', $tmdbId)->first();

            if (!$movie) {
                // Download real movie information only if it is missing.
                $data = Http::timeout(20)
                    ->get('https://api.themoviedb.org/3/movie/' . $tmdbId, [
                        'api_key' => config('services.tmdb.api_key')
                    ])
                    ->throw()
                    ->json();

                if (empty($data['runtime'])) {
                    throw new \RuntimeException('Movie runtime unavailable: ' . $tmdbId);
                }

                $movie = Movie::create([
                    'tmdb_id' => $tmdbId,
                    'title' => $data['title'],
                    'overview' => $data['overview'] ?? null,
                    'runtime' => $data['runtime'],
                    'poster_path' => $data['poster_path'] ?? null,
                    'release_date' => ($data['release_date'] ?? null) ?: null,
                    'genres' => json_encode($data['genres'] ?? [])
                ]);
            }

            if ($movie->runtime <= 0) {
                throw new \RuntimeException('Invalid movie runtime: ' . $tmdbId);
            }

            $movies[] = $movie;
        }

        return $movies;
    }

    private function createTickets(Screening $screening, int $day, int $slot): void
    {
        $seats = ['A1', 'A2', 'A3', 'B4', 'B5', 'C7', 'C8', 'C9'];
        $names = ['Alex', 'Jamie', 'Sam'];

        // Vary the number of tickets from zero to eight.
        $ticketCount = ($day + $screening->cinema_id + $slot) % 9;
        $bookingReference = null;
        $customer = 0;

        for ($i = 0; $i < $ticketCount; $i++) {
            // Every group of up to three seats shares a booking reference.
            if ($i % 3 === 0) {
                $bookingReference = Str::uuid()->toString();
                $customer = intdiv($i, 3);
            }

            // Add occasional cancellations for demonstration purposes.
            $cancelled = $day % 4 === 0 && $i === $ticketCount - 1;

            Ticket::create([
                'screening_id' => $screening->id,
                'booking_reference' => $bookingReference,
                'first_name' => $names[$customer],
                'last_name' => 'Demo',
                'country_code' => '+356',
                'mobile_number' => sprintf('000000%02d', $customer + 1),
                'seat_number' => $seats[$i],
                'ticket_price' => 8.00,
                'status' => $cancelled ? 'Cancelled' : 'Reserved',
                'cancelled_at' => $cancelled ? now() : null
            ]);
        }
    }
}
