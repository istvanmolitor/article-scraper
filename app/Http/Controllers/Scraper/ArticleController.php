<?php

namespace App\Http\Controllers\Scraper;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    /**
     * Sortable columns, keyed by the public sort key accepted in the request.
     */
    private const SORTABLE = ['title', 'author', 'published_at', 'created_at'];

    /**
     * Display a searchable, sortable, paginated listing of the articles.
     */
    public function index(Request $request): Response
    {
        $sort = $request->string('sort', 'published_at')->toString();
        $sort = in_array($sort, self::SORTABLE, true) ? $sort : 'published_at';

        $direction = $request->string('direction', 'desc')->toString();
        $direction = $direction === 'asc' ? 'asc' : 'desc';

        $articles = Article::query()
            ->with('link.domain')
            ->when($request->string('search')->toString(), function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('author', 'like', "%{$search}%");
                });
            })
            ->orderBy($sort, $direction)
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('articles/Index', [
            'articles' => $articles,
            'filters' => [
                'search' => $request->string('search')->toString() ?: null,
                'sort' => $sort,
                'direction' => $direction,
            ],
        ]);
    }

    /**
     * Display the given article.
     */
    public function show(Article $article): Response
    {
        $article->load('link.domain', 'images');

        return Inertia::render('articles/Show', [
            'article' => $article,
        ]);
    }
}
