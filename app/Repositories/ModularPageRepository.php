<?php

namespace App\Repositories;

use Contracts\Repositories\ModularPageRepositoryContract;
use Contracts\Repositories\EventRepositoryContract;
use Contracts\Repositories\ArticleRepositoryContract;
use Contracts\Repositories\ProfileRepositoryContract;
use Illuminate\Cache\Repository;
use Illuminate\Support\Str;
use Waynestate\Api\Connector;
use Waynestate\Promotions\ParsePromos;
use App\Traits\StaleCache;
use App\Traits\FiltersExpiredItems;

class ModularPageRepository implements ModularPageRepositoryContract
{
    use StaleCache;
    use FiltersExpiredItems;

    /** @var Connector */
    protected $wsuApi;

    /** @var ParsePromos */
    protected $parsePromos;

    /** @var Repository */
    protected $cache;

    /** @var ArticleRepositoryContract */
    protected $article;

    /** @var EventRepositoryContract */
    protected $event;

    /** @var ProfileRepositoryContract */
    protected $profile;

    /**
     * Construct the repository.
     *
     * @param Connector $wsuApi
     * @param ParsePromos $parsePromos
     * @param Repository $cache
     * @param ArticleRepositoryContract $article
     * @param EventRepositoryContract $event
     * @param ProfileRepositoryContract $profile
     *
     */
    public function __construct(
        Connector $wsuApi,
        ParsePromos $parsePromos,
        Repository $cache,
        ArticleRepositoryContract $article,
        EventRepositoryContract $event,
        ProfileRepositoryContract $profile
    ) {
        $this->wsuApi = $wsuApi;
        $this->parsePromos = $parsePromos;
        $this->cache = $cache;
        $this->article = $article;
        $this->event = $event;
        $this->profile = $profile;
    }

    /**
     * {@inheritdoc}
     */
    public function getModularComponents(array $data): array
    {
        if (empty($data['data'])) {
            return [];
        }

        $components = [];

        $data = $this->legacyPageFieldSupport($data);

        $rawComponents = $this->parseComponentJSON($data);

        $promos = $this->getPromos($rawComponents, $data['site']['id'] ?? '');

        $components = $this->configureComponents($rawComponents, $promos, $data);

        $components = $this->componentClasses($components);

        $components = $this->componentStyles($components);

        return $components;
    }

    /**
     * {@inheritdoc}
     */
    public function cleanComponentJSON($componentJSON): string
    {
        // Remove all spaces and line breaks
        $componentJSON = preg_replace('/\s*\R\s*/', '', $componentJSON);

        // Remove trailing comma
        $componentJSON = preg_replace('(,})', '}', $componentJSON);

        return $componentJSON;
    }

