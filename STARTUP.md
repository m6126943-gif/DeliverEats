# 🚀 تشغيل DeliverEats

## سريع البدء (Quick Start)

### Linux / macOS
```bash
./start.sh
```

### Windows
```cmd
start.bat
```

---

## ما يقوم به السكريبت؟

السكريبت يقوم بـ:

1. ✅ فحص وجود PHP و npm
2. ✅ نسخ ملف `.env` إذا لم يكن موجوداً
3. ✅ تثبيت PHP dependencies (`composer install`)
4. ✅ تثبيت npm dependencies (`npm install`)
5. ✅ توليد مفتاح التطبيق
6. ✅ تشغيل migrations
7. ✅ بدء جميع الخدمات معاً:
   - **Laravel Server** (Backend) على port `8002`
   - **Queue Worker** (معالج المهام)
   - **Pail** (عرض السجلات الحية)
   - **Vite** (Frontend Build Tool) على port `5173`

---

## الوصول للمشروع

بعد تشغيل السكريبت:

- 🌐 **الموقع الرئيسي**: http://127.0.0.1:8002
- 📊 **لوحة التحكم**: http://127.0.0.1:8002/admin (بعد تسجيل الدخول كـ admin)

---

## تسجيل دخول Admin

البيانات الافتراضية:
- **البريد الإلكتروني**: m6126943@gmail.com
- **كلمة المرور**: admin

---

## إيقاف الخدمات

اضغط `Ctrl+C` في الطرفية لإيقاف جميع الخدمات.

---

## الخدمات المتاحة

| الخدمة | الوصف | Port |
|--------|-------|------|
| Laravel Server | خادم التطبيق الرئيسي | 8002 |
| Vite | أداة بناء الواجهة الأمامية | 5173 |
| Queue | معالج المهام | - |
| Pail | عرض السجلات الحية | - |

---

## حل المشاكل الشائعة

### الخطأ: Port مستخدم بالفعل
```bash
# تشغيل Laravel على port مختلف
php artisan serve --port=8002
```

### الخطأ: npm: command not found
```bash
# تثبيت Node.js على Linux
sudo apt update
sudo apt install nodejs npm

# أو على macOS
brew install node
```

### الخطأ: PHP غير مثبت
```bash
# تثبيت PHP على Linux
sudo apt install php php-sqlite3 php-curl

# أو على macOS
brew install php
```

---

## تشغيل الخدمات يدويًا

إذا فضلت تشغيل كل خدمة على حدة:

```bash
# Terminal 1: Laravel Server
php artisan serve --port=8002

# Terminal 2: npm Vite
npm run dev

# Terminal 3: Queue Worker
php artisan queue:listen --tries=1 --timeout=0

# Terminal 4: Live Logs
php artisan pail --timeout=0
```

---

## ملاحظات

- السكريبت آمن ولا يحذف أي بيانات
- يتم تشغيل migrations تلقائياً
- الملفات يتم إنشاؤها تلقائياً إذا لم تكن موجودة
