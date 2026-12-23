<?php

namespace Tests\Unit\Repositories;

use PHPUnit\Framework\Attributes\Test;
use App\Repositories\ProfileRepository;
use Factories\ApiError;
use Factories\Article;
use Factories\Page;
use Factories\Profile;
use Factories\ProfileGroup;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Support\Str;
use Tests\TestCase;
use Mockery as Mockery;
use Waynestate\Api\Connector;
use Waynestate\Api\News;
use Illuminate\Support\Facades\Config;

final class ProfileRepositoryTest extends TestCase
{
    #[Test]
    public function getting_dropdown_options_should_return_options(): void
    {
        // Get a random group id
        $random_group_id = $this->faker->numberBetween(1, 9);

        // No parameters
        $options = app(ProfileRepository::class)->getDropdownOptions();
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => false], $options);

        // If user selects group
        $options = app(ProfileRepository::class)->getDropdownOptions($random_group_id);
        $this->assertEquals(['selected_group' => $random_group_id, 'hide_filtering' => false], $options);

        // If custom page fields selects the group
        $options = app(ProfileRepository::class)->getDropdownOptions(null, $random_group_id);
        $this->assertEquals(['selected_group' => $random_group_id, 'hide_filtering' => true], $options);
    }

    #[Test]
    public function getting_fields_should_return_all_types(): void
    {
        $fields = app(ProfileRepository::class)->getFields();

        $this->assertTrue(is_array($fields));
    }

    #[Test]
    public function getting_fields_should_read_from_config(): void
    {
        config([
            'base.profile.url_fields' => ['Custom URL Field'],
            'base.profile.file_fields' => ['Custom File Field'],
        ]);

        $fields = app(ProfileRepository::class)->getFields();

        $this->assertEquals(['Custom URL Field'], $fields['url_fields']);
        $this->assertEquals(['Custom File Field'], $fields['file_fields']);
    }

    #[Test]
    public function getting_page_title_should_come_from_name(): void
    {
        $returnNameFields = [
            'name_fields' => [
                'Honorific',
                'First Name',
                'Middle name',
                'Last Name',
                'Suffix',
            ],
        ];

        $return['profile']['data'] = [
            'Honorific' => 'Dr.',
            'First Name' => 'Anthony',
            'Middle name' => 'M.',
            'Last Name' => 'Wayne',
            'Suffix' => 'Jr.',
        ];

        // Mock the Connector and set the return
        $profile = Mockery::mock(ProfileRepository::class)->makePartial();
        $profile->shouldReceive('getFields')->once()->andReturn($returnNameFields);

        // Get the page title
        $pageTitle = $profile->getPageTitleFromName($return);

        // Make sure the page title equals all the name fields
        $this->assertEquals('Dr. Anthony M. Wayne, Jr.', $pageTitle);
    }

    #[Test]
    public function getting_back_to_profile_list_url_should_return_url(): void
    {
        // The default path if no referer
        $url = app(ProfileRepository::class)->getBackToProfileListUrl();
        $this->assertTrue($url == config('base.profile.default_back_url'));

        // If a referer is passed from a different domain
        $referer = $this->faker->url();
        $url = app(ProfileRepository::class)->getBackToProfileListUrl($referer, 'http', 'wayne.edu', '/');
        $this->assertTrue($url == config('base.profile.default_back_url'));

        // If a referer is passed that is the same page we are on
        $referer = $this->faker->url();
        $parsed = parse_url($referer);
        $url = app(ProfileRepository::class)->getBackToProfileListUrl($referer, $parsed['scheme'], $parsed['host'], $parsed['path']);
        $this->assertTrue($url == config('base.profile.default_back_url'));

        // If referer is passed from the same domain that the site is on
        $referer = $this->faker->url();
        $parsed = parse_url($referer);
        $url = app(ProfileRepository::class)->getBackToProfileListUrl($referer, $parsed['scheme'], $parsed['host'], $this->faker->word());
        $this->assertEquals($referer, $url);

        // Legacy support for the base.profile_default_back_url
        $legacy_back_url = 'some/other/url';
        Config::set('base.profile_default_back_url', $legacy_back_url);
        $url = app(ProfileRepository::class)->getBackToProfileListUrl();
        $this->assertEquals($legacy_back_url, $url);
    }

    #[Test]
    public function getting_dropdown_of_groups_should_contain_all_the_groups(): void
    {
        // Force this config incase it is changed
        config(['base.profile.parent_group_id' => 0]);

        // Fake return
        $return = [
            'results' => app(ProfileGroup::class)->create(5),
        ];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $dropdown = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getDropdownOfGroups($this->faker->numberBetween(1, 10));

        $this->assertArrayNotHasKey('single_group', $dropdown);
        collect($return['results'])->each(function ($item) use ($dropdown) {
            // Make sure the group exists in the dropdown array
            $this->assertTrue(in_array($item['display_name'], current($dropdown)));
        });
    }

    #[Test]
    public function getting_dropdown_of_groups_with_string_parent_group_id_should_contain_all_the_groups(): void
    {
        config(['base.profile.parent_group_id' => '0']);

        $return = [
            'results' => app(ProfileGroup::class)->create(5),
        ];

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $dropdown = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getDropdownOfGroups($this->faker->numberBetween(1, 10));

        $this->assertArrayNotHasKey('single_group', $dropdown);
        collect($return['results'])->each(function ($item) use ($dropdown) {
            $this->assertTrue(in_array($item['display_name'], current($dropdown)));
        });
    }

    #[Test]
    public function getting_dropdown_of_groups_should_only_contain_forced_groups(): void
    {
        config(['base.profile.parent_group_id' => 0]);

        $return = [
            'results' => app(ProfileGroup::class)->create(5),
        ];
        $forced_ids = array_slice(array_keys($return['results']), 0, 2);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $dropdown = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getDropdownOfGroups($this->faker->numberBetween(1, 10), implode('|', $forced_ids));

        $this->assertEqualsCanonicalizing(array_merge([''], $forced_ids), array_keys($dropdown['dropdown_groups']));
    }

    #[Test]
    public function getting_profiles_should_swap_parent_groups_for_their_children(): void
    {
        // 1 is a parent of 10 and 11, 2 has no children
        $groups = ['results' => [
            1 => ['id' => 1, 'parent_id' => 0],
            2 => ['id' => 2, 'parent_id' => 0],
            10 => ['id' => 10, 'parent_id' => 1],
            11 => ['id' => 11, 'parent_id' => 1],
        ]];

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('nextRequestProduction');
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->andReturn($groups);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::on(fn ($params) => $params['groups'] === '10|11|2'))->once()->andReturn([]);

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10), '1|2');
    }

    #[Test]
    public function getting_dropdown_of_single_group_should_contain_single_group(): void
    {
        // Force this config incase it is changed
        config(['base.profile.parent_group_id' => 0]);

        // Fake return
        $return = [
            'results' => app(ProfileGroup::class)->create(1),
        ];
        $group_id = current($return['results'])['id'];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $dropdown = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getDropdownOfGroups($this->faker->numberBetween(1, 10));

        // Make sure the single_group key exists with the ID of the group on it
        $this->assertArrayHasKey('single_group', $dropdown);
        $this->assertTrue($dropdown['single_group'] == $group_id);
    }

    #[Test]
    public function getting_profile_with_invalid_accessid_should_return_blank_array_without_calling_api(): void
    {
        $site_id = $this->faker->numberBetween(1, 10);

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldNotReceive('nextRequestProduction');
        $wsuApi->shouldNotReceive('sendRequest');

        $profileRepository = app(ProfileRepository::class, ['wsuApi' => $wsuApi]);

        $this->assertEquals(['profile' => []], $profileRepository->getProfile($site_id, "aa5629' AND (SELECT COUNT(*) FROM session = 2) AND '1'='1"));
        $this->assertEquals(['profile' => []], $profileRepository->getProfile($site_id, ''));
    }

    #[Test]
    public function getting_profile_that_doesnt_exist_should_return_blank_array(): void
    {
        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->once()->andReturn($this->noUserProfileError());
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profile = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfile($site_id, $accessid);

        $this->assertTrue(is_array($profile['profile']) && count($profile['profile']) == 0) ;
        $this->assertArrayNotHasKey('api_failed', $profile);
    }

    #[Test]
    public function getting_profile_that_doesnt_exist_should_be_cached(): void
    {
        // The local .env sets TTL=0, which would keep anything from being cached
        Config::set('cache.ttl', 60);

        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        // The mock only allows one API request
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->once()->andReturn($this->noUserProfileError());
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profileRepository = app(ProfileRepository::class, ['wsuApi' => $wsuApi]);

        $profileRepository->getProfile($site_id, $accessid);
        $profile = $profileRepository->getProfile($site_id, $accessid);

        $this->assertEmpty($profile['profile']);
        $this->assertArrayNotHasKey('api_failed', $profile);
    }

    #[Test]
    public function getting_profile_that_was_removed_should_not_fall_back_to_the_stale_copy(): void
    {
        Config::set('cache.ttl', 60);
        Config::set('cache.ttls.profile', 60);

        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        // The profile exists, then is removed after the cache expires
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->twice()->andReturn($this->existingProfile($site_id), $this->noUserProfileError());
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $profileRepository = $this->profileRepositoryWithoutArticles($wsuApi);

        $this->assertNotEmpty($profileRepository->getProfile($site_id, $accessid)['profile']);

        $this->travel(61)->seconds();

        // Triggers SWR and queues the deferred refresh that sees the profile was removed
        $profileRepository->getProfile($site_id, $accessid);
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();

        $profile = $profileRepository->getProfile($site_id, $accessid);

        $this->assertEmpty($profile['profile']);
        $this->assertArrayNotHasKey('api_failed', $profile);

        $this->travelBack();
    }

    #[Test]
    public function getting_profile_with_api_error_should_fall_back_to_the_stale_copy(): void
    {
        Config::set('cache.ttl', 60);
        Config::set('cache.ttls.profile', 60);

        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();
        // The profile exists, then the API fails after the cache expires
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->twice()->andReturn($this->existingProfile($site_id), $this->apiFailureError());
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $profileRepository = $this->profileRepositoryWithoutArticles($wsuApi);

        $existing_profile = $profileRepository->getProfile($site_id, $accessid);

        $this->travel(61)->seconds();

        $profile = $profileRepository->getProfile($site_id, $accessid);
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();

        $this->assertNotEmpty($profile['profile']);
        $this->assertEquals($existing_profile['profile'], $profile['profile']);
        $this->assertArrayNotHasKey('api_failed', $profile);

        $this->travelBack();
    }

    #[Test]
    public function getting_profile_with_api_error_and_no_stale_copy_should_flag_api_failed_and_not_be_cached(): void
    {
        Config::set('cache.ttl', 60);

        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        // The API fails once and then succeeds
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->twice()->andReturn($this->apiFailureError(), $this->existingProfile($site_id));
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $profileRepository = $this->profileRepositoryWithoutArticles($wsuApi);

        $this->assertEquals(['profile' => [], 'api_failed' => true], $profileRepository->getProfile($site_id, $accessid));

        // The error should not be cached, so the next request goes back to the API
        $profile = $profileRepository->getProfile($site_id, $accessid);

        $this->assertNotEmpty($profile['profile']);
        $this->assertArrayNotHasKey('api_failed', $profile);
    }

    #[Test]
    public function getting_profile_that_exists_should_return_two_arrays(): void
    {
        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        // Fake return
        $return = [
            'profiles' => [$site_id => []],
            'courses' => [],
        ];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profile = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfile($site_id, $accessid);

        $this->assertTrue(is_array($profile['profile']) && is_array($profile['courses'])) ;
    }

    #[Test]
    public function getting_profiles_with_api_error_should_return_blank_array(): void
    {
        // Fake return
        $return = app(ApiError::class)->create(1, true);

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10));

        // Since the API returned an error we shouldn't have any profiles
        $this->assertEmpty($profiles['profiles']);
    }

    #[Test]
    public function getting_profiles_should_append_link(): void
    {
        // Fake return
        $return = app(Profile::class)->create(5);

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10));

        collect($profiles['profiles'])->each(function ($item) {
            $this->assertTrue(!empty($item['link']));
        });
    }

    #[Test]
    public function getting_profiles_should_append_full_name(): void
    {
        // Fake return
        $return = app(Profile::class)->create(5);

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        // Ensure the full name function requires a profile
        $blank_full_name = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getPageTitleFromName([]);
        $this->assertTrue(empty($blank_full_name));

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10));

        collect($profiles['profiles'])->each(function ($item) {
            $this->assertTrue(!empty($item['full_name']));
        });
    }

    #[Test]
    public function getting_profiles_with_missing_pictures_should_fill_them_in_from_batch_endpoint_when_use_global_image_is_enabled(): void
    {
        Config::set('base.profile.use_global_image', true);

        // Fake return with the picture missing from one profile
        $return = app(Profile::class)->create(3);
        $missing_id = array_key_first($return);
        $return[$missing_id]['data']['Picture'] = '';
        $access_id = $return[$missing_id]['data']['AccessID'];

        $batch_return = [
            $missing_id => ['data' => ['Picture' => ['url' => '/global/picture.jpg']]],
        ];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.batch', Mockery::on(function ($params) use ($access_id) {
            return in_array($access_id, $params['accessids']);
        }))->once()->andReturn($batch_return);
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10));

        $this->assertEquals(['url' => '/global/picture.jpg'], $profiles['profiles'][$missing_id]['data']['Picture']);
    }

    #[Test]
    public function getting_profiles_with_all_pictures_present_should_not_call_batch_endpoint(): void
    {
        Config::set('base.profile.use_global_image', true);

        // Fake return where every profile already has a picture
        $return = app(Profile::class)->create(3);

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.batch', Mockery::any())->never();
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10));
    }

    #[Test]
    public function getting_profiles_with_missing_pictures_should_not_call_batch_endpoint_when_use_global_image_is_disabled(): void
    {
        Config::set('base.profile.use_global_image', false);

        // Fake return with the picture missing from one profile
        $return = app(Profile::class)->create(3);
        $missing_id = array_key_first($return);
        $return[$missing_id]['data']['Picture'] = '';

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.batch', Mockery::any())->never();
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfiles($this->faker->numberBetween(1, 10));

        $this->assertEquals('', $profiles['profiles'][$missing_id]['data']['Picture']);
    }

    #[Test]
    public function getting_profile_with_missing_picture_should_fill_it_in_from_batch_endpoint_when_use_global_image_is_enabled(): void
    {
        Config::set('base.profile.use_global_image', true);

        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        $profile = app(Profile::class)->create(1, true);
        $profile['data']['AccessID'] = $accessid;
        $profile['data']['Picture'] = '';

        $return = [
            'profiles' => [$site_id => $profile],
            'courses' => [],
        ];

        $batch_return = [
            $site_id => ['data' => ['Picture' => ['url' => '/global/picture.jpg']]],
        ];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.batch', Mockery::type('array'))->once()->andReturn($batch_return);
        $wsuApi->shouldReceive('nextRequestProduction')->twice();

        $result = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfile($site_id, $accessid);

        $this->assertEquals(['url' => '/global/picture.jpg'], $result['profile']['data']['Picture']);
    }

    #[Test]
    public function getting_profile_with_missing_picture_should_not_call_batch_endpoint_when_use_global_image_is_disabled(): void
    {
        Config::set('base.profile.use_global_image', false);

        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->word();

        $profile = app(Profile::class)->create(1, true);
        $profile['data']['AccessID'] = $accessid;
        $profile['data']['Picture'] = '';

        $return = [
            'profiles' => [$site_id => $profile],
            'courses' => [],
        ];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.batch', Mockery::any())->never();
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $result = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfile($site_id, $accessid);

        $this->assertEquals('', $result['profile']['data']['Picture']);
    }

    #[Test]
    public function getting_profile_group_ids_should_return_correct_string(): void
    {
        // Fake a dropdown array of group_id => group name
        $limit = $this->faker->numberBetween(1, 10);
        $dropdown = $this->faker->words($limit, false);

        // If no forced ID and no selection has been made the result should be all group_ids from the dropdown
        $group_ids = app(ProfileRepository::class)->getGroupIds(null, null, $dropdown);
        $this->assertEquals(implode('|', array_keys($dropdown)), $group_ids);

        // Forcing a group ID
        $forced_id = $this->faker->numberBetween(0, $limit - 1);
        $group_ids = app(ProfileRepository::class)->getGroupIds(null, $forced_id, $dropdown);
        $this->assertEquals($forced_id, $group_ids);

        // Selected from the dropdown
        $selected = array_rand($dropdown, 1);
        $group_ids = app(ProfileRepository::class)->getGroupIds($selected, null, $dropdown);
        $this->assertEquals($selected, $group_ids);
    }

    #[Test]
    public function getting_group_ids_should_narrow_multiple_forced_ids_to_the_selection(): void
    {
        $repository = app(ProfileRepository::class);

        $this->assertEquals('1000|1001', $repository->getGroupIds(null, '1000|1001', []));
        $this->assertEquals('1001', $repository->getGroupIds('1001', '1000|1001', []));
        $this->assertEquals('1000|1001', $repository->getGroupIds('2000', '1000|1001', []));
        $this->assertEquals('1000', $repository->getGroupIds('1001', '1000', []));
    }

    #[Test]
    public function getting_group_ids_with_invalid_selected_group_should_fall_back_to_all_groups(): void
    {
        $repository = app(ProfileRepository::class);
        $dropdown = ['' => 'All Profiles', 1000 => 'A', 1001 => 'B'];

        $this->assertEquals(
            '|1000|1001',
            $repository->getGroupIds('2606" and extractvalue(1,concat(1,(select concat(0x7e,exp(1)))))and"1"="1', null, $dropdown)
        );
        $this->assertEquals('1000|1001', $repository->getGroupIds('1000|1001', null, $dropdown));
        $this->assertEquals('1000|1001', $repository->getGroupIds('1000,1001', null, $dropdown));
    }

    #[Test]
    public function profiles_should_be_grouped(): void
    {
        // Force this config incase it is changed
        config(['base.profile.parent_group_id' => 0]);

        // Mock the user listing
        $return_user_listing = app(Profile::class)->create(10);
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return_user_listing);

        // The Profile factory creates groups. We need those values rather than factoring more groups that users aren't in.
        $return_group_listing['results'] = collect($return_user_listing)
            ->map(function ($item, $key) {
                return [
                    'parent_id' => 0,
                    'display_order' => $key,
                    'display_name' => collect($item['groups'])->first(),
                ];
            })
            ->toArray();

        // Mock the groups listing
        // Once for the dropdown and once to expand parent groups
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->twice()->andReturn($return_group_listing);
        $wsuApi->shouldReceive('nextRequestProduction')->times(3);

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfilesByGroup($this->faker->numberBetween(1, 10));

        // Make sure the root keys are all of the groups
        collect($return_group_listing['results'])->each(function ($item) use ($profiles) {
            $this->assertTrue(array_key_exists($item['display_name'], $profiles['profiles']));
        });
    }

    #[Test]
    public function profiles_by_group_should_expand_parent_heading_groups_into_child_groups_in_display_order(): void
    {
        config(['base.profile.parent_group_id' => 0]);

        $return_group_listing = [
            'results' => [
                10 => [
                    'id' => 10,
                    'parent_id' => 0,
                    'display_order' => 1,
                    'display_name' => 'Departments',
                ],
                11 => [
                    'id' => 11,
                    'parent_id' => 10,
                    'display_order' => 2,
                    'display_name' => 'Staff',
                ],
                12 => [
                    'id' => 12,
                    'parent_id' => 10,
                    'display_order' => 1,
                    'display_name' => 'Faculty',
                ],
                20 => [
                    'id' => 20,
                    'parent_id' => 0,
                    'display_order' => 2,
                    'display_name' => 'Emeritus',
                ],
            ],
        ];

        $return_user_listing = [
            [
                'data' => ['AccessID' => 'aa0001', 'First Name' => 'Alice', 'Last Name' => 'Faculty'],
                'groups' => [12 => 'Faculty'],
            ],
            [
                'data' => ['AccessID' => 'aa0002', 'First Name' => 'Bob', 'Last Name' => 'Staff'],
                'groups' => [11 => 'Staff'],
            ],
            [
                'data' => ['AccessID' => 'aa0003', 'First Name' => 'Carol', 'Last Name' => 'Emeritus'],
                'groups' => [20 => 'Emeritus'],
            ],
        ];

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->twice()->andReturn($return_group_listing);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::on(function ($params) {
            return $params['groups'] === '11|12|20' || $params['groups'] === '12|11|20';
        }))->once()->andReturn($return_user_listing);
        $wsuApi->shouldReceive('nextRequestProduction')->times(3);

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfilesByGroup(1561);

        $this->assertEquals(['Faculty', 'Staff', 'Emeritus'], array_keys($profiles['profiles']));
        $this->assertArrayHasKey('aa0001', $profiles['profiles']['Faculty']);
        $this->assertArrayHasKey('aa0002', $profiles['profiles']['Staff']);
        $this->assertArrayHasKey('aa0003', $profiles['profiles']['Emeritus']);
    }

    #[Test]
    public function profile_group_ids_should_return_ordered_array(): void
    {
        // Mock the user listing
        $return_user_listing = app(Profile::class)->create(10);

        $groups = collect($return_user_listing)->map(function ($item) {
            return array_shift($item['groups']);
        })->unique()->reverse()->toArray();

        $piped_groups = implode('|', array_keys($groups));

        $return_user_listing = collect($return_user_listing)->mapWithKeys(function ($item, $key) use ($groups) {
            $group_id = array_search($item['groups'][0], $groups);
            $item['groups'] = [$group_id => $item['groups'][0]];

            return [$key => $item];
        });

        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.listing', Mockery::type('array'))->once()->andReturn($return_user_listing);

        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profiles = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfilesByGroupOrder($this->faker->numberBetween(1, 10), $piped_groups);

        $this->assertEquals(array_values($groups), array_values(array_keys($profiles['profiles'])));

        $this->assertEquals(array_values($groups), array_values(array_keys($profiles['anchors'])));

        foreach ($profiles['anchors'] as $key => $slug) {
            $this->assertEquals($slug, Str::slug($key));
        }
    }

    #[Test]
    public function getting_profile_site_id_should_return_the_correct_site_id_based_on_custom_field(): void
    {
        // Mock WSU API
        $wsuApi = Mockery::mock(Connector::class);

        // Create a fake data request for custom page field data
        $profile_site_id = $this->faker->numberBetween(1, 1000);
        $custom_field_page = app(Page::class)->create(1, true, [
            'data' => [
                'profile_site_id' => $profile_site_id,
            ],
        ]);

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($custom_field_page);

        $return_profile_site_id = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getSiteID($custom_field_page);
        $this->assertEquals($profile_site_id, $return_profile_site_id);

        // Create a fake data request for site config people id
        $site_config_page = app(Page::class)->create(1, true);
        $cms_site_id = $site_config_page['site']['id'];

        // Reset the profile_site_id
        Config::set('base.profile.site_id', null);

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($site_config_page);
        $return_cms_site_id = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getSiteID($site_config_page);

        $this->assertEquals($cms_site_id, $return_cms_site_id);
    }

    #[Test]
    public function getting_profile_should_get_articles(): void
    {
        // Fake return
        $return = app(Article::class)->create(5);

        // Mock the connector and set the return
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andReturn($return);

        // Get the articles
        $articles = app(ProfileRepository::class, ['newsApi' => $newsApi])->getNewsArticles('aa0000');

        $this->assertEquals($return['data'], $articles);
    }

    #[Test]
    public function getting_profile_articles_should_be_empty_if_exception_was_thrown(): void
    {
        // Mock the connector and set the return
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andThrow(new TransferException('test'));

        // Get the articles
        $articles = app(ProfileRepository::class, ['newsApi' => $newsApi])->getNewsArticles('aa0000');

        $this->assertEmpty($articles);
    }

    #[Test]
    public function getting_profile_should_get_youtube_videos(): void
    {
        $site_id = $this->faker->numberBetween(1, 10);
        $accessid = $this->faker->randomLetter().$this->faker->randomLetter().$this->faker->randomNumber(4, true);

        $profile = app(Profile::class)->create(1, true);
        $profile['data']['AccessID'] = $accessid;

        // Fake return
        $return = [
            'profiles' => [$site_id => $profile],
            'courses' => [],
        ];

        // Mock the Connector and set the return
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.users.view', Mockery::type('array'))->once()->andReturn($return);
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $profile = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getProfile($site_id, $accessid);

        $this->assertTrue(is_array($profile['profile']['data']['Youtube Videos']));

        foreach ($profile['profile']['data']['Youtube Videos'] as $video) {
            $this->assertTrue(array_key_exists('youtube_id', $video));
        }
    }

    #[Test]
    public function get_profile_config_with_json_array(): void
    {
        $site_id = $this->faker->numberBetween(1, 10);
        $group_id = $this->faker->numberBetween(1, 10);

        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ProfileController',
            ],
            'data' => [
                'profile-config' => json_encode([
                    'site_id' => $site_id,
                ]),
                'profile_group_id' => $group_id,
                'table_of_contents' => 'hide',
                'profile_site_id' => $site_id,
            ],
        ]);

        $wsuApi = Mockery::mock(Connector::class);

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($data);

        $this->assertEquals($site_id, config('base.profile.site_id'));
        $this->assertEquals($group_id, config('base.profile.group_id'));
    }

    #[Test]
    public function get_profile_config_should_set_use_global_image_from_json_config(): void
    {
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ProfileController',
            ],
            'data' => [
                'profile-config' => json_encode([
                    'use_global_image' => true,
                ]),
            ],
        ]);

        $wsuApi = Mockery::mock(Connector::class);

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($data);

        $this->assertTrue(config('base.profile.use_global_image'));
    }

    #[Test]
    public function get_profile_config_should_set_custom_fields_from_json_config(): void
    {
        $data = app(Page::class)->create(1, true, [
            'page' => [
                'controller' => 'ProfileController',
            ],
            'data' => [
                'profile-config' => json_encode([
                    'listing_fields' => ['Title', 'Email', 'Website'],
                    'url_fields' => ['Website', 'Lab'],
                    'file_fields' => ['Curriculum Vitae', 'Syllabi'],
                ]),
            ],
        ]);

        $wsuApi = Mockery::mock(Connector::class);

        app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($data);

        $this->assertEquals(['Title', 'Email', 'Website'], config('base.profile.listing_fields'));
        $this->assertEquals(['Website', 'Lab'], config('base.profile.url_fields'));
        $this->assertEquals(['Curriculum Vitae', 'Syllabi'], config('base.profile.file_fields'));
    }

    #[Test]
    public function get_profile_config_should_set_columns_from_json_config_when_valid_or_default_to_four(): void
    {
        $wsuApi = Mockery::mock(Connector::class);

        // Test valid column numbers 1-4
        foreach ([1, 2, 3, 4] as $columns) {
            Config::set('base.profile.columns', 4);
            $data = app(Page::class)->create(1, true, [
                'data' => [
                    'profile-config' => json_encode(['columns' => $columns]),
                ],
            ]);

            app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($data);
            $this->assertSame($columns, config('base.profile.columns'));
        }

        // Test invalid column values are ignored / keep default 4
        foreach ([0, 5, -1, 'invalid', null] as $invalidColumns) {
            Config::set('base.profile.columns', 4);
            $data = app(Page::class)->create(1, true, [
                'data' => [
                    'profile-config' => json_encode(['columns' => $invalidColumns]),
                ],
            ]);

            app(ProfileRepository::class, ['wsuApi' => $wsuApi])->parseProfileConfig($data);
            $this->assertSame(4, config('base.profile.columns'));
        }
    }

    #[Test]
    public function getting_dropdown_options_should_hide_filtering_when_all_profiles_in_same_group(): void
    {
        // Test with profiles all in the same group
        $profiles_same_group = [
            'profiles' => [
                ['groups' => ['1' => 'Engineering']],
                ['groups' => ['1' => 'Engineering']],
                ['groups' => ['1' => 'Engineering']],
            ],
        ];

        $options = app(ProfileRepository::class)->getDropdownOptions(null, null, $profiles_same_group);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => true], $options);

        // Test with profiles in multiple groups
        $profiles_multiple_groups = [
            'profiles' => [
                ['groups' => ['1' => 'Engineering']],
                ['groups' => ['2' => 'Business']],
                ['groups' => ['1' => 'Engineering']],
            ],
        ];

        $options = app(ProfileRepository::class)->getDropdownOptions(null, null, $profiles_multiple_groups);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => false], $options);

        // Test with empty profiles array
        $profiles_empty = ['profiles' => []];
        $options = app(ProfileRepository::class)->getDropdownOptions(null, null, $profiles_empty);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => false], $options);

        // Test with profiles that have no groups
        $profiles_no_groups = [
            'profiles' => [
                ['data' => ['name' => 'John Doe']],
                ['groups' => []],
            ],
        ];

        $options = app(ProfileRepository::class)->getDropdownOptions(null, null, $profiles_no_groups);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => true], $options);

        // Test that forced group ID still takes precedence
        $random_group_id = $this->faker->numberBetween(1, 9);
        $options = app(ProfileRepository::class)->getDropdownOptions(null, $random_group_id, $profiles_multiple_groups);
        $this->assertEquals(['selected_group' => $random_group_id, 'hide_filtering' => true], $options);

        // Multiple forced group IDs show the dropdown when profiles span groups
        $options = app(ProfileRepository::class)->getDropdownOptions(null, '1|2', $profiles_multiple_groups);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => false], $options);

        // A selection within the forced group IDs stays selected
        $options = app(ProfileRepository::class)->getDropdownOptions(2, '1|2', $profiles_same_group);
        $this->assertEquals(['selected_group' => 2, 'hide_filtering' => false], $options);

        // A selection outside the forced group IDs is ignored
        $options = app(ProfileRepository::class)->getDropdownOptions(3, '1|2', $profiles_multiple_groups);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => false], $options);

        // Multiple forced group IDs hide the dropdown when profiles share one group
        $options = app(ProfileRepository::class)->getDropdownOptions(null, '1|2', $profiles_same_group);
        $this->assertEquals(['selected_group' => null, 'hide_filtering' => true], $options);
    }

    #[Test]
    public function getting_unique_groups_from_profiles_should_return_unique_group_names(): void
    {
        $repository = app(ProfileRepository::class);

        // Test with profiles having multiple groups
        $profiles_multiple_groups = [
            ['groups' => ['1' => 'Engineering', '2' => 'Computer Science']],
            ['groups' => ['2' => 'Computer Science', '3' => 'Mathematics']],
            ['groups' => ['1' => 'Engineering']],
        ];

        // Use reflection to access the protected method
        $reflection = new \ReflectionClass($repository);
        $method = $reflection->getMethod('getUniqueGroupsFromProfiles');
        $method->setAccessible(true);

        $unique_groups = $method->invokeArgs($repository, [$profiles_multiple_groups]);
        $expected = ['Engineering', 'Computer Science', 'Mathematics'];

        $this->assertCount(3, $unique_groups);
        $this->assertEquals($expected, array_values($unique_groups));

        // Test with profiles all in same group
        $profiles_same_group = [
            ['groups' => ['1' => 'Engineering']],
            ['groups' => ['1' => 'Engineering']],
            ['groups' => ['1' => 'Engineering']],
        ];

        $unique_groups = $method->invokeArgs($repository, [$profiles_same_group]);
        $this->assertCount(1, $unique_groups);
        $this->assertEquals(['Engineering'], $unique_groups);

        // Test with profiles having no groups or invalid groups
        $profiles_no_groups = [
            ['data' => ['name' => 'John Doe']],
            ['groups' => []],
            ['groups' => null],
        ];

        $unique_groups = $method->invokeArgs($repository, [$profiles_no_groups]);
        $this->assertCount(0, $unique_groups);
        $this->assertEquals([], $unique_groups);

        // Test with empty profiles array
        $unique_groups = $method->invokeArgs($repository, [[]]);
        $this->assertCount(0, $unique_groups);
        $this->assertEquals([], $unique_groups);
    }

    #[Test]
    public function order_profiles_by_accessid_can_be_set_in_custom_field(): void
    {
        // Create mock profiles data
        $profile_listing = app(Profile::class)->create(5);

        // Get AccessIDs and create a custom order
        $access_ids = collect($profile_listing)->pluck('data.AccessID')->toArray();
        $profiles_by_accessid = implode('|', array_reverse($access_ids));

        // Page field override
        $data['data']['profiles_by_accessid'] = $profiles_by_accessid;

        // Parse the profile config for the page
        $profileRepository = app(ProfileRepository::class);
        $profileRepository->parseProfileConfig($data);

        // Ensure the config value is set
        $this->assertEquals($profiles_by_accessid, config('base.profile.profiles_by_accessid'));
    }

    #[Test]
    public function ordered_profiles_by_id_should_return_in_requested_order_without_duplicates_for_pipes_and_commas(): void
    {
        // Create 6 real profiles using the factory (matches production shape)
        $profile_listing = app(Profile::class)->create(6);

        // Grab AccessIDs from the listing
        $access_ids = collect($profile_listing)->pluck('data.AccessID')->values()->all();

        // Randomize deterministically so the test is repeatable
        $shuffled = $access_ids;
        mt_srand(12345);
        shuffle($shuffled);

        // We'll request a subset, and intentionally include a duplicate and a nonexistent ID
        $requested = array_slice($shuffled, 0, 4);
        $requested_with_dupe_and_unknown = array_merge($requested, [$requested[1]], ['aa9999']);

        $pipe_input  = implode('|', $requested_with_dupe_and_unknown);
        $comma_input = implode(',', $requested_with_dupe_and_unknown);

        $repo = app(ProfileRepository::class);

        // Run for both delimiters
        $result_pipe  = $repo->orderProfilesById($profile_listing, $pipe_input);
        $result_comma = $repo->orderProfilesById($profile_listing, $comma_input);

        // Expected: requested (deduped, unknown removed) first, then the rest in original listing order
        $expected_requested_unique = collect($requested)->unique()->values()->all();
        $expected_rest = collect($access_ids)->reject(fn ($id) => in_array($id, $expected_requested_unique, true))->values()->all();
        $expected_all = array_merge($expected_requested_unique, $expected_rest);

        // Assert ordering for pipe
        $this->assertEquals(
            $expected_all,
            collect($result_pipe)->pluck('data.AccessID')->values()->all()
        );

        // Assert ordering for comma
        $this->assertEquals(
            $expected_all,
            collect($result_comma)->pluck('data.AccessID')->values()->all()
        );

        // Assert no duplicates (pipe)
        $pipe_ids = collect($result_pipe)->pluck('data.AccessID')->values()->all();
        $this->assertCount(count($pipe_ids), array_unique($pipe_ids));

        // Assert no duplicates (comma)
        $comma_ids = collect($result_comma)->pluck('data.AccessID')->values()->all();
        $this->assertCount(count($comma_ids), array_unique($comma_ids));
    }

    /**
     * The API's answer for a profile that doesn't exist.
     */
    private function noUserProfileError(): array
    {
        return ['error' => ['code' => '101', 'field' => 'accessid', 'message' => 'No user profile.']];
    }

    /**
     * The Connector's response when the API fails.
     */
    private function apiFailureError(): array
    {
        return ['error' => ['code' => 429, 'field' => '', 'message' => 'Rate limit exceeded (HTTP 429)']];
    }

    /**
     * The API's answer for a profile that exists.
     */
    private function existingProfile(int $site_id): array
    {
        return [
            'profiles' => [$site_id => app(Profile::class)->create(1, true)],
            'courses' => [],
        ];
    }

    /**
     * A profile repository whose news API returns no articles.
     */
    private function profileRepositoryWithoutArticles(Connector $wsuApi): ProfileRepository
    {
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->andReturn(['data' => []]);

        return app(ProfileRepository::class, ['wsuApi' => $wsuApi, 'newsApi' => $newsApi]);
    }

    #[Test]
    public function getting_dropdown_of_groups_with_api_error_and_no_stale_copy_should_only_contain_all_profiles(): void
    {
        $wsuApi = Mockery::mock(Connector::class);
        $wsuApi->shouldReceive('sendRequest')->with('profile.groups.listing', Mockery::type('array'))->once()->andReturn($this->apiFailureError());
        $wsuApi->shouldReceive('nextRequestProduction')->once();

        $dropdown = app(ProfileRepository::class, ['wsuApi' => $wsuApi])->getDropdownOfGroups($this->faker->numberBetween(1, 10));

        $this->assertEquals(['' => 'All Profiles'], $dropdown['dropdown_groups']);
    }

    #[Test]
    public function getting_profile_articles_with_exception_should_fall_back_to_last_good_articles(): void
    {
        Config::set('cache.ttl', 60);

        $return = app(Article::class)->create(5);

        // Mock the News API to succeed once and then fail
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->twice()->andReturnUsing(
            fn () => $return,
            fn () => throw new TransferException('API is down')
        );

        $profileRepository = app(ProfileRepository::class, ['newsApi' => $newsApi]);

        $profileRepository->getNewsArticles('aa0000');

        // Expire the good copy so the next request triggers a deferred refresh that fails
        $this->travel(61)->seconds();

        $this->assertEquals($return['data'], $profileRepository->getNewsArticles('aa0000'));
        app(\Illuminate\Support\Defer\DeferredCallbackCollection::class)->invoke();
        $this->assertEquals($return['data'], $profileRepository->getNewsArticles('aa0000'));

        $this->travelBack();
    }

    #[Test]
    public function getting_profile_articles_with_exception_should_not_be_cached(): void
    {
        Config::set('cache.ttl', 60);

        $return = app(Article::class)->create(5);

        // Mock the News API to fail once, fail without throwing, and then succeed
        $newsApi = Mockery::mock(News::class);
        $newsApi->shouldReceive('request')->times(3)->andReturnUsing(
            fn () => throw new TransferException('API is down'),
            fn () => false,
            fn () => $return
        );

        $profileRepository = app(ProfileRepository::class, ['newsApi' => $newsApi]);

        $this->assertEmpty($profileRepository->getNewsArticles('aa0000'));
        $this->assertEmpty($profileRepository->getNewsArticles('aa0000'));

        // Neither failure should be cached, so the next request goes back to the API
        $this->assertEquals($return['data'], $profileRepository->getNewsArticles('aa0000'));
    }
}
