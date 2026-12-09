<?php

namespace App\Console\Commands;

use App\Enums\SupportedNlpLanguage;
use App\Models\Article;
use App\Services\Nlp\ArticleAnalyzer;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

#[Signature('scraper:analyze-articles
    {--limit=50 : Max cikk ebben a futásban}
    {--since= : Dátum, amitől újra kell elemezni a cikk módosítása alapján, a már elemzetteket is beleértve}
    {--all : Az egész adathalmazt újraelemzi, az analyzed_at mezőtől függetlenül}')]
#[Description('Cikkek szövegét elküldi az NLP szolgáltatásnak nyelvfelismerésre és (magyar nyelv esetén) kulcsszó-/entitáskinyerésre.')]
class AnalyzeScraperArticlesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ArticleAnalyzer $analyzer): int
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

        $query = Article::query();

        if ($since !== null) {
            $query->where('updated_at', '>=', $since);
        } elseif (! $this->option('all')) {
            $query->whereNull('analyzed_at');
        }

        $articles = $query->orderBy('id')->limit($limit)->get();

        $analyzedCount = 0;
        $hungarianCount = 0;
        $otherLanguageCount = 0;
        $failures = [];

        $bar = $this->output->createProgressBar($articles->count());
        $bar->start();

        foreach ($articles as $article) {
            $analyzer->process($article);

            if ($article->analyzed_at === null) {
                $failures[] = "#{$article->id} {$article->title}: nem sikerült elérni az NLP szolgáltatást";
            } else {
                $analyzedCount++;

                if ($article->language === SupportedNlpLanguage::Hungarian->value) {
                    $hungarianCount++;
                } else {
                    $otherLanguageCount++;
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->twoColumnDetail('Elemzett cikkek', (string) $articles->count());
        $this->components->twoColumnDetail('Sikeresen elemezve', (string) $analyzedCount);
        $this->components->twoColumnDetail('Magyar nyelvű', (string) $hungarianCount);
        $this->components->twoColumnDetail('Egyéb nyelv', (string) $otherLanguageCount);
        $this->components->twoColumnDetail('Sikertelen', (string) count($failures));

        if ($failures !== []) {
            $this->components->bulletList($failures);
        }

        return self::SUCCESS;
    }
}
