<?php

namespace App\ModularComponents;

use Contracts\Repositories\ProfileRepositoryContract;
use Illuminate\Support\Str;

class ProfileComponent implements ModularComponent
{
    public function __construct(
        protected ProfileRepositoryContract $profile
    ) {
    }

    /**
     * {@inheritdoc}
     */
    public function resolve(string $name, array $component, array $base): array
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
}
