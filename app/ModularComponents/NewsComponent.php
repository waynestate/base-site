<?php

namespace App\ModularComponents;

use Contracts\Repositories\ArticleRepositoryContract;

class NewsComponent implements ModularComponent
{
    public function __construct(
        protected ArticleRepositoryContract $article
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function resolve(string $name, array $component, array $base): array
    {
        $component['id'] = $component['news_id'] ?? $component['id'] ?? $base['site']['news']['application_id'];
        $limit = $component['limit'] ?? 4;
        $component['news_route'] = $component['news_route'] ?? config('base.news_listing_route');

        if (!empty($component['featured']) && $component['featured'] === true) {
            $articles = $this->article->listing($component['id'], 50, 1, $component['topics'] ?? []);
            $articles['articles']['data'] = collect($articles['articles']['data'])->filter(function ($article) {
                return !empty($article['featured']['featured']) && $article['featured']['featured'] === 1;
            })->take($limit)->toArray();
        } else {
            $articles = $this->article->listing($component['id'], $limit, 1, $component['topics'] ?? []);
        }

        if (!array_key_exists('heading', $component)) {
            $component['heading'] = 'News';
        }

        return [
            'data' => $articles['articles']['data'] ?? [],
            'component' => $component,
            'meta' => $articles['articles']['meta'] ?? [],
        ];
    }
}
