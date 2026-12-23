<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class Data
{
    protected string $prefix = 'App';

    /**
     * Set a global data array to the request object containing page information
     */
    public function handle(Request $request, Closure $next): ?Response
    {
        if (using_local_content()) {
            $this->prefix = 'App';
        } elseif (using_styleguide()) {
            $this->prefix = 'Styleguide';

            if (is_numeric($request->query('seed'))) {
                fake()->seed((int) $request->query('seed'));
            }
        }

        // Set the matched route parameters to global data
        $data['parameters'] = $request->route() !== null ? $request->route()->parameters : [];

        // If no path was matched from the route parameters, get the path from the request
        if (empty($data['parameters']['path'])) {
            $data['parameters']['path'] = $this->getPathFromRequest($request);
        }

        if (str_contains($data['parameters']['path'], '.')) {
            return abort(404);
        }

        // Fast 404 validation on dynamic routes before loading page, menus, or promos
        if (using_local_content()) {
            $this->validateDynamicRoute($request, $data['parameters']);
        }


        // Set the current url
        $data['server']['url'] = $request->url();
        $data['server']['url_with_query'] = $request->fullUrl();
        $data['server']['path'] = $request->path();
        $data['server']['path_with_query'] = $request->server->get('REQUEST_URI');

        // Get the page data
        $page = app($this->getPrefix().'\Repositories\PageRepository')->getRequestData($data);

        // If the page is a redirect then return that response
        if ($page instanceof \Illuminate\Http\RedirectResponse) {
            return $page;
        }

        // Overrides for meta information
        $pageConfig = $this->getPageConfig($page['data'] ?? []);
        $siteId = $page['site']['id'] ?? null;

        $data['meta']['image'] = $this->getFirstValue(
            $pageConfig['metaImage'] ?? null,
            $page['data']['meta_image'] ?? null,
            config('base.global.sites.'.$siteId.'.meta_image'),
        );
        $data['meta']['image_alt'] = $this->getFirstValue(
            $pageConfig['metaImageAlt'] ?? null,
            $page['data']['meta_image_alt'] ?? null,
            config('base.global.sites.'.$siteId.'.meta_image_alt'),
        );

        $data['meta']['json_ld'] = '';
        if (! empty($page['data']['meta-json-ld'])) {
            $decoded = json_decode($page['data']['meta-json-ld'], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $data['meta']['json_ld'] = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
        }

        $page['page']['description'] = ! empty($page['data']['page_description']) ? $page['data']['page_description'] : $page['page']['description'];
        $page['page']['title'] = ! empty($page['data']['page_title']) ? $page['data']['page_title'] : $page['page']['title'];

        // Merge server and page data so global repositories can use them
        $request->data = merge($data, $page);

        // Fast 404 validation for profile routes once site_id is known, before loading menus/promos
        if (using_local_content() && ! empty($data['parameters']['accessid'])) {
            $profileSiteId = (int) ($page['data']['profile_site_id'] ?? config('base.profile.site_id') ?? $page['site']['id'] ?? 0);
            if ($profileSiteId > 0 && app(\App\Services\ContentStore::class)->findProfile($profileSiteId, (string) $data['parameters']['accessid']) === null) {
                return abort(404);
            }
        }

        // Get the site layout and merge
        $layoutName = config('base.layout', 'main');
        $layout['layout'] = View::exists('layouts.' . $layoutName) ? $layoutName : 'main';
        $request->data = merge($request->data, $layout);

        // Determine whether the global header should be shown based on the request
        $request->data['show_header'] = !$request->cookies->has(config('base.exclude_header_cookie'));

        $styleguideSites = (using_styleguide() && config('app.name') === 'base')
            ? $this->getAvailableStyleguideSites()
            : [];
        $previewApp = $this->getStyleguidePreviewApp($request, $styleguideSites);

        // Site-specific additive styles and scripts
        $request->data['site_css'] = $this->getSiteCss($previewApp);
        $request->data['site_js'] = $this->getSiteJs($previewApp);
        $request->data['styleguide_sites'] = $styleguideSites;
        $request->data['styleguide_selected_site'] = $previewApp;

        // Get the global data config
        $config = config('base.global');

        // Get the global callbacks
        $callbacks = $config['all']['callbacks'];

        // Merge the callbacks for the site we are on
        if (! empty($config['sites'][$page['site']['id']]['callbacks'])) {
            $callbacks = array_merge($callbacks, $config['sites'][$page['site']['id']]['callbacks']);
        }

        // Get global data
        $global = collect($callbacks)->flatMap(function ($callback) use ($request) {
            [$controller, $method] = Str::parseCallback($callback);

            return app($this->getPrefix().$controller)->$method($request->data);
        })->toArray();

        // Merge global data
        $request->data = merge($request->data, $global);

        // Controller namespace path so it can be constructed in the routes file
        $request->controller = $this->getControllerNamespace($request->data['page']['controller']);

        // Scope the waynestate/base-site global request data to be within ['base']
        // This was found to be an issue with InertiaJS which had it's own $page variable in the view
        if (! empty($request->data)) {
            $request_keys = array_keys($request->data);

            $request->data['base'] = $request->data;

            foreach ($request_keys as $request_key) {
                unset($request->data[$request_key]);
            }
        }

        return $next($request);
    }

    /**
     * Get the controller namespace.
     */
    public function getControllerNamespace(string $controller): string
    {
        // First see if it exists as a prefixed controller
        if (class_exists($this->GetPrefix().'\Http\Controllers\\'.$controller)) {
            return $this->GetPrefix().'\Http\Controllers\\'.$controller;
        }

        return 'App\Http\Controllers\\'.$controller;
    }

    /**
     * Get the prefix.
     */
    public function getPrefix(): string
    {
        return $this->prefix;
    }

    /**
     * Get the path from the request.
     */
    public function getPathFromRequest(Request $request): string
    {
        // When a request object is created manually that hasn't matched a route (ex: tests).
        if ($request->route() === null) {
            return $request->path();
        }

        // Replace the any route parameter so we can get access to starting route to find the json file
        $uri = str_replace('{any?}', '', $request->route()->uri);

        // Check the route uri and trim off all parts that are route parameters.
        $path = collect(explode('/', $uri))
            ->filter(function ($item) {
                return ! strstr($item, '{');  // Return boolean, not the item
            })
            ->implode('/');

        $any = $request->route('any');

        return is_string($any) && $any !== '' ? $any.$path : $path;
    }

    /**
     * Get the site-specific SCSS entry if it was built into the Vite manifest.
     */
    public function getSiteCss(?string $site = null, ?array $manifest = null): ?string
    {
        return $this->getSiteEntry('resources/scss/{site}/main.scss', $site, $manifest);
    }

    /**
     * Get the site-specific JS entry if it was built into the Vite manifest.
     */
    public function getSiteJs(?string $site = null, ?array $manifest = null): ?string
    {
        return $this->getSiteEntry('resources/js/{site}/main.js', $site, $manifest);
    }

    /**
     * Resolve a site entry path from a {site} pattern, or null when it is not built.
     */
    protected function getSiteEntry(string $pattern, ?string $site, ?array $manifest): ?string
    {
        $site = Str::slug($site ?? config('app.name', 'base'));

        if (empty($site) || $site === 'base') {
            return null;
        }

        $entry = str_replace('{site}', $site, $pattern);
        $manifest = $manifest ?? $this->getViteManifest();

        return isset($manifest[$entry]) ? $entry : null;
    }

    /**
     * Get the Vite manifest array.
     */
    public function getViteManifest(?string $path = null): array
    {
        $path = $path ?? public_path('_resources/manifest.json');

        if (! file_exists($path)) {
            return [];
        }

        return json_decode((string) file_get_contents($path), true) ?: [];
    }

    /**
     * Get the available custom sites from the Vite manifest.
     *
     * @return array<string, string>
     */
    public function getAvailableStyleguideSites(?array $manifest = null): array
    {
        $manifest = $manifest ?? $this->getViteManifest();
        $sites = [];

        foreach (array_keys($manifest) as $entry) {
            if (preg_match('#^resources/(?:scss|js)/([a-zA-Z0-9_-]+)/main\.(?:scss|js)$#', $entry, $matches)) {
                $site = $matches[1];
                if (! isset($sites[$site])) {
                    $sites[$site] = Str::headline($site);
                }
            }
        }

        ksort($sites);

        return $sites;
    }

    /**
     * Get the active styleguide preview site name from query param or cookie.
     */
    public function getStyleguidePreviewApp(Request $request, ?array $availableSites = null): ?string
    {
        if (! using_styleguide() || config('app.name') !== 'base') {
            return null;
        }

        $app = $request->query('app', $request->cookie('styleguide_app'));

        if (! is_string($app) || empty($app)) {
            return null;
        }

        $app = Str::slug($app);
        $available = $availableSites ?? $this->getAvailableStyleguideSites();

        return array_key_exists($app, $available) ? $app : null;
    }

    /**
     * Get the page configuration from modular-page-config.
     */
    public function getPageConfig(array $data): array
    {
        if (empty($data['modular-page-config']) || ! is_string($data['modular-page-config'])) {
            return [];
        }

        $cleaned = app($this->getPrefix().'\Repositories\ModularPageRepository')->cleanComponentJSON($data['modular-page-config']);

        $decoded = json_decode($cleaned, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Validate dynamic promo/news route IDs against the local store before loading global layout data.
     */
    protected function validateDynamicRoute(Request $request, array $parameters): void
    {
        $action = $request->route()?->getActionName() ?? '';
        $store = app(\App\Services\ContentStore::class);

        if (str_contains($action, 'PromoController@show') && ! empty($parameters['id'])) {
            if ($store->findActivePromotion((int) $parameters['id']) === null) {
                abort(404);
            }
        }

        if (str_contains($action, 'ArticleController@show') && ! empty($parameters['id']) && ! $request->query('preview')) {
            if ($store->findArticle((int) $parameters['id']) === null) {
                abort(404);
            }
        }
    }

    /**
     * Get the first non-empty meta value.
     */
    public function getFirstValue(mixed ...$values): string
    {
        foreach ($values as $value) {
            if (! empty($value) && is_string($value)) {
                return $value;
            }
        }

        return '';
    }
}
