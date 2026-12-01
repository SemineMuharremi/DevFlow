<?php

namespace App\Modules\Sprints\Models;

use App\Modules\Projects\Models\Project;
use App\Modules\Sprints\Policies\SprintPolicy;
use Database\Factories\SprintFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['project_id', 'name', 'goal', 'status', 'starts_on', 'ends_on'])]
#[UsePolicy(SprintPolicy::class)]
class Sprint extends Model
{
    use HasFactory;

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function sprintIssues(): HasMany
    {
        return $this->hasMany(SprintIssue::class);
    }

    public function activeSprintIssues(): HasMany
    {
        return $this->sprintIssues()->whereNull('removed_at');
    }

    public function snapshot(): HasOne
    {
        return $this->hasOne(SprintSnapshot::class);
    }

    protected static function newFactory(): SprintFactory
    {
        return SprintFactory::new();
    }
}
