@echo off
REM Laravel Easy POS - One-click Installer for Windows
REM This script sets up the application with SQLite database

echo ========================================
echo Laravel Easy POS - Installer
echo ========================================
echo.

REM Check if PHP is available
php --version >nul 2>&1
if errorlevel 1 (
    echo ERROR: PHP is not installed or not in PATH
    echo Please install PHP from https://windows.php.net/download
    pause
    exit /b 1
)

echo [1/5] Clearing cached configuration...
if exist "bootstrap\config.php" del "bootstrap\config.php" 2>nul
echo Done.

echo [2/5] Generating application key...
php artisan key:generate --no-interaction
if errorlevel 1 (
    echo WARNING: Could not generate key, continuing anyway...
)

echo [3/5] Creating SQLite database...
if not exist database mkdir database
echo. > "database\database.sqlite"
echo Created: database\database.sqlite

echo [4/5] Running database migrations...
php artisan migrate --force --no-interaction
if errorlevel 1 (
    echo WARNING: Migration failed. Trying force option...
    php artisan migrate:fresh --force --no-interaction
)
if errorlevel 1 (
    echo WARNING: Still failing. Trying with seed...
    php artisan migrate:fresh --seed --force --no-interaction
)

echo [5/5] Seeding database with default data...
php artisan db:seed --class=Database\Seeders\DatabaseSeeder --no-interaction
if errorlevel 1 (
    echo WARNING: Seeding skipped or failed...
)

echo.
echo ========================================
echo Installation Complete!
echo ========================================
echo.
echo To start the application, run:
echo   php artisan serve
echo.
echo Then open your browser to:
echo   http://localhost:8000
echo.
echo Default login:
echo   Email: admin@admin.com
echo   Password: pass@123
echo.
pause