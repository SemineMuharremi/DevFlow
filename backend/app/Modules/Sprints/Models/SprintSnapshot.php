<?php

namespace App\Modules\Sprints\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sprint_id', 'snapshot'])]
class SprintSnapshot extends Model
{
    public $timestamps = false;

    protected $casts = [
        'snapshot' => 'array',
        'created_at' => 'datetime',
    ];

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }
}
