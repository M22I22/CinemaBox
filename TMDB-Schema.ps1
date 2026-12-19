$apiKey = (Read-Host "Enter TMDB API Key").Trim()

try {
    $response = Invoke-RestMethod `
        -Uri "https://api.themoviedb.org/3/movie/now_playing?api_key=$apiKey" `
        -ErrorAction Stop

    Write-Host "`nConnection successful!" -ForegroundColor Green

    Write-Host "`n=== NOW PLAYING SCHEMA ===" -ForegroundColor Cyan

    $response.results[0].PSObject.Properties |
        Select-Object Name, TypeNameOfValue |
        Format-Table -AutoSize

    $movieId = $response.results[0].id

    $movie = Invoke-RestMethod `
        -Uri "https://api.themoviedb.org/3/movie/${movieId}?api_key=$apiKey" `
        -ErrorAction Stop

    Write-Host "`n=== MOVIE DETAILS SCHEMA ===" -ForegroundColor Cyan

    $movie.PSObject.Properties |
        Select-Object Name, TypeNameOfValue |
        Format-Table -AutoSize
}
catch {
    Write-Host "API request failed" -ForegroundColor Red
    Write-Host $_.Exception.Message
}

Read-Host "Press Enter to exit"