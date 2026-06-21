<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\MediaUrl;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ArticleController extends Controller
{
    public function index(): Response
    {
        $locale = App::currentLocale();

        $articles = Article::query()
            ->published()
            ->latest()
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $this->translation($article, 'title', $locale),
                'excerpt' => Str::limit($this->translation($article, 'content', $locale), 180),
                'image' => MediaUrl::resolve($article->image),
                'created_at' => $article->created_at?->format('d.m.Y'),
                'url' => '/articles/'.$article->id,
            ])
            ->all();

        return Inertia::render('Articles/Index', [
            'articles' => $articles,
        ]);
    }

    public function show(Article $article): Response
    {
        abort_unless($article->is_published, 404);

        $locale = App::currentLocale();

        return Inertia::render('Articles/Show', [
            'article' => [
                'id' => $article->id,
                'title' => $this->translation($article, 'title', $locale),
                'content' => $this->translation($article, 'content', $locale),
                'image' => MediaUrl::resolve($article->image),
                'created_at' => $article->created_at?->format('d.m.Y'),
            ],
        ]);
    }

    private function translation(Article $article, string $attribute, string $locale): string
    {
        $value = $article->getTranslation($attribute, $locale);

        return $value !== '' ? $value : $article->getTranslation($attribute, 'az');
    }
}
