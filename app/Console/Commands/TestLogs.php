<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TestLogs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'logs:test';

    /**
     * The description of the console command.
     *
     * @var string
     */
    protected $description = 'اختبر نظام تسجيل الأخطاء - كتابة 5 أنواع مختلفة من الرسائل';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 بدء اختبار نظام السجلات...');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        // Type 1: Debug
        $this->line('');
        $this->comment('1️⃣ DEBUG - معلومات تصحيح الأخطاء');
        Log::debug('رسالة debug - هذه معلومات تفصيلية لتصحيح الأخطاء', [
            'user_id' => 1,
            'action' => 'test_debug',
            'timestamp' => now(),
        ]);
        $this->info('✅ تم تسجيل رسالة DEBUG');

        // Type 2: Info
        $this->line('');
        $this->comment('2️⃣ INFO - رسالة معلومات عامة');
        Log::info('رسالة معلومات عامة - تم بدء عملية مهمة', [
            'process' => 'order_created',
            'order_id' => 12345,
            'customer' => 'محمد أحمد',
        ]);
        $this->info('✅ تم تسجيل رسالة INFO');

        // Type 3: Warning
        $this->line('');
        $this->comment('3️⃣ WARNING - تحذير');
        Log::warning('تحذير - محاولة وصول غير مصرحة', [
            'ip' => '192.168.1.1',
            'endpoint' => '/admin/users',
            'reason' => 'الزبون ليس صاحب صلاحيات',
        ]);
        $this->info('✅ تم تسجيل رسالة WARNING');

        // Type 4: Error
        $this->line('');
        $this->comment('4️⃣ ERROR - خطأ');
        Log::error('خطأ - فشل إنشاء الطلب', [
            'exception' => 'InvalidOrderException',
            'message' => 'لا يوجد عناصر في السلة',
            'cart_id' => 999,
        ]);
        $this->info('✅ تم تسجيل رسالة ERROR');

        // Type 5: Critical
        $this->line('');
        $this->comment('5️⃣ CRITICAL - خطأ حرج');
        Log::critical('خطأ حرج - فشل الاتصال بقاعدة البيانات', [
            'database' => 'sqlite',
            'connection_time' => '5s',
            'status' => 'timeout',
        ]);
        $this->info('✅ تم تسجيل رسالة CRITICAL');

        // Success message
        $this->line('');
        $this->info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        $this->line('');
        $this->warn('✅ تم كتابة 5 أنواع من الرسائل في السجلات بنجاح!');
        $this->line('');
        $this->info('📋 أنواع الرسائل المسجلة:');
        $this->info('   1. DEBUG   - معلومات تصحيح');
        $this->info('   2. INFO    - معلومات عامة');
        $this->info('   3. WARNING - تحذير');
        $this->info('   4. ERROR   - خطأ');
        $this->info('   5. CRITICAL - خطأ حرج');
        $this->line('');
        $this->info('📁 السجلات محفوظة في: storage/logs/laravel.log');
        $this->line('');
        $this->comment('👇 لعرض السجلات الحية:');
        $this->comment('   php artisan pail');
        $this->line('');
    }
}
