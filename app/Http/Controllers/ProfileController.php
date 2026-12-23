<?php

/*
* Status: Public
* Description: Profile Template
* Default: false
*/

namespace App\Http\Controllers;

use Illuminate\View\View;
use Contracts\Repositories\ProfileRepositoryContract;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /** @var ProfileRepositoryContract */
    protected $profile;

    /**
     * Construct the controller.
     */
    public function __construct(ProfileRepositoryContract $profile)
    {
        $this->profile = $profile;
    }

    /**
     * Display profile listing view.
     */
    public function index(Request $request): View
    {
        // Parse profile config from custom fields
        $this->profile->parseProfileConfig($request->data['base']);

        // Determine what site to pull profiles from
        $site_id = $this->profile->getSiteID($request->data['base']);

        // Determine if we are forcing the profiles from custom page data
        $forced_profile_group_id = config('base.profile.group_id');

        // Get the groups for the dropdown, limited to any forced groups
        $dropdown_groups = $this->profile->getDropdownOfGroups($site_id, $forced_profile_group_id);

        // Set the selected group
        $selected_group = $request->query('group') !== '' ? $request->query('group') : null;
        // Normalize selected group to int|null for dropdown options (handles arrays or non-numeric)
        $selected_group_id = is_array($selected_group) ? null : (is_numeric($selected_group) ? (int) $selected_group : null);
        // Normalize for getGroupIds: string|null
        $selected_group_str = is_array($selected_group) ? null : ($selected_group !== null ? (string) $selected_group : null);
        // Normalize forced group id for both methods
        $forced_profile_group_id_str = $forced_profile_group_id !== null ? (string) $forced_profile_group_id : null;

        // Determine which group(s) to filter by
        /** @var array $dropdown_groups_arr */
        $dropdown_groups_arr = $dropdown_groups['dropdown_groups'] ?? [];
        $group_ids = $this->profile->getGroupIds($selected_group_str, $forced_profile_group_id_str, $dropdown_groups_arr);

        // Get the profiles
        $profiles = $this->profile->getProfiles($site_id, $group_ids, $request->data['base']['site']['subsite-folder'] ?? null);

        // Order specific profiles first
        if (!empty(config('base.profile.profiles_by_accessid')) && !empty($profiles['profiles'])) {
            $profiles['profiles'] = $this->profile->orderProfilesById($profiles['profiles'], config('base.profile.profiles_by_accessid'));
        }

        // Get the options for the dropdown (pass profiles to determine if filtering should be hidden)
        $dropdown_group_options = $this->profile->getDropdownOptions($selected_group_id, $forced_profile_group_id_str, $profiles);

        // Allow the page to always hide the dropdown
        if (config('base.profile.group_filter') === 'hide') {
            $dropdown_group_options['hide_filtering'] = true;
        }

        // Disable hero images
        $request->data['base']['hero'] = false;

        return view('profile-listing', merge($request->data, $profiles, $dropdown_groups, $dropdown_group_options));
    }

    /**
     * Display the individual profile view.
     *
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     * @throws \Symfony\Component\HttpKernel\Exception\NotFoundHttpException
     */
    public function show(Request $request): View
    {
        $accessid = $request->route('accessid');

        if (! is_string($accessid) || ! preg_match('/^[a-zA-Z0-9]+$/', $accessid)) {
            abort(404);
        }

        // Parse profile config from custom fields
        $this->profile->parseProfileConfig($request->data['base']);

        // Determine what site to pull profiles from
        $site_id = $this->profile->getSiteID($request->data['base']);

        // Get the profile information
        $profile = $this->profile->getProfile($site_id, $accessid);

        // An API failure isn't a missing profile, so signal a temporary outage instead of a 404 or 500
        if (!empty($profile['api_failed'])) {
            abort(503, '', ['Retry-After' => 300]);
        }

        // Make sure the profile exists
        if (empty($profile['profile'])) {
            abort(404);
        }

        // Re-label future and current semesters
        if (!empty($profile['courses'])) {
            foreach ($profile['courses'] as $semester => $courses) {
                // Dedupe courses per-semester
                $courses = collect($courses)->unique(function ($item) {
                    return $item['short_code'].$item['course_number'];
                })->toArray();

                $semester_start = reset($courses)['start_date'];
                $semester_end = reset($courses)['end_date'];

                if ($semester_start > date('Y-m-d')) {
                    $profile['courses'][$semester . ' (future)'] = $courses;
                    unset($profile['courses'][$semester]);
                } elseif ($semester_start <= date('Y-m-d') && $semester_end >= date('Y-m-d')) {
                    $profile['courses'][$semester . ' (current)'] = $courses;
                    unset($profile['courses'][$semester]);
                } else {
                    // To keep the original descending order
                    unset($profile['courses'][$semester]);
                    $profile['courses'][$semester] = $courses;
                }
            }
        }

        // Get the fields to display
        $fields = $this->profile->getFields();

        // Change page title to profile name
        $request->data['base']['page']['title'] = $this->profile->getPageTitleFromName(['profile' => $profile['profile']]);
        $request->data['base']['page']['canonical'] = $request->data['base']['server']['url'] ?? '';

        // Set the back URL
        $request->data['back_url'] = $this->profile->getBackToProfileListUrl($request->server->get('HTTP_REFERER'), $request->server->get('REQUEST_SCHEME'), $request->server->get('HTTP_HOST'), $request->server->get('REQUEST_URI'));

        // Make it a full width view
        $request->data['base']['show_site_menu'] = false;

        // Disable hero images
        $request->data['base']['hero'] = false;

        return view('profile-view', merge($request->data, $profile, $fields));
    }
}
