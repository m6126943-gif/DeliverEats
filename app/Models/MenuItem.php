<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * نموذج وجبة الطعام (MenuItem Model)
 * هذا الكلاس يمثل طبقاً أو وجبة داخل المنيو.
 */
class MenuItem extends Model
{
    use HasFactory;

    /**
     * الحقول القابلة للتعبئة (الاسم، الوصف، السعر الأساسي، وصورة الوجبة).
     */
    protected $fillable = [
        'category_id', 'name', 'description', 'base_price', 'image',
        'is_available', 'is_featured', 'prep_time',
    ];

    /**
     * تحويل البيانات البرمجية.
     */
    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_available' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    /**
     * التصنيف الذي تتبع له هذه الوجبة (مثل: مقبلات، بيتزا).
     */
    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * الوصول المباشر للمطعم الذي يقدم هذه الوجبة.
     */
    public function restaurant()
    {
        return $this->hasOneThrough(Restaurant::class, Category::class, 'id', 'id', 'category_id', 'restaurant_id');
    }

    /**
     * الإضافات أو الأحجام المتاحة لهذه الوجبة (مثل: حجم كبير، إضافة جبنة).
     */
    public function variants()
    {
        return $this->hasMany(ItemVariant::class);
    }

    /**
     * جلب الإضافات المتاحة فقط حالياً.
     */
    public function availableVariants()
    {
        return $this->variants()->where('is_available', true);
    }
}
