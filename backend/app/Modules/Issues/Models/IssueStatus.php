<?php

namespace App\Modules\Issues\Models;

use App\Modules\Issues\Policies\IssueStatusPolicy;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\IssueStatusFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['organization_id', 'name', 'category', 'position'])]
#[UsePolicy(IssueStatusPolicy::class)]
class IssueStatus extends Model
{
    use BelongsToOrganization, HasFactory;

    protected static function newFactory(): IssueStatusFactory
    {
        return IssueStatusFactory::new();
    }
}
