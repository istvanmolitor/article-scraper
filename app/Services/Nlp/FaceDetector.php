<?php

namespace App\Services\Nlp;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FaceDetector
{
    /**
     * Detect faces in the given image bytes and return the cropped face
     * images (JPEG-encoded bytes), one per detected face.
     *
     * @return array<int, string>
     */
    public function detect(string $imageBytes): array
    {
        $response = Http::timeout(30)->post(
            rtrim((string) config('services.nlp.base_url'), '/').'/v1/detect-faces',
            ['image_base64' => base64_encode($imageBytes)],
        );

        if (! $response->successful()) {
            throw new RuntimeException("Arcfelismerés sikertelen: HTTP {$response->status()}");
        }

        $data = $response->json();

        return array_map(
            static fn (array $face): string => base64_decode((string) $face['image_base64']),
            $data['faces'] ?? [],
        );
    }
}
