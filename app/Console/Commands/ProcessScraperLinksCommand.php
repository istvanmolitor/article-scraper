<?php

namespace App\Console\Commands;

use App\Enums\LinkStatus;
use App\Enums\LinkType;
use App\Models\Domain;
use App\Models\Link;
use App\Services\Scraper\LinkDownloader;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('scraper:process-links {--limit=50 : Max link ebben a futásban} {--max-attempts=3 : Ennyi sikertelen kísérlet után a link failed lesz}')]
#[Description('Feldolgozza a várakozó linkeket: robots.txt -> sitemap -> cikk HTML letöltés.')]
class ProcessScraperLinksCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(LinkDownloader $downloader): int
    {
        $limit = (int) $this->option('limit');
        $maxAttempts = (int) $this->option('max-attempts');

        $this->seedRobotsTxtLinks();

        $links = Link::query()
            ->with('domain')
            ->where(function ($query) use ($maxAttempts) {
                $query->where('status', LinkStatus::Pending)
                    ->orWhere(function ($query) use ($maxAttempts) {
                        $query->where('status', LinkStatus::Failed)
                            ->where('attempts', '<', $maxAttempts);
                    });
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $downloaded = 0;
        $failures = [];

        foreach ($links as $link) {
            try {
                $downloader->process($link, $maxAttempts);
            } catch (\Throwable $e) {
                report($e);
                $failures[] = "#{$link->id} {$link->url}: {$e->getMessage()}";

                continue;
            }

            if ($link->status === LinkStatus::Downloaded) {
                $downloaded++;
            } elseif ($link->status === LinkStatus::Failed) {
                $failures[] = "#{$link->id} {$link->url}: {$link->error}";
            }
        }

        $this->components->twoColumnDetail('Feldolgozott linkek', (string) $links->count());
        $this->components->twoColumnDetail('Letöltve', (string) $downloaded);
        $this->components->twoColumnDetail('Sikertelen', (string) count($failures));
        $this->components->twoColumnDetail('Hátralévő várakozó', (string) Link::query()->pending()->count());

        if ($failures !== []) {
            $this->components->bulletList($failures);
        }

        return self::SUCCESS;
    }

    private function seedRobotsTxtLinks(): void
    {
        Domain::query()
            ->where('is_active', true)
            ->whereDoesntHave('links', fn ($query) => $query->where('type', LinkType::RobotsTxt))
            ->each(function (Domain $domain) {
                $url = rtrim($domain->base_url, '/').'/robots.txt';

                Link::query()->firstOrCreate(
                    ['domain_id' => $domain->id, 'url_hash' => hash('sha256', $url)],
                    [
                        'type' => LinkType::RobotsTxt,
                        'url' => $url,
                        'status' => LinkStatus::Pending,
                    ],
                );
            });
    }
}
