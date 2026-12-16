<!DOCTYPE html>

<h1>Book</h1>

<table border=1>
    <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Author Name</th>
        <th>Rating</th>
        <th>Category</th>
    </tr>

    <tr>
        <td>{{$book->id}}</td>
        <td>{{$book->title}}</td>
        <td>{{$book->author->name}}</td>
        <td>{{$book->rating}}</td>
        <td>
            @if ($book->rating >= 80)
                Outstanding
            @elseif ($book->rating >= 60)
                Recommended
            @else
                Needs Improvement
            @endif
        </td>
    </tr>
</table>
</html>
