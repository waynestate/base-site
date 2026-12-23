<?php

/*
* Status: Private
* Description: Article Template
* Default: false
*/

namespace App\Http\Controllers;

use Contracts\Repositories\ArticleRepositoryContract;
use Contracts\Repositories\TopicRepositoryContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\View\View;

class ArticleController extends Controller
{
    protected $article;
    protected $topic;

    /**
     * Construct the controller.
     */
    public function __construct(ArticleRepositoryContract $article, TopicRepositoryContract $topic)
    {
        $this->article = $article;
        $this->topic = $topic;
    }

    /**
     * Display the articles.
     *
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    public function index(Request $request): View
    {
        $slug = $request->route('slug');
        $slug = is_string($slug) ? $slug : null;

        $raw_page = $request->query('page');
        $page = is_scalar($raw_page) && preg_match('/^\d+$/', (string) $raw_page) ? (int) $raw_page : null;

        $topics = $this->topic->listing($request->data['base']['site']['news']['application_id'], $request->data['base']['site']['subsite-folder']);

        if (! empty($topics['topics']['data'])) {
            $topics['topics']['data'] = $this->topic->setSelected($topics['topics']['data'], $slug);

            $selected_topic = collect($topics['topics']['data'])->firstWhere('selected', true);
        }

        if (! empty($slug) && empty($selected_topic['selected'])) {
            abort(404);
        }

        $articles = $this->article->listing($request->data['base']['site']['news']['application_id'], 25, $page, ! empty($selected_topic['topic_id']) ? $selected_topic['topic_id'] : null);

        // 404 if no articles are found and we are trying to page which doesn't exist
        if (
            $page > 0 &&
            empty($articles['articles']['data'])
        ) {
            abort(404);
        }

        if (! empty($articles['articles']['meta'])) {
            $articles['articles']['meta'] = $this->article->setPaging($articles['articles']['meta'], $page);
        }

        // Force the menu to be shown if categories are found
        if (! empty($topics['topics']['data'])) {
            $request->data['base']['show_site_menu'] = true;

            if (config('base.top_menu_enabled') == true) {
                $request->data['base']['site_menu'] = null;
                $request->data['base']['site_menu_output'] = null;
            }
        }

        return view('articles', merge($request->data, $articles, $topics));
    }

    /**
     * Display the individual article.
     *
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    public function show(Request $request): View|Redirector|RedirectResponse
    {
        if (empty($request->data['base']['site']['news']['application_id'])) {
            abort(404);
        }

        $id = $request->route('id');

        if (! is_scalar($id) || ! preg_match('/^\d+$/', (string) $id)) {
            abort(404);
        }

        $preview = $request->boolean('preview') ? true : null;

        $article = $this->article->find($id, $request->data['base']['site']['news']['application_id'], $preview);

        if (empty($article['article']['data'])) {
            if ($preview) {
                return redirect($request->server->get('REDIRECT_URL'));
            }

            abort(404);
        }

        if (! empty($article['article']['data']['link'])) {
            $linkURL = parse_url($article['article']['data']['link']);

            if (! empty($linkURL['host'])) {
                $isSelfRedirect = strcasecmp($linkURL['host'], $request->getHost()) === 0
                    && trim((string) ($linkURL['path'] ?? ''), '/') === trim($request->getPathInfo(), '/');

                if (! $isSelfRedirect) {
                    return redirect($article['article']['data']['link']);
                }
            }
        }

        $request->data['base']['page']['title'] = $article['article']['data']['title'];
        $request->data['base']['page']['description'] = $article['article']['data']['meta_description'];
        $request->data['base']['page']['canonical'] = $this->article->getCanonicalUrl($article['article']['data'], $request->data['base']);

        if (!empty($article['article']['data']['hero_image']['url'])) {
            $request->data['base']['hero']['data'] = [[
                'relative_url' => $article['article']['data']['hero_image']['url'],
                'filename_alt_text' => $article['article']['data']['hero_image']['alt_text'],
            ]];

            if (empty($request->data['base']['hero']['component']['heroPlacement'])) {
                $request->data['base']['hero']['component']['heroPlacement'] = config('base.hero_placement');
            }
        }

        $image = $this->article->getSocialImage($article['article']['data']);

        $request->data['base']['meta']['image'] = $image['url'];
        $request->data['base']['meta']['image_alt'] = $image['alt_text'];

        $topics = $this->topic->listing($request->data['base']['site']['news']['application_id'], $request->data['base']['site']['subsite-folder']);

        if (! empty($topics['topics']['data'])) {
            $slug = $request->route('slug');
            $topics['topics']['data'] = $this->topic->setSelected($topics['topics']['data'], is_string($slug) ? $slug : null);

            $selected_topic = collect($topics['topics']['data'])->firstWhere('selected', true);
        }

        // Force the menu to be shown if categories are found
        if (! empty($topics['topics']['data'])) {
            $request->data['base']['show_site_menu'] = true;

            if (config('base.top_menu_enabled') == true) {
                $request->data['base']['site_menu'] = null;
                $request->data['base']['site_menu_output'] = null;
            }
        }

        return view('article', merge($request->data, $article, $topics));
    }
}
