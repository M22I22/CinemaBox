<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cinema;
use App\Models\Screening;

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

        return response()->json([
            'date' => $date,
            'cinemas' => $cinemas,
            'screenings' => $screenings
        ]);
    }
}
