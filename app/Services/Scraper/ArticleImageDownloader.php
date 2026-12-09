<?php

namespace App\Services\Scraper;

use App\Models\ArticleImage;
use App\Models\Face;
use App\Services\Nlp\FaceDetector;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ArticleImageDownloader
{
    public function __construct(
        private readonly ImageStoragePathBuilder $pathBuilder,
        private readonly FaceStoragePathBuilder $facePathBuilder,
        private readonly FaceDetector $faceDetector,
    ) {}

    public function download(ArticleImage $image): void
    {
        try {
            $response = Http::timeout(15)->get($image->url);
        } catch (Throwable $e) {
            report($e);

            return;
        }

        if (! $response->successful()) {
            return;
        }

        $domain = $image->article->link->domain;
        $urlHash = hash('sha256', $image->url);
        $extension = $this->extensionFromContentType($response->header('Content-Type'));

        $path = $this->pathBuilder->build($domain, $urlHash, $extension);
        Storage::disk('images')->put($path, $response->body());

        $hasFace = null;

        try {
            $faces = $this->faceDetector->detect($response->body());
            $hasFace = $faces !== [];

            foreach ($faces as $index => $faceBytes) {
                $facePath = $this->facePathBuilder->build($domain, $urlHash, $index);
                Storage::disk('faces')->put($facePath, $faceBytes);

                Face::create([
                    'article_image_id' => $image->id,
                    'path' => $facePath,
                ]);
            }
        } catch (Throwable $e) {
            report($e);
        }

        $image->update([
            'path' => $path,
            'has_face' => $hasFace,
        ]);
    }

    private function extensionFromContentType(?string $contentType): string
    {
        return match (true) {
            $contentType === null => 'jpg',
            str_contains($contentType, 'png') => 'png',
            str_contains($contentType, 'gif') => 'gif',
            str_contains($contentType, 'webp') => 'webp',
            default => 'jpg',
        };
    }
}
