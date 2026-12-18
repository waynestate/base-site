<?php

namespace App\Repositories;

use App\ModularComponents\ComponentStyles;
use App\ModularComponents\EventsComponent;
use App\ModularComponents\ModularComponent;
use App\ModularComponents\NewsAndEventsComponent;
use App\ModularComponents\NewsComponent;
use App\ModularComponents\ProfileComponent;
use App\ModularComponents\StaticComponent;
use App\Support\Url;
use Contracts\Repositories\ModularPageRepositoryContract;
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

    /**
     * Map of non-promo modular component filenames to their resolver classes.
     * Any component not listed here is resolved from CMS promotions.
     *
     * @var array<string, class-string<ModularComponent>>
     */
    protected array $componentHandlers = [
        'events-column' => EventsComponent::class,
        'events-featured-column' => EventsComponent::class,
        'events-row' => EventsComponent::class,
        'events-featured-row' => EventsComponent::class,
        'news-column' => NewsComponent::class,
        'news-featured-column' => NewsComponent::class,
        'news-feature-grid' => NewsComponent::class,
        'news-row' => NewsComponent::class,
        'news-and-events' => NewsAndEventsComponent::class,
        'news-and-events-row' => NewsAndEventsComponent::class,
        'profile-listing' => ProfileComponent::class,
        'directory' => ProfileComponent::class,
        'contact-tables' => ProfileComponent::class,
        'page-content' => StaticComponent::class,
        'page-content-row' => StaticComponent::class,
        'page-content-column' => StaticComponent::class,
        'heading' => StaticComponent::class,
        'page-config' => StaticComponent::class,
    ];

    /** @var Connector */
    protected $wsuApi;

    /** @var ParsePromos */
    protected $parsePromos;

    /** @var Repository */
    protected $cache;

    /** @var ComponentStyles */
    protected $styles;

    /**
     * Construct the repository.
     */
    public function __construct(
        Connector $wsuApi,
        ParsePromos $parsePromos,
        Repository $cache,
        ComponentStyles $styles
    ) {
        $this->wsuApi = $wsuApi;
        $this->parsePromos = $parsePromos;
        $this->cache = $cache;
        $this->styles = $styles;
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

                // Build the parsePromos group_reference and group config for promo-backed components
                if ($this->handlerFor($components[$name]['filename'] ?? '') === null && !empty($components[$name]['id'])) {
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

        if (using_local_content()) {
            $promos = [
                'promotions' => app(\App\Services\ContentStore::class)->getPromotionsByGroupIds(array_keys($components['group_reference'])),
            ];
        } else {
            $promos = $this->rememberWithFallback($params['method'] . md5(serialize($params)), $this->cacheTtl('promos'), function () use ($params) {
                return $this->wsuApi->sendRequest($params['method'], $params);
            });
        }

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
        return Url::qualify($url, $base_url);
    }

    /**
     * {@inheritdoc}
     */
    public function configureComponents(array $components, array $promos, array $base): array
    {
        $modularComponents = [];

        foreach ($components['components'] as $name => $component) {
            $handlerClass = $this->handlerFor($component['filename'] ?? '');

            if ($handlerClass !== null) {
                $modularComponents[$name] = app($handlerClass)->resolve($name, $component, $base);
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
     * Look up the custom component class for a given component filename, or null for promo-backed components.
     *
     * @return class-string<ModularComponent>|null
     */
    protected function handlerFor(string $filename): ?string
    {
        return $this->componentHandlers[$filename] ?? null;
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
        return $this->styles->applyClasses($components);
    }

    public function componentStyles($components): array
    {
        return $this->styles->applyStyles($components);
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
