<?php

namespace App\Repositories;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Waynestate\Api\Connector;
use Illuminate\Cache\Repository;
use Waynestate\Youtube\ParseId;
use Waynestate\Api\News;
use Waynestate\Promotions\ParsePromos;
use Contracts\Repositories\ProfileRepositoryContract;
use Illuminate\Support\Facades\Config;
use App\Traits\StaleCache;

class ProfileRepository implements ProfileRepositoryContract
{
    use StaleCache;

    /** @var Connector */
    protected $wsuApi;

    /** @var ParsePromos */
    protected $parsePromos;

    /** @var Repository */
    protected $cache;

    /** @var News */
    protected $newsApi;

    /** @var array<int, array<int|string, array<string, mixed>>> */
    protected array $groupsListingBySite = [];

    /**
     * Construct the repository.
     */
    public function __construct(Connector $wsuApi, ParsePromos $parsePromos, Repository $cache, News $newsApi)
    {
        $this->wsuApi = $wsuApi;
        $this->parsePromos = $parsePromos;
        $this->cache = $cache;
        $this->newsApi = $newsApi;
    }

    /**
     * {@inheritdoc}
     */
    public function getProfiles(int $site_id, ?string $selected_group = null, $subsite_url = null): array
    {
        $params = [
            'method' => 'profile.users.listing',
            'site_id' => $site_id,
            'groups' => !empty($selected_group) ? $this->expandParentGroups($site_id, $selected_group) : $selected_group,
        ];

        if (using_local_content()) {
            $expanded = !empty($selected_group) ? $this->splitGroupIds($this->expandParentGroups($site_id, $selected_group)) : null;
            $profile_listing = app(\App\Services\ContentStore::class)->getProfiles($site_id, $expanded);
        } else {
            $profile_listing = $this->rememberWithFallback($params['method'].md5(serialize($params)), $this->cacheTtl('profile'), function () use ($params) {
                $this->wsuApi->nextRequestProduction();

                return $this->wsuApi->sendRequest($params['method'], $params);
            });
        }

        // Build the link
        if (empty($profile_listing['error'])) {
            $profile_listing = collect($profile_listing)->map(function ($item) use ($subsite_url) {
                $item['link'] = '/'.$subsite_url.'profile/'.$item['data']['AccessID'];

                $item['full_name'] = $this->getPageTitleFromName(['profile' => $item]);

                return $item;
            })->toArray();
        }

        // Make sure the return is an array
        $profiles['profiles'] = empty($profile_listing['error']) ? $profile_listing : [];

        // Fall back to the batch faculty image endpoint for any profile missing a picture
        if (config('base.profile.use_global_image') && !empty($profiles['profiles']) && $this->hasProfilesMissingPictures($profiles['profiles'])) {
            $profiles = $this->getProfileImages($profiles);
        }

        return $profiles;
    }

    /**
     * {@inheritdoc}
     */
    public function getProfilesByGroup($site_id, $subsite_url = null): array
    {
        // Get the groups for the dropdown
        $dropdown_groups = $this->getDropdownOfGroups($site_id);

        // Determine which group(s) to filter by
        $group_ids = $this->getGroupIds(null, null, $dropdown_groups['dropdown_groups']);

        // Get all the profiles
        $all_profiles = $this->getProfiles($site_id, $group_ids, $subsite_url);

        // Organize profiles by the group they are in keyed by accessid
        $grouped = collect($all_profiles['profiles'])->keyBy('data.AccessID')
        ->groupBy([
            function ($profile) {
                return $profile['groups'];
            },
        ], $preserveKeys = true)
        ->toArray();

        // Follow the ordering of groups from the CMS, expanding parent headings into their child groups
        $display_groups = $this->expandGroupDisplayOrder($site_id, $dropdown_groups['dropdown_groups']);
        $profiles['profiles'] = $this->sortGroupsByDisplayOrder($grouped, $display_groups);

        return $profiles;
    }

    /**
     * Expand any parent heading groups in the dropdown list into their child groups sorted by display_order.
     */
    protected function expandGroupDisplayOrder(int $site_id, array $dropdown_groups): array
    {
        $results = $this->groupsListingBySite[$site_id] ?? [];

        if (empty($results)) {
            return $dropdown_groups;
        }

        $children = collect($results)->groupBy('parent_id');
        $expanded = [];

        foreach ($dropdown_groups as $id => $display_name) {
            if ($id !== '' && $children->has($id)) {
                foreach ($children->get($id)->sortBy('display_order') as $child_key => $child) {
                    $expanded[$child['id'] ?? $child_key] = $child['display_name'];
                }
            } else {
                $expanded[$id] = $display_name;
            }
        }

        return $expanded;
    }

