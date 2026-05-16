<?php

namespace App\StateMachine;

use App\Models\Order;
use App\Models\OrderStateLog;
use InvalidArgumentException;

/**
 * نظام إدارة حالات الطلب (Order State Machine)
 * هذا الكلاس هو "شرطي المرور" للطلبات، بيضمن إن الطلب يمشي في المسار الصحيح.
 * مثلاً: يمنع تحويل الطلب لـ "تم التوصيل" وهو لسه في حالة "قيد التحضير".
 */
class OrderStateMachine
{
    /**
     * جدول الانتقالات المسموح بها: (الحالة الحالية => الحالات اللي ينفع يروحلها).
     */
    private const TRANSITIONS = [
        'pending_payment'  => ['placed', 'cancelled'],           // لو الدفع بالفيزا، نستنى الدفع أو نلغيه
        'placed'           => ['confirmed', 'cancelled', 'rejected'], // الطلب وصل للمطعم، يا يوافق يا يرفض
        'confirmed'        => ['preparing', 'cancelled', 'rejected', 'on_the_way'],
        'preparing'        => ['ready_for_pickup', 'cancelled', 'on_the_way'], // الشيف بيجهز الأكل
        'ready_for_pickup' => ['on_the_way'],                    // الأكل جاهز وفي انتظار المندوب
        'on_the_way'       => ['delivered', 'cancelled'],         // المندوب استلم الأكل وفي الطريق
        'delivered'        => [],                                 // حالة نهائية: الطلب وصل
        'cancelled'        => [],                                 // حالة نهائية: الطلب اتلغى
        'rejected'         => [],                                 // حالة نهائية: المطعم رفض الطلب
    ];

    /**
     * مين اللي يقدر يغير الحالة؟ (الحالة الجديدة => الأدوار المسموح لها).
     */
    private const TRANSITION_ACTORS = [
        'pending_payment'  => ['customer', 'system'],
        'placed'           => ['customer', 'system', 'admin'],
        'confirmed'        => ['restaurant', 'chef', 'system', 'admin'],
        'preparing'        => ['restaurant', 'chef', 'admin'],
        'ready_for_pickup' => ['restaurant', 'chef', 'admin'],
        'on_the_way'       => ['rider', 'restaurant', 'system', 'admin'],
        'delivered'        => ['rider', 'restaurant', 'system', 'admin'],
        'cancelled'        => ['customer', 'restaurant', 'chef', 'rider', 'system', 'admin'],
        'rejected'         => ['restaurant', 'admin'],
    ];

    /**
     * التحقق برمجياً: هل ينفع ننتقل من (أ) لـ (ب)؟
     */
    public static function canTransition(string $from, string $to): bool
    {
        if (!isset(self::TRANSITIONS[$from])) {
            return false;
        }
        return in_array($to, self::TRANSITIONS[$from]);
    }

    /**
     * جلب الحالات المتاحة حالياً للطلب بناءً على حالته.
     */
    public static function getAllowedTransitions(string $currentState): array
    {
        return self::TRANSITIONS[$currentState] ?? [];
    }

    /**
     * تنفيذ الانتقال الفعلي وتغيير الحالة في قاعدة البيانات.
     * الوظيفة دي بتعمل كذا حاجة في وقت واحد:
     * 1. بتتأكد إن النقلة صحيحة.
     * 2. بتتأكد إن الشخص اللي بيغير الحالة عنده صلاحية.
     * 3. بتسجل النقلة دي في "سجل تتبع الحالات" (Log) عشان نعرف مين عمل إيه وإمتى.
     * 4. بتبعت تنبيه لحظي (Real-time) للزبون وللمتصفح.
     */
    public static function transition(
        Order $order,
        string $toState,
        string $actorType = 'system',
        ?int $actorId = null,
        array $metadata = []
    ): Order {
        $fromState = $order->status;

        // التأكد من صحة الانتقال
        if (!self::canTransition($fromState, $toState)) {
            throw new InvalidArgumentException(
                "Invalid order state transition: {$fromState} → {$toState}. " .
                "Allowed transitions from '{$fromState}': " . implode(', ', self::getAllowedTransitions($fromState))
            );
        }

        // التأكد من صلاحية الشخص (Actor)
        if (!in_array($actorType, self::TRANSITION_ACTORS[$toState] ?? ['system'])) {
            throw new InvalidArgumentException(
                "Actor type '{$actorType}' is not allowed to transition order to '{$toState}'."
            );
        }

        // تحديث الحالة
        $order->status = $toState;

        // لو الطلب وصل، نحدث وقت التوصيل وحالة الدفع
        if ($toState === 'delivered') {
            $order->delivered_at = now();
            $order->payment_status = 'completed';
        }

        $order->save();

        // حفظ العملية في السجل (Event Sourcing)
        OrderStateLog::create([
            'order_id'        => $order->id,
            'from_state'      => $fromState,
            'to_state'        => $toState,
            'actor_type'      => $actorType,
            'actor_id'        => $actorId,
            'metadata'        => $metadata,
            'transitioned_at' => now(),
        ]);

        // إرسال إشعار لحظي (Pusher/Real-time)
        \App\Events\OrderStatusUpdated::dispatch($order);

        // إرسال تنبيه للمستخدم على حسابه
        \App\Jobs\SendNotificationJob::dispatch(
            $order->customer_id,
            "Order Status Updated",
            "Your order #{$order->id} is now {$toState}.",
            'order_update',
            ['order_id' => $order->id, 'status' => $toState]
        );

        // إعادة حساب "أسعار الذروة" للمنطقة لو الطلب خلص أو اتلغى
        if (in_array($toState, ['placed', 'delivered', 'cancelled', 'rejected'])) {
            \App\Jobs\RecalculateSurgeJob::dispatch($order->restaurant);
        }

        // توزيع الأرباح (Payment Split) للمطعم والمندوب عند التوصيل الناجح
        if ($toState === 'delivered') {
            \App\Jobs\ProcessPaymentJob::dispatch($order);
        }

        return $order;
    }

    /**
     * جلب كل الحالات الممكنة في النظام.
     */
    public static function getAllStates(): array
    {
        return array_keys(self::TRANSITIONS);
    }

    /**
     * هل دي حالة نهائية (مفيش بعدها تغيير)؟
     */
    public static function isTerminal(string $state): bool
    {
        return empty(self::TRANSITIONS[$state] ?? []);
    }
}
