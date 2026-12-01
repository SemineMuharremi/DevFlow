<?php

namespace App\Modules\Collaboration\Models;

use App\Models\User;
use App\Modules\Collaboration\Policies\CommentPolicy;
use App\Support\Tenancy\BelongsToOrganization;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['organization_id', 'commentable_type', 'commentable_id', 'parent_comment_id', 'author_id', 'body'])]
#[UsePolicy(CommentPolicy::class)]
class Comment extends Model
{
    use BelongsToOrganization, HasFactory, SoftDeletes;

    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Comment::class, 'parent_comment_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(Comment::class, 'parent_comment_id');
    }

    public function mentions(): HasMany
    {
        return $this->hasMany(Mention::class);
    }

    protected static function newFactory(): CommentFactory
    {
        return CommentFactory::new();
    }
}
