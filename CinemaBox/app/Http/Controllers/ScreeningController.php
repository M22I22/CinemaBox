<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cinema;
use App\Models\Screening;
use App\Models\Movie;

use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class ScreeningController extends Controller
{
   public function index(Request $request)
    {
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d'
        ]);

        $date = $request->input('date') ?? now('Europe/Malta')->toDateString();

        $cinemas = Cinema::all();

        $screenings = Screening::with('movie', 'cinema')
            ->where('screening_date', $date)
            ->orderBy('start_time')
            ->get();

        foreach ($screenings as $screening) {

            $reservedSeats = $screening->tickets()
                ->where('status', 'Reserved')
                ->count();

            $screening->available_seats =
                $screening->cinema->capacity - $reservedSeats;

            $start = \Carbon\Carbon::parse(
                $screening->screening_date . ' ' . $screening->start_time,
                'Europe/Malta'
            );

            $screening->can_modify =
                $start > now('Europe/Malta') &&
                !$screening->tickets()->exists();
        }

        return view('dashboard', [
            'date' => $date,
            'cinemas' => $cinemas,
            'screenings' => $screenings
        ]);
    }
    private function getMovie($tmdb_id)
    {
        $movie = Movie::where('tmdb_id', $tmdb_id)->first();

        if ($movie) {
            return $movie;
        }

        $response = Http::get(
            'https://api.themoviedb.org/3/movie/' . $tmdb_id,
            ['api_key' => config('services.tmdb.api_key')]
        );

        if ($response->failed()) {
            return null;
        }

        $data = $response->json();

        return new Movie([
            'tmdb_id' => $tmdb_id,
            'title' => $data['title'],
            'overview' => $data['overview'] ?? null,
            'runtime' => $data['runtime'] ?? 0,
            'poster_path' => $data['poster_path'] ?? null,
            'release_date' => empty($data['release_date'])
                ? null : $data['release_date'],
            'genres' => json_encode($data['genres'] ?? [])
        ]);
    }

    private function calculateSlots($runtime)
    {
        return (int) ceil(($runtime + 15) / 180);
    }

   private function hasOverlap($cinema_id, $date, $startHour, $endHour, $ignoreId = null)
    {
        $screenings = Screening::where('cinema_id', $cinema_id)
            ->where('screening_date', $date)
            ->get();

        foreach ($screenings as $screening) {

            if ($screening->id == $ignoreId) {
                continue;
            }

            $existingStart = Carbon::parse($screening->start_time)->hour;

            $existingEnd = $existingStart
                + ($screening->slots_required * 3);

            if ($startHour < $existingEnd && $endHour > $existingStart) {
                return true;
            }
        }

        return false;
    }

    public function store(Request $request)
    {
        $request->validate([
            'tmdb_id' => 'required|integer|min:1',
            'cinema_id' => 'required|exists:cinemas,id',
            'screening_date' => 'required|date_format:Y-m-d',
            'start_time' => 'required|in:10:00,13:00,16:00,19:00'
        ]);

        $start = Carbon::parse(
            $request->screening_date . ' ' . $request->start_time,
            'Europe/Malta'
        );

        if ($start <= now('Europe/Malta')) {
            return response()->json(['message' => 'Invalid screening date.'], 422);
        }

        $movie = $this->getMovie($request->tmdb_id);

        if (!$movie || $movie->runtime <= 0) {
            return response()->json(['message' => 'Invalid movie.'], 422);
        }

        $slots = $this->calculateSlots($movie->runtime);

        $startHour = $start->hour;
        $endHour = $startHour + ($slots * 3);

        if ($endHour > 22) {
            return response()->json(['message' => 'Exceeds operating hours.'], 422);
        }

        if ($this->hasOverlap(
            $request->cinema_id,
            $request->screening_date,
            $startHour,
            $endHour
        )) {
            return response()->json(['message' => 'Slots are occupied.'], 422);
        }

        if (!$movie->exists) {
            $movie->save();
        }

        $screening = Screening::create([
            'movie_id' => $movie->id,
            'cinema_id' => $request->cinema_id,
            'screening_date' => $request->screening_date,
            'start_time' => $request->start_time,
            'end_time' => $start->addMinutes($movie->runtime)->toDateTimeString(),
            'slots_required' => $slots
        ]);

        return response()->json($screening, 201);
    }

    private function canModify($screening)
    {
        $start = Carbon::parse(
            $screening->screening_date . ' ' . $screening->start_time,
            'Europe/Malta'
        );

        if ($start <= now('Europe/Malta')) {
            return false;
        }

        if ($screening->tickets()->exists()) {
            return false;
        }

        return true;
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tmdb_id' => 'required|integer|min:1'
        ]);

        $screening = Screening::findOrFail($id);

        if (!$this->canModify($screening)) {
            return response()->json(['message' => 'Screening cannot be modified.'], 422);
        }

        $movie = $this->getMovie($request->tmdb_id);

        if (!$movie || $movie->runtime <= 0) {
            return response()->json(['message' => 'Invalid movie.'], 422);
        }

        $start = Carbon::parse(
            $screening->screening_date . ' ' . $screening->start_time,
            'Europe/Malta'
        );

        $slots = $this->calculateSlots($movie->runtime);

        $startHour = $start->hour;
        $endHour = $startHour + ($slots * 3);

        if ($endHour > 22) {
            return response()->json(['message' => 'Exceeds operating hours.'], 422);
        }

        if ($this->hasOverlap(
            $screening->cinema_id,
            $screening->screening_date,
            $startHour,
            $endHour,
            $screening->id
        )) {
            return response()->json(['message' => 'Slots are occupied.'], 422);
        }

        if (!$movie->exists) {
            $movie->save();
        }

        $screening->update([
            'movie_id' => $movie->id,
            'end_time' => $start->addMinutes($movie->runtime)->toDateTimeString(),
            'slots_required' => $slots
        ]);

        return response()->json($screening);
    }

    public function destroy($id)
    {
        $screening = Screening::findOrFail($id);

        if (!$this->canModify($screening)) {
            return response()->json([
                'message' => 'Screening cannot be deleted.'
            ], 422);
        }

        $screening->delete();

        return response()->json([
            'message' => 'Screening deleted successfully.'
        ]);
    }


}
