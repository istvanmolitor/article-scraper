<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Person;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

#[Signature('scraper:extract-people
    {--limit=50 : Max cikk ebben a futásban}
    {--since= : Dátum, amitől újra kell feldolgozni az NLP elemzés ideje alapján, a már feldolgozottakat is beleértve}
    {--all : Az egész adathalmazt újrafeldolgozza, a people_extracted_at mezőtől függetlenül}')]
#[Description('Az NLP elemzésből kiolvassa a cikkekben szereplő személyeket, és a people/article_person táblákba menti.')]
class ExtractScraperPeopleCommand extends Command
{
    private const string ENTITY_LABEL = 'PER';

    /**
     * Execute the console command.
     */
    public function handle(): int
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

        $query = Article::query()->whereNotNull('nlp_analysis');

        if ($since !== null) {
            $query->where('analyzed_at', '>=', $since);
        } elseif (! $this->option('all')) {
            $query->whereNull('people_extracted_at');
        }

        $articles = $query->orderBy('id')->limit($limit)->get();

        $articlesWithPeople = 0;
        $createdPeople = 0;
        $linkedPeople = 0;

        $bar = $this->output->createProgressBar($articles->count());
        $bar->start();

        foreach ($articles as $article) {
            /** @var list<array<string, mixed>> $entities */
            $entities = $article->nlp_analysis['entities'] ?? [];

            $names = collect($entities)
                ->filter(fn (array $entity) => ($entity['label'] ?? null) === self::ENTITY_LABEL)
                ->pluck('text')
                ->map(fn ($name) => trim((string) $name))
                ->filter()
                ->filter(fn (string $name) => count(preg_split('/\s+/', $name) ?: []) >= 2)
                ->unique();

            $personIds = $names->map(function (string $name) use (&$createdPeople) {
                $person = Person::query()->firstOrCreate(['name' => $name]);

                if ($person->wasRecentlyCreated) {
                    $createdPeople++;
                }

                return $person->id;
            });

            if ($personIds->isNotEmpty()) {
                $article->people()->syncWithoutDetaching($personIds);
                $articlesWithPeople++;
                $linkedPeople += $personIds->count();
            }

            $article->update(['people_extracted_at' => now()]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->twoColumnDetail('Feldolgozott cikkek', (string) $articles->count());
        $this->components->twoColumnDetail('Személyt tartalmazó cikkek', (string) $articlesWithPeople);
        $this->components->twoColumnDetail('Új személyek', (string) $createdPeople);
        $this->components->twoColumnDetail('Cikk–személy kapcsolatok', (string) $linkedPeople);

        return self::SUCCESS;
    }
}
