<?php

namespace App\Http\Controllers\Scraper;

use App\Http\Controllers\Controller;
use App\Models\Face;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FaceController extends Controller
{
    /**
     * Sortable columns, keyed by the public sort key accepted in the request.
     */
    private const SORTABLE = ['created_at'];

    /**
     * Display a sortable, paginated listing of the detected faces.
     */
    public function index(Request $request): Response
    {
        $sort = $request->string('sort', 'created_at')->toString();
        $sort = in_array($sort, self::SORTABLE, true) ? $sort : 'created_at';

        $direction = $request->string('direction', 'desc')->toString();
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        $faces = Face::query()
            ->with('articleImage.article')
            ->orderBy($sort, $direction)
            ->paginate(24)
            ->withQueryString();

        return Inertia::render('faces/Index', [
            'faces' => $faces,
            'filters' => [
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    /**
     * Stream the cropped face image from the private "faces" disk.
     */
    public function image(Face $face): StreamedResponse
    {
        return Storage::disk('faces')->response($face->path);
    }
}
