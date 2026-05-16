<?php

namespace App\Pricing;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Rider;
use App\Models\SurgePricingLog;
use App\Pricing\Contracts\SurgeStrategyInterface;
use App\Pricing\Strategies\FlatSurgeStrategy;
use App\Pricing\Strategies\MultiplierSurgeStrategy;
use App\Pricing\Strategies\TimeBasedSurgeStrategy;

/**
 * محرك أسعار الذروة (Surge Pricing Engine)
 * هذا الكلاس يستخدم خوارزميات لتقييم حالة السوق (الطلب، الطقس، توفر المناديب).
 * الهدف: زيادة سعر التوصيل لتقليل الضغط أو تشجيع المناديب على العمل في وقت الزحمة.
 */
class SurgePricingEngine
{
    private SurgeStrategyInterface $strategy;
    private float $maxMultiplier = 3.0; // أقصى زيادة ممكنة هي 3 أضعاف سعر التوصيل
    private float $minMultiplier = 1.0; // السعر الطبيعي بدون زيادة

    public function __construct(?SurgeStrategyInterface $strategy = null)
    {
        // بشكل افتراضي بنستخدم استراتيجية الضرب (Multiplier)
        $this->strategy = $strategy ?? new MultiplierSurgeStrategy();
    }

    /**
     * تغيير استراتيجية الحساب (مثلاً: تغيير من الضرب لإضافة مبلغ ثابت).
     */
    public function setStrategy(SurgeStrategyInterface $strategy): self
    {
        $this->strategy = $strategy;
        return $this;
    }

    /**
     * جلب استراتيجية بالاسم (سهولة التبديل بين الأنواع).
     */
    public static function getStrategyByName(string $name): SurgeStrategyInterface
    {
        return match($name) {
            'flat' => new FlatSurgeStrategy(),        // مبلغ إضافي ثابت
            'multiplier' => new MultiplierSurgeStrategy(), // معامل ضرب (مثلاً 1.5x)
            'time_based' => new TimeBasedSurgeStrategy(), // بناءً على وقت اليوم (ساعة الغداء/العشاء)
            default => new MultiplierSurgeStrategy(),
        };
    }

    /**
     * الوظيفة الأساسية: حساب معامل الزيادة الحالي لمنطقة مطعم معين.
     */
    public function calculateSurge(?Restaurant $restaurant = null, array $extraFactors = []): array
    {
        // 1. تجميع العوامل المؤثرة (الوقت، الزحمة، المناديب المتاحين)
        $factors = $this->gatherFactors($restaurant, $extraFactors);

        // 2. حساب الزيادة الخام باستخدام الاستراتيجية المحددة
        $rawMultiplier = $this->strategy->calculate($factors);

        // 3. تطبيق الحدود (تأكد إن الزيادة مش أكتر من 3 ولا أقل من 1)
        $multiplier = min($rawMultiplier, $this->maxMultiplier);
        $multiplier = max($multiplier, $this->minMultiplier);
        $multiplier = round($multiplier, 2);

        // 4. تحديد سبب الزيادة (عشان يظهر للمدير في لوحة التحكم)
        $reason = $this->determineReason($factors, $multiplier);

        return [
            'multiplier' => $multiplier,
            'strategy'   => $this->strategy->getName(),
            'reason'     => $reason,
            'factors'    => $factors,
            'capped'     => $rawMultiplier > $this->maxMultiplier, // هل تم تقليل الزيادة بسبب وصولها للحد الأقصى؟
        ];
    }

    /**
     * حساب الزيادة وتسجيلها في قاعدة البيانات (Log) لمتابعة التغيرات.
     */
    public function calculateAndLog(?Restaurant $restaurant = null, array $extraFactors = []): SurgePricingLog
    {
        $result = $this->calculateSurge($restaurant, $extraFactors);

        // إنهاء صلاحية أي زيادة سابقة كانت نشطة لهذا المطعم
        if ($restaurant) {
            SurgePricingLog::where('restaurant_id', $restaurant->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'expired_at' => now()]);
        }

        // تسجيل الزيادة الجديدة
        return SurgePricingLog::create([
            'restaurant_id' => $restaurant?->id,
            'multiplier'    => $result['multiplier'],
            'strategy'      => $result['strategy'],
            'reason'        => $result['reason'],
            'factors'       => $result['factors'],
            'triggered_at'  => now(),
            'is_active'     => $result['multiplier'] > 1.0,
        ]);
    }

    /**
     * تجميع كل البيانات اللازمة لاتخاذ قرار الزيادة.
     */
    private function gatherFactors(?Restaurant $restaurant, array $extraFactors): array
    {
        $factors = [
            'hour'             => (int) date('H'),             // الساعة الحالية
            'day_of_week'      => (int) date('w'),             // اليوم في الأسبوع
            'weather'          => $extraFactors['weather'] ?? 'clear', // حالة الطقس
            'demand'           => $extraFactors['demand'] ?? $this->getCurrentDemand($restaurant), // الطلب الحالي
            'available_riders' => $extraFactors['available_riders'] ?? $this->getAvailableRiders(), // عدد المناديب الأونلاين
        ];

        return array_merge($factors, $extraFactors);
    }

    /**
     * حساب الطلب الحالي (عدد الطلبات في آخر ساعة).
     */
    private function getCurrentDemand(?Restaurant $restaurant): int
    {
        $query = Order::where('created_at', '>=', now()->subHour());

        if ($restaurant) {
            $query->where('restaurant_id', $restaurant->id);
        }

        return $query->count();
    }

    /**
     * حساب عدد المناديب المتاحين للعمل الآن.
     */
    private function getAvailableRiders(): int
    {
        return Rider::where('is_online', true)->where('is_available', true)->count();
    }

    /**
     * استنتاج سبب الزيادة بشكل نصي (Human-readable reason).
     */
    private function determineReason(array $factors, float $multiplier): string
    {
        if ($multiplier <= 1.0) return 'normal';

        $reasons = [];
        if (($factors['demand'] ?? 0) > 10) $reasons[] = 'high_demand'; // طلب عالي
        if (in_array($factors['weather'] ?? 'clear', ['rain', 'storm', 'snow', 'extreme'])) $reasons[] = 'bad_weather'; // طقس سيء
        $hour = $factors['hour'] ?? 12;
        if (($hour >= 12 && $hour <= 14) || ($hour >= 18 && $hour <= 21)) $reasons[] = 'peak_hours'; // ساعات الذروة (غداء/عشاء)
        if (($factors['available_riders'] ?? 10) < 5) $reasons[] = 'low_rider_availability'; // عجز في المناديب

        return implode(', ', $reasons) ?: 'demand_increase';
    }
}
