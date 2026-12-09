<?php

namespace App\Services\Scraper\ArticleParsing;

use Illuminate\Support\Carbon;

readonly class ParsedArticle
{
    /**
     * @param  array<int, string>  $imageUrls
     */
    public function __construct(
        public string $title,
        public string $content,
        public ?string $excerpt = null,
        public ?string $author = null,
        public ?string $imageUrl = null,
        public ?Carbon $publishedAt = null,
        public array $imageUrls = [],
    ) {}
}
