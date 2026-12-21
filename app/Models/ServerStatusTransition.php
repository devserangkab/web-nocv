<?php

namespace App\Models;

use App\Enums\ServerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServerStatusTransition extends Model
{
    protected $fillable = [
        'server_id',
        'status',
        'occurred_at',
        'notified_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ServerStatus::class,
            'occurred_at' => 'datetime',
            'notified_at' => 'datetime',
        ];
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }
}
