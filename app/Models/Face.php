<?php

namespace App\Models;

use Database\Factories\FaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $article_image_id
 * @property string $path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['article_image_id', 'path'])]
class Face extends Model
{
    /** @use HasFactory<FaceFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<ArticleImage, $this>
     */
    public function articleImage(): BelongsTo
    {
        return $this->belongsTo(ArticleImage::class);
    }
}
