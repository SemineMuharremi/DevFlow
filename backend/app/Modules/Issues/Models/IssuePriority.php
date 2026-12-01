<?php

namespace App\Modules\Issues\Models;

use App\Modules\Issues\Policies\IssuePriorityPolicy;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\IssuePriorityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['organization_id', 'name', 'level'])]
#[UsePolicy(IssuePriorityPolicy::class)]
class IssuePriority extends Model
{
    use BelongsToOrganization, HasFactory;

    protected static function newFactory(): IssuePriorityFactory
    {
        return IssuePriorityFactory::new();
    }
}
