<?php

namespace App\Modules\Ai\Models;

use App\Modules\Ai\Policies\AiRequestPolicy;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\AiRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['organization_id', 'user_id', 'feature', 'provider', 'input_context', 'output', 'status', 'error', 'latency_ms'])]
#[UsePolicy(AiRequestPolicy::class)]
class AiRequest extends Model
{
    use BelongsToOrganization, HasFactory;

    public $timestamps = false;

    protected $casts = [
        'input_context' => 'array',
        'output' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function newFactory(): AiRequestFactory
    {
        return AiRequestFactory::new();
    }
}
