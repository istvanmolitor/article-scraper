<?php

namespace App\Console\Commands;

use App\Models\ArticleImage;
use App\Services\Scraper\ArticleImageDownloader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

#[Signature('scraper:download-images
    {--limit=50 : Max kép ebben a futásban}
    {--since= : Dátum, amitől újra le kell tölteni a képeket a módosításuk alapján, a már letöltötteket is beleértve}
    {--all : Az egész adathalmazt újra letölti, a path mezőtől függetlenül}')]
#[Description('Cikkekhez tartozó képeket letölti, tárolja, és arcfelismerést futtat rajtuk.')]
class DownloadScraperImagesCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ArticleImageDownloader $downloader): int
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

        $query = ArticleImage::query()->with(['article.link.domain']);

        if ($since !== null) {
            $query->where('updated_at', '>=', $since);
        } elseif (! $this->option('all')) {
            $query->whereNull('path');
        }

        $images = $query->orderBy('id')->limit($limit)->get();

        $downloadedCount = 0;
        $faceCount = 0;
        $failures = [];

        $bar = $this->output->createProgressBar($images->count());
        $bar->start();

        foreach ($images as $image) {
            $downloader->download($image);

            if ($image->path === null) {
                $failures[] = "#{$image->id}: nem sikerült letölteni a képet";
            } else {
                $downloadedCount++;

                if ($image->has_face) {
                    $faceCount++;
                }
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        $this->components->twoColumnDetail('Feldolgozott képek', (string) $images->count());
        $this->components->twoColumnDetail('Letöltve', (string) $downloadedCount);
        $this->components->twoColumnDetail('Arcot tartalmaz', (string) $faceCount);
        $this->components->twoColumnDetail('Sikertelen', (string) count($failures));

        if ($failures !== []) {
            $this->components->bulletList($failures);
        }

        return self::SUCCESS;
    }
}
