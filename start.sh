#!/bin/bash

# DeliverEats - Start All Services Script
# يبدأ كل خدمات المشروع (الباك اند والفرونت اند)

set -e

PROJECT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$PROJECT_DIR"

echo "🚀 بدء تشغيل DeliverEats..."
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

# التحقق من وجود PHP
if ! command -v php &> /dev/null; then
    echo "❌ PHP غير مثبت"
    exit 1
fi

# التحقق من وجود Node.js/npm
if ! command -v npm &> /dev/null; then
    echo "❌ npm غير مثبت"
    exit 1
fi

# التحقق من وجود ملف .env
if [ ! -f ".env" ]; then
    echo "⚙️  نسخ .env.example إلى .env..."
    cp .env.example .env
fi

# التحقق من وجود composer dependencies
if [ ! -d "vendor" ]; then
    echo "📦 تثبيت PHP dependencies..."
    composer install
fi

# التحقق من وجود npm dependencies
if [ ! -d "node_modules" ]; then
    echo "📦 تثبيت JavaScript dependencies..."
    npm install
fi

# إنشاء/تحديث مفتاح التطبيق
php artisan key:generate --force

# تشغيل الهجرات
echo "🔄 تشغيل migrations..."
php artisan migrate --force

# بدء جميع الخدمات معاً على port 8002
echo ""
export SERVE_PORT=8002
echo "✅ جميع الخدمات جاهزة!"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "🌐 الموقع متاح على: http://127.0.0.1:8002"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "الخدمات المشغلة:"
echo "  • server (Laravel) - port 8002"
echo "  • queue (Job Processing)"
echo "  • logs (Pail - live logs)"
echo "  • vite (Frontend - port 5173)"
echo ""
echo "اضغط Ctrl+C لإيقاف جميع الخدمات"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# تشغيل جميع الخدمات باستخدام composer dev command على port 8002
php artisan serve --port=8002 &
SERVER_PID=$!

npm run dev &
NPM_PID=$!

php artisan queue:listen --tries=1 --timeout=0 &
QUEUE_PID=$!

php artisan pail --timeout=0 &
PAIL_PID=$!

# Trap Ctrl+C to kill all processes
trap "kill $SERVER_PID $NPM_PID $QUEUE_PID $PAIL_PID 2>/dev/null; exit" INT TERM

# Wait for all background processes
wait
