<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class PromotionalCampaign extends Model
{
    protected $table = 'promotional_campaigns';

    protected $fillable = [
        'title',
        'description',
        'type',
        'filter',
        'notification_types',
        'source',
        'status',
        'total_recipients',
        'processed_count',
        'sent_count',
        'failed_count',
        'no_device_count',
        'created_by',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'notification_types' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function recipients()
    {
        return $this->hasMany(PromotionalCampaignRecipient::class, 'campaign_id');
    }

    /**
     * Bulk-insert the target audience as pending recipients.
     * Chunked so a large "all" audience does not blow up a single INSERT.
     */
    public function addRecipients(array $userIds)
    {
        $now = now();

        foreach (array_chunk(array_values(array_unique($userIds)), 1000) as $chunk) {
            $rows = [];
            foreach ($chunk as $userId) {
                $rows[] = [
                    'campaign_id' => $this->id,
                    'user_id'     => $userId,
                    'status'      => 'pending',
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
            PromotionalCampaignRecipient::insert($rows);
        }
    }

    /**
     * A flat delivery report used by the status endpoints.
     */
    public function report()
    {
        return [
            'id'                 => $this->id,
            'title'              => $this->title,
            'status'             => $this->status,
            'source'             => $this->source,
            'notification_types' => $this->notification_types,
            'total'              => (int) $this->total_recipients,
            'processed'          => (int) $this->processed_count,
            'sent'               => (int) $this->sent_count,
            'failed'             => (int) $this->failed_count,
            'no_device'          => (int) $this->no_device_count,
            'pending'            => max(0, (int) $this->total_recipients - (int) $this->processed_count),
            'started_at'         => $this->started_at,
            'completed_at'       => $this->completed_at,
            'created_at'         => $this->created_at,
        ];
    }
}
