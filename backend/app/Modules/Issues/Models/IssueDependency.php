<?php

namespace App\Modules\Issues\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['issue_id', 'depends_on_issue_id', 'type'])]
class IssueDependency extends Model
{
    public $timestamps = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    public function dependsOnIssue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'depends_on_issue_id');
    }
}