    /**
     * {@inheritdoc}
     */
    public function sortGroupsByDisplayOrder($grouped, $groups)
    {
        return collect($groups)
            ->reject(function ($item, $key) {
                return $key === '';
            })
            ->reject(function ($item, $key) use ($grouped) {
                // Remove groups that no one is in
                return empty($grouped[$item]);
            })
            ->flatMap(function ($item, $key) use ($grouped) {
                return [
                    $item => $grouped[$item],
                ];
            })
            ->toArray();
    }

    /**
     * {@inheritdoc}
     */
    public function getProfilesByGroupOrder($site_id, $groups, $subsite_url = null): array
    {
        $profile_listing = $this->getProfiles($site_id, null, $subsite_url);

        $group_order = preg_split('/[\s,|]+/', $groups);

        $profiles = [];

        // Retain the order of the groups as they were piped in
        if (!empty($profile_listing)) {
            foreach ($group_order as $group) {
                foreach ($profile_listing['profiles'] as $profile) {
                    if (array_key_exists($group, $profile['groups'])) {
                        $profiles['profiles'][$profile['groups'][$group]][] = $profile;
                        $profiles['anchors'][$profile['groups'][$group]] = Str::slug($profile['groups'][$group]);
                    }
                }
            }
        }

        return $profiles;
    }

    /**
     * {@inheritdoc}
     */
    public function getDropdownOptions($selected_group = null, $forced_profile_group_id = null, $profiles = [])
    {
        // Default Options
        $options['selected_group'] = $selected_group;
        $options['hide_filtering'] = false;

        // A single forced group hides the dropdown; multiple forced groups can be filtered between
        if ($forced_profile_group_id !== null) {
            $forced_ids = $this->splitGroupIds($forced_profile_group_id);

            if (count($forced_ids) <= 1) {
                $options['selected_group'] = $forced_profile_group_id;
                $options['hide_filtering'] = true;
            } elseif (!in_array((string) $selected_group, $forced_ids, true)) {
                $selected_group = null;
                $options['selected_group'] = null;
            }
        }

        // Hide filtering if all profiles belong to the same group
        if (empty($selected_group) && !$options['hide_filtering'] && !empty($profiles['profiles'])) {
            $unique_groups = $this->getUniqueGroupsFromProfiles($profiles['profiles']);
            if (count($unique_groups) <= 1) {
                $options['hide_filtering'] = true;
            }
        }

        return $options;
    }

    /**
     * {@inheritdoc}
     */
    public function getGroupIds($selected_group, $forced_profile_group_id, $dropdown_groups)
    {
        // Forced IDs always win, narrowed to the selection when it is within them
        if ($forced_profile_group_id !== null) {
            $selected_ids = $selected_group !== null ? array_intersect($this->splitGroupIds($selected_group), $this->splitGroupIds($forced_profile_group_id)) : [];

            return !empty($selected_ids) ? implode('|', $selected_ids) : (string) $forced_profile_group_id;
        }

        $selected_ids = $selected_group !== null ? $this->splitGroupIds($selected_group) : [];

        // No valid selection → all groups
        if (empty($selected_ids)) {
            return implode('|', array_keys($dropdown_groups));
        }

        return implode('|', $selected_ids);
    }

    /**
     * Split a pipe or comma delimited list of numeric group IDs (accepts | or ,).
     */
    protected function splitGroupIds($group_ids): array
    {
        return collect(preg_split('/[,\|]+/', (string) $group_ids))
            ->map(fn ($item) => trim($item))
            ->filter(fn ($item) => preg_match('/^\d+$/', $item) === 1)
            ->unique()
            ->values()
            ->toArray();
    }

    /**
     * Swap any parent group IDs for their child groups, since profiles are only attached to child groups.
     */
    protected function expandParentGroups(int $site_id, string $group_ids): string
    {
        $children = collect($this->getGroupsListing($site_id)['results'] ?? [])->groupBy('parent_id');

        return collect($this->splitGroupIds($group_ids))
            ->flatMap(fn ($id) => $children->has($id) ? $children->get($id)->pluck('id')->all() : [$id])
            ->unique()
            ->implode('|');
    }

