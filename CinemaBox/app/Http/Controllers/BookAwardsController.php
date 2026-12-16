<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Author;
use App\Models\Book;

class BookAwardsController extends Controller
{
    public function authors()
    {
        $authors =Author::all();

        return view('authors',compact('authors'));
    }

    public function books()
    {
        $books =Book::all();

        return view('books',compact('books'));
    }


    public function leaderboard()
    {
        $books =Book::orderBy('rating','desc')->take(3)->get();

        return view('leaderBoard',compact('books'));
    }

     public function show($id)
    {
        $book =Book::findOrFail($id);

        return view('book',compact('book'));
    }





}
