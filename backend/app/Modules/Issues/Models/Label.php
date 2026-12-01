<?php

namespace App\Modules\Issues\Models;

use App\Modules\Issues\Policies\LabelPolicy;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\LabelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['organization_id', 'name', 'color'])]
#[UsePolicy(LabelPolicy::class)]
class Label extends Model
{
    use BelongsToOrganization, HasFactory;

    protected static function newFactory(): LabelFactory
    {
        return LabelFactory::new();
    }
}
