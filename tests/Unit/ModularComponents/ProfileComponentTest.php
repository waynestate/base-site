<?php

namespace Tests\Unit\ModularComponents;

use App\ModularComponents\ProfileComponent;
use Contracts\Repositories\ProfileRepositoryContract;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProfileComponentTest extends TestCase
{
    #[Test]
    public function profile_listing_resolves_profiles_and_validates_columns(): void
    {
        $profiles = [
            ['full_name' => 'Alpha', 'data' => ['AccessID' => 'aa0001']],
            ['full_name' => 'Beta', 'data' => ['AccessID' => 'aa0002']],
        ];

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getProfiles')
            ->with(5, '10|20', 'sub/')
            ->once()
            ->andReturn(['profiles' => $profiles]);
        $profileRepo->shouldReceive('orderProfilesById')
            ->with($profiles, 'aa0002')
            ->once()
            ->andReturn([$profiles[1], $profiles[0]]);

        $component = new ProfileComponent($profileRepo);

        $result = $component->resolve('profile-listing-1', [
            'filename' => 'profile-listing',
            'site_id' => 5,
            'group_id' => '10|20',
            'profiles_by_accessid' => 'aa0002',
            'columns' => 2,
        ], [
            'site' => ['id' => 1, 'subsite-folder' => 'sub/'],
        ]);

        $this->assertEquals('aa0002', $result['data'][0]['data']['AccessID']);
        $this->assertEquals(2, $result['component']['columns']);
    }

    #[Test]
    public function contact_tables_builds_scoped_anchors_and_respects_hide_toc(): void
    {
        $grouped = [
            'Faculty' => [['full_name' => 'Alpha', 'data' => ['AccessID' => 'aa0001']]],
        ];

        $profileRepo = Mockery::mock(ProfileRepositoryContract::class);
        $profileRepo->shouldReceive('getProfilesByGroup')
            ->with(1, '')
            ->twice()
            ->andReturn(['profiles' => $grouped]);

        $component = new ProfileComponent($profileRepo);

        $withToc = $component->resolve('contact-tables-1', [
            'filename' => 'contact-tables',
        ], [
            'site' => ['id' => 1, 'subsite-folder' => ''],
        ]);

        $withoutToc = $component->resolve('contact-tables-2', [
            'filename' => 'contact-tables',
            'table_of_contents' => 'hide',
        ], [
            'site' => ['id' => 1, 'subsite-folder' => ''],
        ]);

        $this->assertEquals('contact-tables-1-contents', $withToc['component']['toc_id']);
        $this->assertEquals(['Faculty' => 'contact-tables-1-faculty'], $withToc['component']['anchors']);
        $this->assertEquals([], $withoutToc['component']['anchors']);
    }
}
