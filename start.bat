@echo off
REM DeliverEats - Start All Services Script (Windows)

echo.
echo 🚀 بدء تشغيل DeliverEats...
echo ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

REM Check PHP
php -v >nul 2>&1
if errorlevel 1 (
    echo ❌ PHP غير مثبت
    exit /b 1
)

REM Check npm
npm -v >nul 2>&1
if errorlevel 1 (
    echo ❌ npm غير مثبت
    exit /b 1
)

REM Copy .env if not exists
if not exist ".env" (
    echo ⚙️  نسخ .env.example إلى .env...
    copy .env.example .env
)

REM Install composer deps if vendor not exists
if not exist "vendor" (
    echo 📦 تثبيت PHP dependencies...
    call composer install
)

REM Install npm deps if node_modules not exists
if not exist "node_modules" (
    echo 📦 تثبيت JavaScript dependencies...
    call npm install
)

REM Generate app key
php artisan key:generate --force

REM Run migrations
echo 🔄 تشغيل migrations...
php artisan migrate --force

echo.
echo ✅ جميع الخدمات جاهزة!
echo ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
echo 🌐 الموقع متاح على: http://127.0.0.1:8002
echo ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
echo.
echo الخدمات المشغلة:
echo   • server (Laravel) - port 8002
echo   • queue (Job Processing)
echo   • logs (Pail - live logs)
echo   • vite (Frontend - port 5173)
echo.
echo اضغط Ctrl+C لإيقاف جميع الخدمات
echo ━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
echo.

php artisan serve --port=8002
