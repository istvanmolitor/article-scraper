<?php

namespace App\Models;

use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $link_id
 * @property string $title
 * @property string|null $excerpt
 * @property string $content
 * @property string|null $author
 * @property string|null $image_url
 * @property Carbon|null $published_at
 * @property string|null $language
 * @property array<string, mixed>|null $nlp_analysis
 * @property Carbon|null $analyzed_at
 * @property Carbon|null $people_extracted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['link_id', 'title', 'excerpt', 'content', 'author', 'image_url', 'published_at', 'language', 'nlp_analysis', 'analyzed_at', 'people_extracted_at'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'nlp_analysis' => 'array',
            'analyzed_at' => 'datetime',
            'people_extracted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Link, $this>
     */
    public function link(): BelongsTo
    {
        return $this->belongsTo(Link::class);
    }

    /**
     * @return BelongsToMany<Person, $this>
     */
    public function people(): BelongsToMany
    {
        return $this->belongsToMany(Person::class)->withTimestamps();
    }

    /**
     * @return HasMany<ArticleImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ArticleImage::class)->orderBy('position');
    }
}
