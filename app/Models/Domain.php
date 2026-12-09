<?php

namespace App\Models;

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use Database\Factories\DomainFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $base_url
 * @property string $host
 * @property bool $is_active
 * @property bool $fetch_robots_txt
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'base_url', 'is_active', 'fetch_robots_txt'])]
class Domain extends Model
{
    /** @use HasFactory<DomainFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'fetch_robots_txt' => 'boolean',
        ];
    }

    /**
     * Seed the pending robots.txt link for this domain, if enabled and missing.
     */
    public function ensureRobotsTxtLink(): void
    {
        if (! $this->is_active || ! $this->fetch_robots_txt) {
            return;
        }

        $url = rtrim($this->base_url, '/').'/robots.txt';

        Link::query()->firstOrCreate(
            ['domain_id' => $this->id, 'url_hash' => hash('sha256', $url)],
            [
                'type' => LinkType::RobotsTxt,
                'url' => $url,
                'status' => LinkStatus::Pending,
            ],
        );
    }

    /**
     * @return HasMany<Link, $this>
     */
    public function links(): HasMany
    {
        return $this->hasMany(Link::class);
    }

    /**
     * @return HasManyThrough<Article, Link, $this>
     */
    public function articles(): HasManyThrough
    {
        return $this->hasManyThrough(Article::class, Link::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Domain $domain): void {
            $domain->host = (string) parse_url($domain->base_url, PHP_URL_HOST);
        });

        static::saved(function (Domain $domain): void {
            $domain->ensureRobotsTxtLink();
        });
    }
}
