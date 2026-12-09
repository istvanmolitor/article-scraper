<?php

namespace App\Models;

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use Database\Factories\LinkFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $domain_id
 * @property int|null $parent_link_id
 * @property LinkType $type
 * @property string $url
 * @property string $url_hash
 * @property LinkStatus $status
 * @property string|null $html_path
 * @property int|null $http_status
 * @property int $attempts
 * @property string|null $error
 * @property Carbon|null $downloaded_at
 * @property Carbon|null $parsed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['domain_id', 'parent_link_id', 'type', 'url', 'url_hash', 'status', 'html_path', 'http_status', 'attempts', 'error', 'downloaded_at', 'parsed_at'])]
class Link extends Model
{
    /** @use HasFactory<LinkFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LinkType::class,
            'status' => LinkStatus::class,
            'downloaded_at' => 'datetime',
            'parsed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Domain, $this>
     */
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    /**
     * @return BelongsTo<Link, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Link::class, 'parent_link_id');
    }

    /**
     * @return HasMany<Link, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Link::class, 'parent_link_id');
    }

    /**
     * @return HasOne<Article, $this>
     */
    public function article(): HasOne
    {
        return $this->hasOne(Article::class);
    }

    /**
     * @param  Builder<Link>  $query
     * @return Builder<Link>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', LinkStatus::Pending);
    }
}
