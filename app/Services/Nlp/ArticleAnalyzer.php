<?php

namespace App\Services\Nlp;

use App\Models\Article;
use Illuminate\Support\Facades\Http;
use Throwable;

class ArticleAnalyzer
{
    public function process(Article $article): void
    {
        try {
            $response = Http::timeout(30)->post(
                rtrim((string) config('services.nlp.base_url'), '/').'/v1/analyze',
                [
                    'article_id' => $article->id,
                    'text' => $article->title."\n\n".$article->content,
                ],
            );
        } catch (Throwable $e) {
            report($e);

            return;
        }

        if (! $response->successful()) {
            return;
        }

        $data = $response->json();

        $article->update([
            'language' => $data['language'] ?? null,
            'nlp_analysis' => $data['analysis'] ?? null,
            'analyzed_at' => now(),
        ]);
    }
}
