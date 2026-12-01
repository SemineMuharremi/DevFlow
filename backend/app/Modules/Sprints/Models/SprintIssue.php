<?php

namespace App\Modules\Sprints\Models;

use App\Modules\Issues\Models\Issue;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['sprint_id', 'issue_id', 'added_at', 'removed_at'])]
class SprintIssue extends Model
{
    public $timestamps = false;

    protected $casts = [
        'added_at' => 'datetime',
        'removed_at' => 'datetime',
    ];

    public function sprint(): BelongsTo
    {
        return $this->belongsTo(Sprint::class);
    }

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }
}
