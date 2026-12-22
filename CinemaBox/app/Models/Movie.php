<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Movie extends Model
{
    use HasFactory;

    protected $fillable = [
        'tmdb_id',
        'title',
        'overview',
        'runtime',
        'poster_path',
        'release_date',
        'genres'
    ];

    public function screenings()
    {
        return $this->hasMany(Screening::class);
    }
}
