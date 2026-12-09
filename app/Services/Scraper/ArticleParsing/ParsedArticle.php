<?php

namespace App\Services\Scraper\ArticleParsing;

use Illuminate\Support\Carbon;

readonly class ParsedArticle
{
    public function __construct(
        public string $title,
        public string $content,
        public ?string $excerpt = null,
        public ?string $author = null,
        public ?string $imageUrl = null,
        public ?Carbon $publishedAt = null,
    ) {}
}
