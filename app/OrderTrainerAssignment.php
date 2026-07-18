<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Append-only audit row describing how an order's trainer was assigned.
 * Never updated — each assignment event inserts a fresh row.
 */
class OrderTrainerAssignment extends Model
{
    protected $table = 'order_trainer_assignments';

    protected $fillable = [
        'order_id', 'service_provider_id', 'source', 'trainer_code', 'assigned_by',
    ];

    /**
     * Record an assignment event. Never throws into the caller — trainer
     * assignment must not fail because auditing hit a snag.
     *
     * @param int         $orderId
     * @param int|null    $serviceProviderId
     * @param string      $source   customer_code | auto | manual
     * @param int|null    $assignedBy staff user id (manual only)
     * @param string|null $trainerCode the code the customer entered (customer_code only)
     */
    public static function record($orderId, $serviceProviderId, $source, $assignedBy = null, $trainerCode = null)
    {
        try {
            static::create([
                'order_id'            => $orderId,
                'service_provider_id' => $serviceProviderId ?: null,
                'source'              => $source,
                'trainer_code'        => $trainerCode,
                'assigned_by'         => $assignedBy,
            ]);
        } catch (\Exception $e) {
            Log::error('OrderTrainerAssignment::record failed for order ' . $orderId . ': ' . $e->getMessage());
        }
    }

    public function assignedByUser()
    {
        return $this->belongsTo('App\User', 'assigned_by');
    }
}
