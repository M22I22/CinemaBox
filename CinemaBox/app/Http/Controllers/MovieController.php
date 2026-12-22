<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MovieController extends Controller
{
   public function search(Request $request)
    {
        $query = $request->input('query');

        $response = Http::get('https://api.themoviedb.org/3/search/movie', [
            'api_key' => config('services.tmdb.api_key'),
            'query' => $query
        ]);

        return $response->json();
    }

    public function show($tmdb_id)
    {
        $response = Http::get('https://api.themoviedb.org/3/movie/' . $tmdb_id, [
            'api_key' => config('services.tmdb.api_key')
        ]);

        return $response->json();
    }
}