    /**
     * Get the site's profile groups from the API.
     */
    protected function getGroupsListing(int $site_id): array
    {
        if (using_local_content()) {
            return app(\App\Services\ContentStore::class)->getProfileGroups($site_id);
        }

        $params = [
            'method' => 'profile.groups.listing',
            'site_id' => $site_id,
        ];

        $groups = $this->rememberWithFallback($params['method'].md5(serialize($params)), $this->cacheTtl('profile'), function () use ($params) {
            $this->wsuApi->nextRequestProduction();

            return $this->wsuApi->sendRequest($params['method'], $params);
        });

        $this->groupsListingBySite[$site_id] = $groups['results'] ?? [];

        return $groups;
    }

    /**
     * {@inheritdoc}
     */
    public function getDropdownOfGroups(int $site_id, $forced_profile_group_id = null): array
    {
        $profile_groups = $this->getGroupsListing($site_id);

        // Filter down the groups based on the parent group from the config
        $parent_group_id = (int) (config('base.profile_parent_group_id') ?? config('base.profile.parent_group_id'));
        // When the API fails with no last good copy there are no results, so the dropdown falls back to "All Profiles"
        $profile_groups['results'] = collect($profile_groups['results'] ?? [])
            ->filter(function ($item) use ($parent_group_id) {
                return (int) $item['parent_id'] === $parent_group_id;
            })
            ->toArray();

        // Only return the display name ordered by the display order
        $groupsArray = collect($profile_groups['results'])
            ->sortBy('display_order')
            ->map(function ($item) {
                return $item['display_name'];
            })->toArray();

        // Only offer the forced groups
        if ($forced_profile_group_id !== null) {
            $groupsArray = array_intersect_key($groupsArray, array_flip($this->splitGroupIds($forced_profile_group_id)));
        }

        if (count($groupsArray) == 1) {
            $groups['single_group'] = key($groupsArray);
        }

        $groups['dropdown_groups'] = ['' => 'All Profiles'] + $groupsArray;

        return $groups;
    }

    /**
     * {@inheritdoc}
     */
    public function getProfile(int $site_id, string $accessid): array
    {
        if (! preg_match('/^[a-zA-Z0-9]+$/', $accessid)) {
            return ['profile' => []];
        }

        $params = [
            'method' => 'profile.users.view',
            'site_id' => $site_id,
            'accessid' => $accessid,
            'include_courses' => 'true',
        ];

        if (using_local_content()) {
            $stored = app(\App\Services\ContentStore::class)->findProfile($site_id, $accessid);
            if ($stored === null) {
                return ['profile' => []];
            }
            $profiles = [
                'profiles' => [$site_id => $stored],
                'courses' => $stored['courses'] ?? [],
            ];
        } else {
            $profiles = $this->rememberWithFallback($params['method'].md5(serialize($params)), $this->cacheTtl('profile'), function () use ($params) {
                $this->wsuApi->nextRequestProduction();

                return $this->wsuApi->sendRequest($params['method'], $params);
            }, null, function ($value) {
                // "No user profile" (101) is the API answering that the profile doesn't exist, so cache it like a good response
                return !array_key_exists('error', (array)$value) || (int) ($value['error']['code'] ?? 0) === 101;
            });
        }

        // No fresh or stale response means the API failed, which isn't the same as a missing profile
        if ($profiles === null) {
            return ['profile' => [], 'api_failed' => true];
        }

        if (!empty($profiles['error']) || empty($profiles['profiles'])) {
            return ['profile' => []];
        }

        if (!empty($profiles['profiles'][$site_id]['data']['Youtube Videos'])) {
            $profiles['profiles'][$site_id]['data']['Youtube Videos'] = collect($profiles['profiles'][$site_id]['data']['Youtube Videos'])->map(function ($video) use ($profiles, $site_id) {
                return [
                    'youtube_id' => ParseId::fromUrl($video['link']),
                    'link' => $video['link'],
                    'filename_alt_text' => $profiles['profiles'][$site_id]['data']['First Name'] . ' ' .
                        $profiles['profiles'][$site_id]['data']['Last Name'] . ' video',
                ];
            })->toArray();
        }

        if (!empty($profiles['profiles'])) {
            $profiles['profiles']['articles'] = $this->getNewsArticles($accessid, 10);
        }

        $profile = [
            'profile' =>  Arr::get($profiles['profiles'], $site_id, []),
            'courses' => Arr::get($profiles, 'courses', []),
            'articles' => Arr::get($profiles['profiles'], 'articles', []),
        ];

        // Fall back to the batch faculty image endpoint if this profile is missing a picture
        if (config('base.profile.use_global_image') && !empty($profile['profile']['data']) && empty($profile['profile']['data']['Picture'])) {
            $profile_images = $this->getProfileImages(['profiles' => [$site_id => $profile['profile']]]);
            $profile['profile'] = $profile_images['profiles'][$site_id];
        }

        return $profile;
    }

