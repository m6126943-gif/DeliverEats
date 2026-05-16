<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * نموذج الطلب (Order Model)
 * هذا هو القلب النابض للنظام، حيث يتتبع الطلب من لحظة إنشائه حتى وصوله للزبون.
 */
class Order extends Model
{
    use HasFactory;

    /**
     * الحقول القابلة للتعبئة (مثل المبالغ، العناوين، وحالة الدفع).
     */
    protected $fillable = [
        'customer_id', 'restaurant_id', 'rider_id', 'status',
        'subtotal', 'delivery_fee', 'surge_multiplier', 'surge_fee',
        'tax', 'tip', 'total', 'delivery_address', 'delivery_lat', 'delivery_lng',
        'notes', 'payment_method', 'payment_status',
        'estimated_delivery_at', 'delivered_at',
    ];

    /**
     * تحويل البيانات المالية والتواريخ لأنواع مناسبة للتعامل البرمجي.
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'surge_multiplier' => 'decimal:2',
            'surge_fee' => 'decimal:2',
            'tax' => 'decimal:2',
            'tip' => 'decimal:2',
            'total' => 'decimal:2',
            'delivery_lat' => 'decimal:7',
            'delivery_lng' => 'decimal:7',
            'estimated_delivery_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    // --- Relationships (العلاقات) ---

    /**
     * الزبون الذي قام بالطلب.
     */
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /**
     * المطعم المنفذ للطلب.
     */
    public function restaurant()
    {
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * مندوب التوصيل المسؤول عن الطلب.
     */
    public function rider()
    {
        return $this->belongsTo(Rider::class);
    }

    /**
     * محتويات الطلب (الوجبات التي تم اختيارها).
     */
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * سجل تتبع الحالة (متى تم التأكيد، متى بدأ التحضير، إلخ).
     */
    public function stateLogs()
    {
        return $this->hasMany(OrderStateLog::class)->orderBy('transitioned_at');
    }

    /**
     * محاولات إرسال الطلب للمناديب (Rider Dispatching).
     */
    public function dispatches()
    {
        return $this->hasMany(RiderDispatch::class);
    }

    /**
     * بيانات الدفعة المالية للمطعم عن هذا الطلب.
     */
    public function payout()
    {
        return $this->hasOne(Payout::class);
    }

    /**
     * التقييمات المرتبطة بهذا الطلب.
     */
    public function ratings()
    {
        return $this->hasMany(Rating::class);
    }

    // --- Helpers (وظائف مساعدة) ---

    /**
     * هل الطلب في حالة نهائية (وصل، ألغي، أو رفض)؟
     */
    public function isTerminal(): bool
    {
        return in_array($this->status, ['delivered', 'cancelled', 'rejected']);
    }

    /**
     * هل يمكن للزبون إلغاء الطلب في حالته الحالية؟
     */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['placed', 'confirmed']);
    }

    /**
     * تنسيق المبلغ الإجمالي للعرض (مثلاً: $25.00).
     */
    public function getFormattedTotalAttribute(): string
    {
        return '$' . number_format($this->total, 2);
    }

    /**
     * جلب لون CSS المناسب لحالة الطلب (للعرض في لوحة التحكم).
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'placed' => 'info',
            'confirmed' => 'primary',
            'preparing' => 'warning',
            'ready_for_pickup' => 'secondary',
            'on_the_way' => 'info',
            'delivered' => 'success',
            'cancelled' => 'danger',
            'rejected' => 'danger',
            default => 'secondary',
        };
    }
}
