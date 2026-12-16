<!DOCTYPE html>

<h1>LeaderBoard</h1>

<table border=1>
    <tr>
        <th>Position</th>
        <th>Title</th>
        <th>Rating</th>

    </tr>

    @foreach ($books as $book)
    <tr>
        <td>{{$loop->iteration}}</td>
        <td>{{$book->title}}</td>
        <td>{{$book->rating}}</td>

    </tr>
    @endforeach
</table>
</html>