    /**
     * {@inheritdoc}
     */
    public function getNewsArticles($accessid, $limit = 10)
    {
        if (using_local_content()) {
            return app(\App\Services\ContentStore::class)->getFacultyArticles((string) $accessid, (int) $limit);
        }

        $params = [
            'perPage' =>  $limit,
            'method' => 'articles/faculty/'.$accessid,
            'env' => config('app.env'),
        ];

        // Let failures reach rememberWithFallback (don't catch them in here) so it falls back to the last good copy instead of caching no articles
        $articles = $this->rememberWithFallback('articles.'.$params['method'].md5(serialize($params)), $this->cacheTtl('articles'), function () use ($params) {
            $articles = $this->newsApi->request($params['method'], $params);

            // The news API returns false instead of throwing for some failures
            return is_array($articles) ? ($articles['data'] ?? []) : null;
        });

        return $articles;
    }

    /**
     * {@inheritdoc}
     */
    public function getFields()
    {
        return [
            // Show under the profile image
            'contact_fields' => config('base.profile.contact_fields', [
                'Curriculum Vitae',
                'Syllabi',
                'Phone',
                'Fax',
                'Email',
                'Office',
                'Website',
            ]),
            // Fields that should be displayed as a URL
            'url_fields' => config('base.profile.url_fields', [
                'Website',
            ]),
            // Show under the profile images contact fields
            'file_fields' => config('base.profile.file_fields', [
                'Curriculum Vitae',
                'Syllabi',
                'Youtube Videos',
            ]),
            // Hide these in the main tube of content
            'hidden_fields' => config('base.profile.hidden_fields', [
                'Title',
                'AccessID',
                'Suffix',
                'Honorific',
                'First Name',
                'Middle name',
                'Last Name',
                'Picture',
                'Photo Download',
                'Youtube Videos',
            ]),
            // Build the users name based on these fields
            'name_fields' => config('base.profile.name_fields', [
                'Honorific',
                'First Name',
                'Middle name',
                'Last Name',
                'Suffix',
            ]),
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function getPageTitleFromName($profile)
    {
        if (empty($profile)) {
            return '';
        }

        $name_fields = $this->getFields()['name_fields'];

        $name = collect($profile['profile']['data'])->filter(function ($value, $key) use ($name_fields) {
            return in_array($key, $name_fields) && $value != '';
        })
            ->map(function ($value, $key) {
                return $key == 'Suffix' ? ', '.$value : $value;
            })
            ->sortBy(function ($value, $key) use ($name_fields) {
                return array_search($key, $name_fields);
            })
            ->implode(' ');

        return str_replace(' ,', ',', $name);
    }

    /**
     * {@inheritdoc}
     */
    public function getBackToProfileListUrl($referer = null, $scheme = null, $host = null, $uri = null)
    {
        // Make sure the referer is coming from the site we are currently on and not the current page
        if ($referer === null
            || $referer == $scheme.'://'.$host.$uri
            || strpos($referer, $host) === false
        ) {
            return (config('base.profile_default_back_url')) ?? config('base.profile.default_back_url');
        }

        return $referer;
    }

    /**
     * {@inheritdoc}
     */
    public function getSiteID($data)
    {
        return !empty(config('base.profile.site_id')) ? config('base.profile.site_id') : $data['site']['id'];
    }

    /**
     * {@inheritdoc}
     */
    public function parseProfileConfig(array $data): void
    {
        $profile_config = [];

        if (!empty($data['data']['profile-config'])) {
            // Remove all spaces and line breaks
            $value = preg_replace('/\s*\R\s*/', '', $data['data']['profile-config']);

            // Last item cannot have comma at the end of it
            $value = preg_replace('(,})', '}', $value);

            // Parse the JSON
            if (Str::startsWith($value, '{')) {
                $profile_config = json_decode($value, true);

                if (is_array($profile_config)) {
                    if (array_key_exists('columns', $profile_config)) {
                        if (is_numeric($profile_config['columns']) && (int) $profile_config['columns'] >= 1 && (int) $profile_config['columns'] <= 4) {
                            $profile_config['columns'] = (int) $profile_config['columns'];
                        } else {
                            unset($profile_config['columns']);
                            Config::set('base.profile.columns', 4);
                        }
                    }

                    foreach ($profile_config as $key => $value) {
                        Config::set('base.profile.'.$key, $value);
                    }
                }
            }
        }

        // Legacy support for profile_group_id
        if (!empty($data['data']['profile_group_id']) && empty($profile_config['group_id'])) {
            Config::set('base.profile.group_id', $data['data']['profile_group_id']);
        }

        // Legacy support for profile_site_id
        if (!empty($data['data']['profile_site_id']) && empty($profile_config['site_id'])) {
            Config::set('base.profile.site_id', $data['data']['profile_site_id']);
        }

        // Legacy support for table_of_contents
        if (!empty($data['data']['table_of_contents']) && empty($profile_config['table_of_contents'])) {
            Config::set('base.profile.table_of_contents', $data['data']['table_of_contents']);
        }

        // Legacy support for profiles_by_accessid
        if (!empty($data['data']['profiles_by_accessid'])) {
            Config::set('base.profile.profiles_by_accessid', $data['data']['profiles_by_accessid']);
        }
    }

    /**
     * {@inheritdoc}
     */
    public function orderProfilesById($profile_listing, $profiles_by_accessid): array
    {
        $raw_accessIds = preg_split('/[,\|]+/', $profiles_by_accessid);

        $accessids = collect($raw_accessIds)
        ->map(function ($item) {
            return trim($item);
        })
        ->filter()
        ->unique()
        ->values()
        ->all();

        // Find the profiles by a specific order
        $profiles_ordered = collect($accessids)->map(function ($accessid) use ($profile_listing) {
            return collect($profile_listing)->firstWhere('data.AccessID', $accessid);
        })->filter(null);

        // Remove the profiles that we found so there aren't duplicates
        $profiles_all = collect($profile_listing)->reject(function ($profile) use ($accessids) {
            return in_array($profile['data']['AccessID'], $accessids);
        });

        return $profiles_ordered->merge($profiles_all)->toArray();
    }

    /**
     * Determine if any profile in the collection is missing its picture.
     *
     * @param array $profiles
     * @return bool
     */
    protected function hasProfilesMissingPictures(array $profiles): bool
    {
        return collect($profiles)->contains(function ($profile) {
            return empty($profile['data']['Picture']);
        });
    }

    /**
     * Fill in missing profile pictures using the batch profile image endpoint.
     *
     * @param array $profiles
     * @return array
     */
    protected function getProfileImages(array $profiles): array
    {
        $accessids = collect($profiles['profiles'])->map(function ($profile) {
            return $profile['data']['AccessID'];
        })->toArray();

        $params = [
            'method' => 'profile.users.batch',
            'accessids' => $accessids,
        ];

        $profile_images = $this->rememberWithFallback($params['method'].md5(serialize($params)), $this->cacheTtl('profile'), function () use ($params) {
            $this->wsuApi->nextRequestProduction();

            return $this->wsuApi->sendRequest($params['method'], $params);
        });

        foreach ($profiles['profiles'] as $id => $profile) {
            if (empty($profile['data']['Picture']) && !empty($profile_images[$id]['data']['Picture'])) {
                $profiles['profiles'][$id]['data']['Picture'] = $profile_images[$id]['data']['Picture'];
            }
        }

        return $profiles;
    }

    /**
     * Get unique groups from a collection of profiles.
     *
     * @param array $profiles
     * @return array
     */
    protected function getUniqueGroupsFromProfiles(array $profiles): array
    {
        return collect($profiles)
            ->filter(function ($profile) {
                return !empty($profile['groups']) && is_array($profile['groups']);
            })
            ->flatMap(function ($profile) {
                return array_values($profile['groups']);
            })
            ->unique()
            ->values()
            ->toArray();
    }
}
