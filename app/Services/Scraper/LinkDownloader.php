<?php

namespace App\Services\Scraper;

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Link;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LinkDownloader
{
    public function __construct(
        private readonly RobotsTxtParser $robotsTxtParser,
        private readonly SitemapParser $sitemapParser,
        private readonly HtmlSanitizer $htmlSanitizer,
        private readonly ArticleStoragePathBuilder $pathBuilder,
    ) {}

    public function process(Link $link, int $maxAttempts): void
    {
        try {
            $response = Http::timeout(15)->get($link->url);
        } catch (Throwable $e) {
            $this->recordFailure($link, $maxAttempts, null, $e->getMessage());

            return;
        }

        if (! $response->successful()) {
            $this->recordFailure($link, $maxAttempts, $response->status(), "HTTP {$response->status()}");

            return;
        }

        match ($link->type) {
            LinkType::RobotsTxt => $this->processRobotsTxt($link, $response),
            LinkType::Sitemap => $this->processSitemap($link, $response),
            LinkType::Article => $this->processArticle($link, $response),
        };
    }

    private function processRobotsTxt(Link $link, Response $response): void
    {
        $urls = $this->robotsTxtParser->extractSitemapUrls($response->body());

        $this->insertChildren($link, LinkType::Sitemap, $urls);

        $this->markDownloaded($link, $response->status());
    }

    private function processSitemap(Link $link, Response $response): void
    {
        $result = $this->sitemapParser->parse($response->body());

        $childType = $result->type === 'index' ? LinkType::Sitemap : LinkType::Article;

        $this->insertChildren($link, $childType, $result->urls);

        $this->markDownloaded($link, $response->status());
    }

    private function processArticle(Link $link, Response $response): void
    {
        $html = $this->htmlSanitizer->stripScripts($response->body());

        $path = $this->pathBuilder->build($link->domain, $link->url_hash);

        Storage::disk('articles')->put($path, $html);

        $link->update([
            'html_path' => $path,
            'status' => LinkStatus::Downloaded,
            'downloaded_at' => now(),
            'http_status' => $response->status(),
        ]);
    }

    /**
     * @param  array<int, string>  $urls
     */
    private function insertChildren(Link $parent, LinkType $type, array $urls): void
    {
        $rows = array_map(fn (string $url): array => [
            'domain_id' => $parent->domain_id,
            'parent_link_id' => $parent->id,
            'type' => $type->value,
            'url' => $url,
            'url_hash' => hash('sha256', $url),
            'status' => LinkStatus::Pending->value,
            'attempts' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ], $urls);

        foreach (array_chunk($rows, 500) as $chunk) {
            Link::query()->insertOrIgnore($chunk);
        }
    }

    private function markDownloaded(Link $link, int $httpStatus): void
    {
        $link->update([
            'status' => LinkStatus::Downloaded,
            'downloaded_at' => now(),
            'http_status' => $httpStatus,
        ]);
    }

    private function recordFailure(Link $link, int $maxAttempts, ?int $httpStatus, string $error): void
    {
        $attempts = $link->attempts + 1;

        $link->update([
            'attempts' => $attempts,
            'status' => $attempts >= $maxAttempts ? LinkStatus::Failed : LinkStatus::Pending,
            'http_status' => $httpStatus,
            'error' => $error,
        ]);
    }
}
