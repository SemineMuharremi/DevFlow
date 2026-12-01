<?php

namespace App\Modules\Issues\Models;

use App\Models\User;
use App\Modules\Issues\Policies\IssuePolicy;
use App\Modules\Projects\Models\Project;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\IssueFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'organization_id', 'project_id', 'parent_issue_id', 'number', 'title', 'description',
    'type', 'status_id', 'priority_id', 'assignee_id', 'reporter_id', 'due_date', 'estimate_points',
])]
#[UsePolicy(IssuePolicy::class)]
class Issue extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    protected $casts = [
        'due_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'parent_issue_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Issue::class, 'parent_issue_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(IssueStatus::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(IssuePriority::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class, 'issue_labels');
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(IssueDependency::class, 'issue_id');
    }

    public function dependents(): HasMany
    {
        return $this->hasMany(IssueDependency::class, 'depends_on_issue_id');
    }

    public function code(): string
    {
        return "{$this->project->key}-{$this->number}";
    }

    protected static function newFactory(): IssueFactory
    {
        return IssueFactory::new();
    }
}
