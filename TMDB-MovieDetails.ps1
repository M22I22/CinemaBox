$apiKey = (Read-Host "Enter TMDB API Key").Trim()

try {
    $movie = Invoke-RestMethod `
        -Uri "https://api.themoviedb.org/3/movie/550?api_key=$apiKey" `
        -ErrorAction Stop

    Write-Host "`nConnection successful!" -ForegroundColor Green

    Write-Host "`n=== MOVIE DETAILS ===" -ForegroundColor Cyan

    $movie | Format-List *

    Write-Host "`n=== GENRES ===" -ForegroundColor Cyan

    $movie.genres | Format-Table -AutoSize

    Write-Host "`n=== SPOKEN LANGUAGES ===" -ForegroundColor Cyan

    $movie.spoken_languages | Format-Table -AutoSize
}
catch {
    Write-Host "API request failed" -ForegroundColor Red
    Write-Host $_.Exception.Message
}

Read-Host "Press Enter to exit"