    /**
     * {@inheritdoc}
     */
    public function parseComponentJSON(array $data): array
    {
        // Get data to send through parsePromos
        // Preserve component data
        $components = [];
        $group_reference = [];
        $group_config = [];

        foreach ($data['data'] as $page_field_label => $page_field_data) {
            if (Str::startsWith($page_field_label, 'modular-')) {

                // Match component name to filename
                $name = Str::replaceFirst('modular-', '', $page_field_label);

                // Remove spaces, breaks, trailing commas
                $page_field_data = $this->cleanComponentJSON($page_field_data);

                // Make sure this is JSON data
                if (Str::startsWith($page_field_data, '{')) {

                    // Turn JSON into a PHP array
                    $components[$name] = json_decode($page_field_data, true);

                    // Set up expected parsePromos group_config
                    if (!empty($components[$name]['config'])) {
                        $promo_config = explode('|', $components[$name]['config']);

                        // Add youtube
                        if (strpos($components[$name]['config'], 'youtube') === false) {
                            array_push($promo_config, 'youtube');
                        }

                        foreach ($promo_config as $key => $config_item) {
                            // Inject page_id
                            if (Str::startsWith($config_item, 'page_id')) {
                                $promo_config[$key] = 'page_id:'.$data['page']['id'];
                            }
                            // Component loop expects the return being a multi-dimensional array
                            if (Str::startsWith($config_item, 'first')) {
                                unset($promo_config[$key]);
                            }
                        }

                        // Poof! Concatenate config to use with parsePromos
                        $components[$name]['config'] = implode('|', $promo_config);
                    }

                    // Remove integers from page fields to match the component filename
                    $components[$name]['filename'] = preg_replace('/-\d+$/', '', $name);
                } else {
                    // If only an ID is provided without JSON, use it
                    $components[$name]['id'] = (int)$page_field_data;

                    // Remove integers from page fields to match the component filename
                    $components[$name]['filename'] = preg_replace('/-\d+$/', '', $name);
                }

                // Build the parsePromos group_reference and group config
                // Exclude news, events, and profile component IDs
                if (!Str::contains($name, ['events', 'news']) && !$this->isProfileComponent($components[$name]['filename'] ?? '') && !empty($components[$name]['id'])) {
                    $group_reference[$components[$name]['id']] = $name;
                    if (!empty($components[$name]['config'])) {
                        $group_config[$name] = $components[$name]['config'];
                    }
                }
            }
        }

        return [
            'components' => $components,
            'group_reference' => $group_reference,
            'group_config' => $group_config,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getPromos($components, $site_id): array
    {
        $params = [
            'method' => 'cms.promotions.listing',
            'promo_group_id' => array_keys($components['group_reference']),
            'filename_url' => true,
            'is_active' => '1',
        ];

        $promos = $this->rememberWithFallback($params['method'] . md5(serialize($params)), $this->cacheTtl('promos'), function () use ($params) {
            return $this->wsuApi->sendRequest($params['method'], $params);
        });

        if (!empty($promos['promotions'])) {
            $promos['promotions'] = $this->filterExpiredItems($promos['promotions'], ['end_date', 'display_end_date']);
        }

        // Use another site's promo items
        if (!empty($promos['promotions'])) {
            $promos['promotions'] = collect($promos['promotions'])->map(function ($promo) use ($site_id) {
                if (!empty($promo['site']) && !empty($promo['site']['site_id']) && $promo['site']['site_id'] != $site_id) {
                    if (!empty($promo['filename_url'])) {
                        $promo['relative_url'] = $promo['filename_url'];
                    }

                    if (!empty($promo['secondary_filename_url'])) {
                        $promo['secondary_relative_url'] = $promo['secondary_filename_url'];
                    }

                    if (!empty($promo['link'])) {
                        $promo['link'] = $this->fullyQualifiedUrl($promo['link'], $promo['site']['url'] ?? '');
                    }
                }

                return $promo;
            })->toArray();
        }
        $promos = $this->parsePromos->parse($promos, $components['group_reference'], $components['group_config']);

        foreach ($promos as $name => $data) {
            // Adjust promo data
            $data = collect($data)->map(function ($item) use ($components, $name) {
                return $this->adjustPromoData($item, $components['components'][$name]);
            })->toArray();

            // Organize by option
            if (!empty($components['components'][$name]['groupByOptions']) && $components['components'][$name]['groupByOptions'] === true && Str::startsWith($name, 'catalog')) {
                $data = $this->organizePromoItemsByOption($data);
            }

            // Build the return
            $promos[$name] = [
                'data' => $data,
                'component' => $components['components'][$name],
            ];
        }

        return $promos;
    }

    /**
     * {@inheritdoc}
     */
    public function fullyQualifiedUrl(string $url, string $base_url = ''): string
    {
        if (Str::startsWith($url, '#')) {
            return $url;
        }

        $app_host = $this->normalizeHost((string) config('app.url'));

        if ($app_host !== null && $this->normalizeHost($base_url) === $app_host) {
            return $this->normalizeHost($url) === $app_host ? $this->relativePath($url) : $url;
        }

        if ($this->isAbsoluteUrl($url)) {
            return $url;
        }

        if ($this->isUrlWithoutScheme($url)) {
            return $this->urlWithScheme($url);
        }

        if (empty($base_url)) {
            return $url;
        }

        return rtrim($this->urlWithScheme($base_url), '/').'/'.ltrim($url, '/');
    }

    /**
     * Determine if the URL is already absolute (has a scheme or is protocol-relative).
     */
    protected function isAbsoluteUrl(string $url): bool
    {
        return Str::startsWith($url, '//') || parse_url($url, PHP_URL_SCHEME) !== null;
    }

    /**
     * Determine if the URL is a bare domain without a scheme, e.g. "wayne.edu/apply".
     */
    protected function isUrlWithoutScheme(string $url): bool
    {
        return preg_match('/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}(?:[\/?#]|$)/', $url) === 1;
    }

    /**
     * Add an https scheme to the URL if it doesn't already have one.
     */
    protected function urlWithScheme(string $url): string
    {
        if (parse_url($url, PHP_URL_SCHEME) !== null) {
            return $url;
        }

        return Str::startsWith($url, '//') ? 'https:'.$url : 'https://'.$url;
    }

    /**
     * Extract and normalize the host from a URL, or null when the URL has no host
     * (e.g. a relative path or anchor).
     */
    protected function normalizeHost(string $url): ?string
    {
        if ($url === '' || Str::startsWith($url, '#')) {
            return null;
        }

        if ($this->isAbsoluteUrl($url) || $this->isUrlWithoutScheme($url)) {
            $host = parse_url($this->urlWithScheme($url), PHP_URL_HOST);
        } else {
            $host = null;
        }

        if (empty($host)) {
            return null;
        }

        $host = strtolower($host);

        return Str::startsWith($host, 'www.') ? substr($host, 4) : $host;
    }

    /**
     * Strip the scheme and host from a URL, keeping the path, query, and fragment.
     */
    protected function relativePath(string $url): string
    {
        $parseable = $this->urlWithScheme($url);

        $path = parse_url($parseable, PHP_URL_PATH) ?: '/';
        $query = parse_url($parseable, PHP_URL_QUERY);
        $fragment = parse_url($parseable, PHP_URL_FRAGMENT);

        return $path.($query ? '?'.$query : '').($fragment ? '#'.$fragment : '');
    }

    /**
     * {@inheritdoc}
     */
    public function configureComponents(array $components, array $promos, array $base): array
    {
        $modularComponents = [];

        foreach ($components['components'] as $name => $component) {
            if (Str::contains($name, 'events') || Str::contains($name, 'news')) {
                if (Str::contains($name, 'events')) {
                    $components['components'][$name]['id'] = $component['events_id'] ?? $component['id'] ?? $base['site']['id'];

                    // Restrict events row to 3 items
                    if (Str::contains($name, 'events-row') && !Str::contains($name, 'featured-events-row')) {
                        $limit = $components['components'][$name]['limit'] ?? 3;
                    } else {
                        $limit = $components['components'][$name]['limit'] ?? 4;
                    }

                    // Use full listing if the name contains featured, or events-row
                    // TODO Find better naming convention
                    if (!Str::contains($name, 'featured') && (Str::contains($name, 'column') || Str::contains($name, 'news-and-events'))) {
                        $events = $this->event->getEvents(
                            $components['components'][$name]['id'] ?? $base['site']['id'],
                            $limit,
                            audience_id: $components['components'][$name]['audience_id'] ?? null,
                            is_featured: $components['components'][$name]['is_featured'] ?? null,
                            featured_images_only: $components['components'][$name]['featured_images_only'] ?? null,
                        );
                    } else {
                        $events = $this->event->getEventsFullListing(
                            $components['components'][$name]['id'] ?? $base['site']['id'],
                            $limit,
                            audience_id: $components['components'][$name]['audience_id'] ?? null,
                            is_featured: $components['components'][$name]['is_featured'] ?? null,
                            featured_images_only: $components['components'][$name]['featured_images_only'] ?? null,
                        );
                    }

                    // Special data structure for news-and-events component
                    if (Str::contains($name, 'news-and-events')) {
                        $modularComponents[$name]['data']['events'] = $events['events'] ?? [];
                    } else {
                        $modularComponents[$name]['data'] = $events['events'] ?? [];
                    }

                    // Provide a default Events heading
                    if (!array_key_exists('heading', $component)) {
                        $components['components'][$name]['heading'] = 'Events';
                    }

                    // Assign the component data
                    $modularComponents[$name]['component'] = $components['components'][$name];

                    // Set featured events default columns
                    if (Str::contains($name, 'events-featured-row')) {
                        if (empty($components['components'][$name]['columns'])) {
                            $modularComponents[$name]['component']['columns'] = 4;
                        }
                    }

                    // Set the calendar link
                    if (empty($modularComponents[$name]['component']['cal_name']) && !empty($base['site']['events']['path'])) {
                        $modularComponents[$name]['component']['cal_name'] = $base['site']['events']['path'];
                    }
                }
                if (Str::contains($name, 'news')) {
                    $components['components'][$name]['id'] = $component['news_id'] ?? $component['id'] ?? $base['site']['news']['application_id'];
                    $limit = $component['limit'] ?? 4;

                    // Set the news route
                    $components['components'][$name]['news_route'] = $component['news_route'] ?? config('base.news_listing_route');

                    // Use featured news
                    if (!empty($component['featured']) && $component['featured'] === true) {
                        $articles = $this->article->listing($components['components'][$name]['id'], 50, 1, $component['topics'] ?? []);
                        $articles['articles']['data'] = collect($articles['articles']['data'])->filter(function ($article) {
                            return !empty($article['featured']['featured']) && $article['featured']['featured'] === 1;
                        })->take($limit)->toArray();
                    } else {
                        $articles = $this->article->listing($components['components'][$name]['id'], $limit, 1, $component['topics'] ?? []);
                    }

                    // Special data structure for news-and-events component
                    if (Str::contains($name, 'news-and-events')) {
                        $modularComponents[$name]['data']['news'] = $articles['articles']['data'] ?? [];
                    } else {
                        $modularComponents[$name]['data'] = $articles['articles']['data'] ?? [];
                    }

                    // Provide a default News heading
                    if (!array_key_exists('heading', $component)) {
                        $components['components'][$name]['heading'] = 'News';
                    }

                    // Assign the component data
                    $modularComponents[$name]['component'] = $components['components'][$name];
                    $modularComponents[$name]['meta'] = $articles['articles']['meta'] ?? [];

                    if (Str::startsWith($name, 'news-and-events')) {
                        // Clear any set heading
                        // Headings are set in the component blade
                        $modularComponents[$name]['component']['heading'] = '';
                    }
                }
            } elseif ($this->isProfileComponent($component['filename'] ?? '')) {
                $modularComponents[$name] = $this->configureProfileComponent($name, $component, $base);
            } elseif (Str::startsWith($name, 'page-content') || Str::startsWith($name, 'heading') || Str::contains($name, 'page-config')) {
                // If there's JSON but no news, events or promo data, assign the component array as data
                // Page-content and heading components
                $modularComponents[$name]['data'][] = $components['components'][$name] ?? [];
                $modularComponents[$name]['component'] = $components['components'][$name] ?? [];
                unset($modularComponents[$name]['component']['heading']);
            } else {
                $modularComponents[$name]['data'] = $promos[$name]['data'] ?? [];
                $modularComponents[$name]['component'] = $component;
            }

            // Post-process based on visibility option
            $visibility = $component['visibility'] ?? 'data-only';
            if ($visibility === 'hide') {
                $modularComponents[$name]['data'] = [];
            } elseif ($visibility === 'always') {
                $hasData = !empty($modularComponents[$name]['data']);
                if ($hasData && (isset($modularComponents[$name]['data']['news']) || isset($modularComponents[$name]['data']['events']))) {
                    $hasData = !empty($modularComponents[$name]['data']['news']) || !empty($modularComponents[$name]['data']['events']);
                }

                if (!$hasData) {
                    $modularComponents[$name]['data'][] = $component;
                }
            }
        }

        return $modularComponents;
    }

    /**
     * Determine whether a modular component filename is one of the profile components.
     */
    protected function isProfileComponent(string $filename): bool
    {
        return in_array($filename, ['profile-listing', 'directory', 'contact-tables'], true);
    }

    /**
     * Resolve profile data and per-component options for profile-listing, directory, and contact-tables components.
     */
    protected function configureProfileComponent(string $name, array $component, array $base): array
    {
        $site_id = (int) ($component['site_id'] ?? (!empty(config('base.profile.site_id')) ? config('base.profile.site_id') : ($base['site']['id'] ?? 0)));
        $subsite_folder = $base['site']['subsite-folder'] ?? null;

        $group_id = array_key_exists('group_id', $component)
            ? ($component['group_id'] !== null && $component['group_id'] !== '' ? (string) $component['group_id'] : null)
            : config('base.profile.group_id');
        $group_id = $group_id !== null ? (string) $group_id : null;

        $profiles_by_accessid = $component['profiles_by_accessid'] ?? config('base.profile.profiles_by_accessid');

        if (array_key_exists('columns', $component)) {
            if (is_numeric($component['columns']) && (int) $component['columns'] >= 1 && (int) $component['columns'] <= 4) {
                $component['columns'] = (int) $component['columns'];
            } else {
                $component['columns'] = (int) config('base.profile.columns', 4);
            }
        }

        $filename = $component['filename'] ?? '';

        if ($filename === 'profile-listing') {
            if ($group_id !== null) {
                $group_ids = $group_id;
            } else {
                $dropdown_groups = $this->profile->getDropdownOfGroups($site_id, null);
                $group_ids = $this->profile->getGroupIds(null, null, $dropdown_groups['dropdown_groups'] ?? []);
            }

            $result = $this->profile->getProfiles($site_id, $group_ids, $subsite_folder);

            if (!empty($profiles_by_accessid) && !empty($result['profiles'])) {
                $result['profiles'] = $this->profile->orderProfilesById($result['profiles'], $profiles_by_accessid);
            }

            return [
                'data' => $result['profiles'] ?? [],
                'component' => $component,
            ];
        }

        $result = $this->getGroupedProfiles($site_id, $group_id, $subsite_folder, $profiles_by_accessid);

        if ($filename === 'directory') {
            return [
                'data' => $result['profiles'] ?? [],
                'component' => $component,
            ];
        }

        // contact-tables
        $slug = Str::slug($name);
        $component['toc_id'] = $slug.'-contents';

        $toc = $component['table_of_contents'] ?? config('base.profile.table_of_contents');
        if ($toc === 'hide' || empty($result['profiles'])) {
            $component['anchors'] = [];
        } else {
            $anchors = [];
            foreach (array_keys($result['profiles']) as $group_name) {
                $anchors[$group_name] = $slug.'-'.Str::slug((string) $group_name);
            }
            $component['anchors'] = $anchors;
        }

        return [
            'data' => $result['profiles'] ?? [],
            'component' => $component,
        ];
    }

    /**
     * Fetch profiles grouped by department, optionally ordered by group IDs and AccessIDs.
     */
    protected function getGroupedProfiles(int $site_id, ?string $group_id, ?string $subsite_folder, ?string $profiles_by_accessid): array
    {
        if (!empty($group_id)) {
            $result = $this->profile->getProfilesByGroupOrder($site_id, $group_id, $subsite_folder);
        } else {
            $result = $this->profile->getProfilesByGroup($site_id, $subsite_folder);
        }

        if (!empty($profiles_by_accessid) && !empty($result['profiles'])) {
            foreach ($result['profiles'] as $department_name => $department) {
                $result['profiles'][$department_name] = $this->profile->orderProfilesById($department, $profiles_by_accessid);
            }
        }

        return $result;
    }

    public function adjustPromoData($data, $component): array
    {
        // If there is no external link and the component is set to singlePromoView, create a link to the promo item
        if (isset($component['singlePromoView']) && $component['singlePromoView'] === true && empty($data['link'])) {
            $data['link'] = 'view/'.Str::slug($data['title']).'-'.$data['promo_item_id'];
        }

        if (isset($component['showExcerpt']) && $component['showExcerpt'] === false) {
            unset($data['excerpt']);
        }

        if (isset($component['showDescription']) && $component['showDescription'] === false) {
            unset($data['description']);
        }

        if (isset($component['showTitle']) && $component['showTitle'] === false) {
            $data['title'] = '';
        }

        // Override promo item option with component option
        if (isset($component['option'])) {
            $data['option'] = $component['option'];
        }

        return $data;
    }

    /**
    * {@inheritdoc}
    */
    public function organizePromoItemsByOption(array $data): array
    {
        $options_exist = collect($data)->filter(function ($item) {
            return !empty($item['option']);
        })->isNotEmpty();

        if ($options_exist === true) {
            $data = collect($data)->groupBy('option')->toArray();

            if (!empty($data[''])) {
                $no_option_moved_to_bottom = $data[''];
                unset($data['']);
                $data[''] = $no_option_moved_to_bottom;
            }
        }

        return $data;
    }

    public function componentClasses($components): array
    {
        foreach ($components as $componentName => $component) {
            // Establishing final arrays so they will always exist
            $components[$componentName]['component']['containerClass'] = [];
            $components[$componentName]['component']['backgroundClass'] = [];
            $components[$componentName]['component']['componentClass'] = [];

            if (!empty($component['component']['containerClass'])) {
                array_push($components[$componentName]['component']['containerClass'], $component['component']['containerClass']);
            }

            if (!empty($component['component']['backgroundClass'])) {
                array_push($components[$componentName]['component']['backgroundClass'], $component['component']['backgroundClass']);
            }

            if (!empty($component['component']['componentClass'])) {
                array_push($components[$componentName]['component']['componentClass'], $component['component']['componentClass']);
            }

            // containerClass => filename
            if (!empty($component['component']['filename'])) {
                array_push($components[$componentName]['component']['containerClass'], $component['component']['filename']);
            }

            // containerClass => columnSpan
            if (!empty($component['component']['filename']) && $component['component']['filename'] != 'hero') {
                if (!empty($component['component']['columnSpan'])) {
                    // Inject the column span class
                    array_push($components[$componentName]['component']['containerClass'], 'px-4', 'mt:colspan-'.$component['component']['columnSpan']);
                } elseif (!empty($component['component']['filename']) && strpos($component['component']['filename'], 'column') !== false) {
                    // Inject the column span class
                    array_push($components[$componentName]['component']['containerClass'], 'px-4', 'mt:colspan-6');
                } else {
                    // Default width
                    array_push($components[$componentName]['component']['containerClass'], 'px-container');
                }
            }

            // Collect all legacy class names
            $classes = trim(($component['component']['sectionClass'] ?? '').' '.($component['component']['componentClass'] ?? '').' '.($component['component']['classes'] ?? ''));

            // Group the classes based on the container they will be applied to
            // Set backgroundClass, containerClass, componentClass
            if ($classes !== '') {
                $classes = explode(' ', $classes);

                foreach ($classes as $class) {
                    if (strpos($class, 'bg-') !== false) {
                        // backgroundClass
                        $components[$componentName]['component']['backgroundClass'][] = $class;
                    } elseif (
                        strpos($class, 'my-') !== false |
                        strpos($class, 'mt-') !== false |
                        strpos($class, 'mb-') !== false |
                        strpos($class, 'end') !== false |
                        strpos($class, 'left') !== false |
                        strpos($class, 'right') !== false |
                        strpos($class, 'order-') !== false
                    ) {
                        // containerClass
                        array_push($components[$componentName]['component']['containerClass'], $class);
                    } else {
                        // componentClass
                        $components[$componentName]['component']['componentClass'][] = $class;
                    }
                }
            }

            // Default background image positioning classes, won't overwrite existing backgroundClass values
            if (!empty($component['component']['backgroundImageUrl']) && empty($component['component']['backgroundClass'])) {
                $components[$componentName]['component']['backgroundClass'] = ['bg-cover', 'bg-top'];
            }

            // Section gutters, bottom padding
            // - No gutter if component uses margin-bottom class
            // - No gutter on heading component
            if (!empty($components[$componentName]['component']['containerClass']) && empty(preg_grep('/mb-/', $components[$componentName]['component']['containerClass']))
                && !Str::contains($componentName, 'heading') && !Str::contains($componentName, 'hero')
            ) {
                array_push($components[$componentName]['component']['containerClass'], 'mb-gutter');
            }

            // Implode party, assign all classes to their respective container
            $components[$componentName]['component']['containerClass'] = is_array($components[$componentName]['component']['containerClass']) ? trim(implode(' ', $components[$componentName]['component']['containerClass'])) : '';
            $components[$componentName]['component']['backgroundClass'] = is_array($components[$componentName]['component']['backgroundClass']) ? trim(implode(' ', $components[$componentName]['component']['backgroundClass'])) : '';
            $components[$componentName]['component']['componentClass'] = is_array($components[$componentName]['component']['componentClass']) ? trim(implode(' ', $components[$componentName]['component']['componentClass'])) : '';
        }

        return $components;
    }

    public function componentStyles($components): array
    {
        $expected_styles = [
            'backgroundImageUrl',
        ];

        foreach ($components as $componentName => $component) {
            if (!empty($component['component']['backgroundImageUrl'])) {
                $components[$componentName]['component']['backgroundImageUrl'] = "style=\"background-image:url('".$component['component']['backgroundImageUrl']."');\"";
            }

            // Forcing a space delimeter
            foreach ($component['component'] as $option => $style) {
                if (in_array($option, $expected_styles)) {
                    $styles[$componentName][] = $style;
                }
            }
        }

        return $components;
    }

    /**
     * {@inheritdoc}
     */
    public function legacyPageFieldSupport(array $data): array
    {
        // Legacy support for accordion
        if (!empty($data['data']['accordion_promo_group_id'])) {
            $data['data']['modular-accordion-999'] = json_encode([
                'id' => $data['data']['accordion_promo_group_id']
            ]);
        }

        // Legacy support for listing
        if (!empty($data['data']['listing_promo_group_id'])) {
            if (!empty($data['data']['promotion_view_boolean']) && $data['data']['promotion_view_boolean'] === "true") {
                $data['data']['modular-catalog-998'] = json_encode([
                    'id' => $data['data']['listing_promo_group_id'],
                    'columns' => 1,
                    'singlePromoView' => true
                ]);
            } else {
                $data['data']['modular-catalog-998'] = json_encode([
                    'id' => $data['data']['listing_promo_group_id'],
                    'columns' => 1
                ]);
            }
        }

        // Legacy support for grid
        if (!empty($data['data']['grid_promo_group_id'])) {
            if (!empty($data['data']['promotion_view_boolean']) && $data['data']['promotion_view_boolean'] === "true") {
                $data['data']['modular-catalog-999'] = json_encode([
                    'id' => $data['data']['grid_promo_group_id'],
                    'columns' => 3,
                    'singlePromoView' => true
                ]);
            } else {
                $data['data']['modular-catalog-999'] = json_encode([
                    'id' => $data['data']['grid_promo_group_id'],
                    'columns' => 3
                ]);
            }
        }

        return $data;
    }
}
