$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Write-Host "Starting LeminAi Local WordPress on http://127.0.0.1:8085 ..." -ForegroundColor Green
Write-Host "WP Admin: http://127.0.0.1:8085/wp-admin/" -ForegroundColor Cyan
Write-Host "Press Ctrl+C to stop." -ForegroundColor Yellow
php -c "$root\php.ini" -S 127.0.0.1:8085 -t "$root\site" "$root\router.php"
