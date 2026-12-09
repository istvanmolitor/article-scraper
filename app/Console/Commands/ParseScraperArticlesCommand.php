<?php

namespace App\Console\Commands;

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Article;
use App\Models\Link;
use App\Services\Scraper\ArticleParsing\ArticleParserResolver;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Throwable;

#[Signature('scraper:parse-articles
    {--limit=50 : Max link ebben a futásban}
    {--since= : Dátum, amitől újra kell számolni a letöltés ideje alapján, a már feldolgozottakat is beleértve}
    {--all : Az egész adathalmazt újraszámolja, a parsed_at mezőtől függetlenül}')]
#[Description('Letöltött cikk HTML-eket egységes DTO-ra alakít domain-specifikus parserekkel, és elmenti az articles táblába.')]
class ParseScraperArticlesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ArticleParserResolver $resolver): int
    {
        $limit = (int) $this->option('limit');

        $since = null;

        if (is_string($sinceOption = $this->option('since'))) {
            try {
                $since = Carbon::parse($sinceOption);
            } catch (Throwable) {
                $this->components->error("Érvénytelen --since dátum: {$sinceOption}");

                return self::FAILURE;
            }
        }

        $query = Link::query()
            ->with('domain')
            ->where('type', LinkType::Article)
            ->where('status', LinkStatus::Downloaded);

        if ($since !== null) {
            $query->where('downloaded_at', '>=', $since);
        } elseif (! $this->option('all')) {
            $query->whereNull('parsed_at');
        }

        $links = $query->orderBy('id')->limit($limit)->get();

        $parsedCount = 0;
        $skipped = [];

        $bar = $this->output->createProgressBar($links->count());
        $bar->start();

        foreach ($links as $link) {
            $html = $link->html_path !== null ? Storage::disk('articles')->get($link->html_path) : null;

            if ($html === null) {
                $skipped[] = "#{$link->id} {$link->url}: hiányzó HTML fájl";
            } else {
                $article = $resolver->resolve($link->domain)->parse($html, $link->url);

                if ($article === null) {
                    $skipped[] = "#{$link->id} {$link->url}: nem ismerhető fel cikként";
                } else {
                    $articleModel = Article::query()->updateOrCreate(
                        ['link_id' => $link->id],
                        [
                            'title' => $article->title,
                            'excerpt' => $article->excerpt,
                            'content' => $article->content,
                            'author' => $article->author,
                            'image_url' => $article->imageUrl,
                            'published_at' => $article->publishedAt,
                        ],
                    );

                    $articleModel->images()->delete();

                    $articleModel->images()->createMany(array_map(
                        fn (string $imageUrl, int $position) => ['url' => $imageUrl, 'position' => $position],
                        $article->imageUrls,
                        array_keys($article->imageUrls),
                    ));

                    $parsedCount++;
                }
            }

            $link->update(['parsed_at' => now()]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->twoColumnDetail('Feldolgozott linkek', (string) $links->count());
        $this->components->twoColumnDetail('Cikké alakítva', (string) $parsedCount);
        $this->components->twoColumnDetail('Kihagyva', (string) count($skipped));

        if ($skipped !== []) {
            $this->components->bulletList($skipped);
        }

        return self::SUCCESS;
    }
}
