<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RiderController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ChefController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

/**
 * ملف العناوين (Web Routes)
 * هنا بنحدد كل الروابط اللي المستخدم بيقدر يزورها في المتصفح.
 */

// --- الروابط العامة (متاحة للكل بدون تسجيل دخول) ---
Route::get('/', [HomeController::class, 'index'])->name('home'); // الصفحة الرئيسية

// --- روابط تسجيل الدخول والحساب (للمستخدمين غير المسجلين فقط) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login'); // صفحة الدخول
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register'); // صفحة إنشاء حساب
    Route::post('/register', [AuthController::class, 'register']);

    // استعادة كلمة المرور
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'verifyName'])->name('password.name.verify');
    Route::get('/reset-password', [AuthController::class, 'showResetPassword'])->name('password.reset.form');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// تسجيل الخروج (لازم تكون مسجل دخول)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// --- تصفح المطاعم (عام) ---
Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
Route::get('/restaurants/{restaurant}', [RestaurantController::class, 'show'])->name('restaurants.show');
Route::get('/restaurants/{restaurant}/reviews', [RatingController::class, 'restaurantReviews'])->name('restaurants.reviews');

// --- الروابط التي تتطلب تسجيل دخول (Auth Middleware) ---
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard'); // لوحة التحكم الشخصية

    // --- روابط الزبائن للطلب والتتبع ---
    Route::get('/restaurants/{restaurant}/order', [OrderController::class, 'create'])->name('orders.create'); // صفحة السلة
    Route::post('/restaurants/{restaurant}/order', [OrderController::class, 'store'])->name('orders.store'); // إتمام الطلب
    Route::get('/orders/history', [OrderController::class, 'history'])->name('orders.history'); // تاريخ الطلبات
    Route::get('/orders/{order}/track', [OrderController::class, 'track'])->name('orders.track'); // تتبع الطلب المباشر
    Route::get('/orders/{order}/status', [OrderController::class, 'getStatus'])->name('orders.status'); // تحديثات الحالة لحظياً

    // المحفظة المالية
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/topup', [WalletController::class, 'topUp'])->name('wallet.topup');

    // التقييمات
    Route::post('/orders/{order}/rate', [RatingController::class, 'store'])->name('ratings.store');

    // --- روابط أصحاب المطاعم (للمالك والأدمن فقط) ---
    Route::middleware('role:restaurant_owner,admin')->prefix('my-restaurant')->group(function () {
        Route::get('/dashboard', [RestaurantController::class, 'dashboard'])->name('restaurant.dashboard');
        Route::get('/{restaurant}/edit', [RestaurantController::class, 'edit'])->name('restaurant.edit');
        Route::put('/{restaurant}', [RestaurantController::class, 'update'])->name('restaurant.update');
        Route::post('/{restaurant}/toggle-open', [RestaurantController::class, 'toggleOpen'])->name('restaurant.toggleOpen');

        // إدارة المنيو (الأصناف والوجبات)
        Route::get('/{restaurant}/categories', [MenuController::class, 'categories'])->name('menu.categories');
        Route::post('/{restaurant}/categories', [MenuController::class, 'storeCategory'])->name('menu.categories.store');
        Route::get('/categories/{category}/items', [MenuController::class, 'items'])->name('menu.items');
        Route::post('/categories/{category}/items', [MenuController::class, 'storeItem'])->name('menu.items.store');

        // إدارة طاقم العمل لأصحاب المطاعم
        Route::get('/staff', [\App\Http\Controllers\StaffController::class, 'index'])->name('restaurant.staff.index');
        Route::get('/staff/create', [\App\Http\Controllers\StaffController::class, 'create'])->name('restaurant.staff.create');
        Route::post('/staff', [\App\Http\Controllers\StaffController::class, 'store'])->name('restaurant.staff.store');
        Route::get('/staff/{user}/edit', [\App\Http\Controllers\StaffController::class, 'edit'])->name('restaurant.staff.edit');
        Route::put('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'update'])->name('restaurant.staff.update');
        Route::delete('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'destroy'])->name('restaurant.staff.destroy');
    });

    // --- روابط الشيف (الطباخين) ---
    Route::middleware('role:chef,admin')->prefix('chef')->group(function () {
        Route::get('/dashboard', [ChefController::class, 'dashboard'])->name('chef.dashboard');
    });

    // --- روابط المناديب (Riders) ---
    Route::middleware('role:rider,admin')->prefix('rider')->group(function () {
        Route::get('/dashboard', [RiderController::class, 'dashboard'])->name('rider.dashboard');
        Route::post('/toggle-online', [RiderController::class, 'toggleOnline'])->name('rider.toggleOnline');
        Route::post('/update-location', [RiderController::class, 'updateLocation'])->name('rider.updateLocation');
        Route::post('/dispatch/{dispatch}/accept', [RiderController::class, 'acceptDispatch'])->name('rider.acceptDispatch');
    });

    // --- روابط المدير العام (Admin) ---
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::get('/orders', [AdminController::class, 'orders'])->name('admin.orders');
        Route::get('/feedbacks', [AdminController::class, 'feedbacks'])->name('admin.feedbacks');
        Route::post('/feedbacks/{feedback}/resolve', [AdminController::class, 'resolveFeedback'])->name('admin.feedbacks.resolve');
        Route::get('/reviews', [AdminController::class, 'reviews'])->name('admin.reviews');
        Route::get('/revenue', [AdminController::class, 'revenue'])->name('admin.revenue');
        Route::get('/payments', [AdminController::class, 'payments'])->name('admin.payments');
        Route::get('/live-map', [AdminController::class, 'liveMap'])->name('admin.liveMap'); // خريطة المناديب المباشرة
        Route::get('/simulations', [\App\Http\Controllers\AdminSimulationController::class, 'index'])->name('admin.simulations'); // اختبارات النظام
        Route::post('/simulations/cleanup', [\App\Http\Controllers\AdminSimulationController::class, 'cleanup'])->name('admin.simulate.cleanup');
        Route::post('/simulations/spike', [\App\Http\Controllers\AdminSimulationController::class, 'volumeSpike'])->name('admin.simulate.spike');
        Route::post('/simulations/state', [\App\Http\Controllers\AdminSimulationController::class, 'testStateMachine'])->name('admin.simulate.state');
        Route::post('/simulations/surge', [\App\Http\Controllers\AdminSimulationController::class, 'testSurge'])->name('admin.simulate.surge');
        Route::post('/simulations/payment', [\App\Http\Controllers\AdminSimulationController::class, 'testPaymentSplits'])->name('admin.simulate.payment');

        // إدارة طاقم العمل
        Route::get('/staff', [\App\Http\Controllers\StaffController::class, 'index'])->name('admin.staff.index');
        Route::get('/staff/create', [\App\Http\Controllers\StaffController::class, 'create'])->name('admin.staff.create');
        Route::post('/staff', [\App\Http\Controllers\StaffController::class, 'store'])->name('admin.staff.store');
        Route::get('/staff/{user}/edit', [\App\Http\Controllers\StaffController::class, 'edit'])->name('admin.staff.edit');
        Route::put('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'update'])->name('admin.staff.update');
        Route::delete('/staff/{user}', [\App\Http\Controllers\StaffController::class, 'destroy'])->name('admin.staff.destroy');
    });

    // روابط الدفع (Stripe)
    Route::prefix('stripe')->group(function () {
        Route::post('/checkout/order/{order}', [StripeController::class, 'checkoutOrder'])->name('stripe.order');
        Route::get('/success', [StripeController::class, 'success'])->name('stripe.success');
        Route::get('/cancel', [StripeController::class, 'cancel'])->name('stripe.cancel');
    });
});

// صفحات عامة وسياسات
Route::get('/help', [HomeController::class, 'help'])->name('help');
Route::get('/privacy-policy', [HomeController::class, 'privacy'])->name('privacy');
Route::get('/terms-of-service', [HomeController::class, 'terms'])->name('terms');

// صفحة الشكاوى والاقتراحات
Route::get('/feedback', [\App\Http\Controllers\FeedbackController::class, 'create'])->name('feedback.create');
Route::post('/feedback', [\App\Http\Controllers\FeedbackController::class, 'store'])->name('feedback.store');
