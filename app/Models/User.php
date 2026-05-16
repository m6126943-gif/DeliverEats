<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * نموذج المستخدم (User Model)
 * هذا الكلاس يمثل أي شخص يستخدم النظام (زبون، صاحب مطعم، مدير، مندوب).
 */
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * الحقول التي يمكن تعبئتها مباشرة (Mass Assignment).
     */
    protected $fillable = [
        'name', 'email', 'password', 'role', 'restaurant_id', 'phone', 'avatar', 'address', 'lat', 'lng', 'wallet_balance',
    ];

    /**
     * الحقول المخفية التي لا تظهر عند تحويل الموديل إلى JSON (مثل كلمة المرور).
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * تحويل أنواع البيانات عند استرجاعها من قاعدة البيانات.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'lat' => 'decimal:7',
            'lng' => 'decimal:7',
        ];
    }

    // --- Relationships (العلاقات بين الجداول) ---

    /**
     * المطعم الذي يملكه هذا المستخدم (خاص بصاحب المطعم فقط).
     */
    public function ownedRestaurant()
    {
        return $this->hasOne(Restaurant::class, 'owner_id');
    }

    /**
     * علاقة للوصول للمطعم سواء كان المستخدم مالكاً أو موظفاً.
     */
    public function restaurant()
    {
        if ($this->role === 'restaurant_owner') {
            return $this->hasOne(Restaurant::class, 'owner_id');
        }
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * المطعم الذي تم تعيين هذا الشيف أو المندوب للعمل فيه.
     */
    public function assignedRestaurant()
    {
        return $this->belongsTo(Restaurant::class, 'restaurant_id');
    }

    /**
     * بيانات المندوب الإضافية (إذا كان المستخدم مندوب توصيل).
     */
    public function rider()
    {
        return $this->hasOne(Rider::class);
    }

    /**
     * الطلبات التي قام هذا الزبون بطلبها.
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'customer_id');
    }

    /**
     * التقييمات التي وضعها هذا الزبون للمطاعم.
     */
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    /**
     * التنبيهات الخاصة بالمستخدم.
     */
    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    /**
     * سجل العمليات المالية (شحن محفظة، دفع طلب).
     */
    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    // --- Helpers (وظائف مساعدة للتحقق من الصلاحيات) ---

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isRestaurantOwner(): bool { return $this->role === 'restaurant_owner'; }
    public function isRider(): bool { return $this->role === 'rider'; }
    public function isCustomer(): bool { return $this->role === 'customer'; }
    public function isChef(): bool { return $this->role === 'chef'; }

    /**
     * جلب التنبيهات التي لم يتم قراءتها بعد.
     */
    public function unreadNotifications()
    {
        return $this->notifications()->whereNull('read_at');
    }

    /**
     * وظيفة ذكية تجلب المطعم التابع له المستخدم سواء كان مالكاً أو موظفاً.
     */
    public function getRestaurantForStaff(): ?Restaurant
    {
        if ($this->role === 'restaurant_owner') {
            return $this->ownedRestaurant;
        }
        return $this->assignedRestaurant;
    }
}
