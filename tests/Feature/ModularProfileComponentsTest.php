<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ModularProfileComponentsTest extends TestCase
{
    private function sampleProfile(string $accessId = 'aa1234', string $name = 'Anthony Wayne', string $title = 'General'): array
    {
        return [
            'link' => '/profile/'.$accessId,
            'full_name' => $name,
            'data' => [
                'AccessID' => $accessId,
                'Picture' => ['url' => '/images/profile.jpg'],
                'Title' => $title,
                'Email' => strtolower($accessId).'@wayne.edu',
                'Office' => '300 Prentis',
                'Phone' => '313-577-0000',
                'Department' => 'Leadership',
            ],
        ];
    }

    private function sampleBase(array $components): array
    {
        return [
            'layout' => 'main',
            'page' => [
                'title' => 'Childpage With Profiles',
                'controller' => 'ChildpageController',
                'content' => ['main' => '<p>Intro content.</p>'],
            ],
            'show_header' => false,
            'show_site_menu' => false,
            'components' => $components,
        ];
    }

    #[Test]
    public function modular_profile_listing_renders_on_childpage_without_filter_dropdown(): void
    {
        $base = $this->sampleBase([
            'profile-listing-1' => [
                'data' => [
                    $this->sampleProfile('aa1234', 'Anthony Wayne', 'General'),
                ],
                'component' => [
                    'filename' => 'profile-listing',
                    'heading' => 'Leadership Team',
                    'columns' => 3,
                    'listing_fields' => ['Title', 'Department'],
                    'containerClass' => 'profile-listing px-container mb-gutter',
                ],
            ],
        ]);

        $rendered = view('childpage', ['base' => $base])->render();

        $this->assertStringContainsString('Leadership Team', $rendered);
        $this->assertStringContainsString('grid-cols-2 md:grid-cols-3', $rendered);
        $this->assertStringNotContainsString('xl:grid-cols-4', $rendered);
        $this->assertStringContainsString('Anthony Wayne', $rendered);
        $this->assertStringContainsString('General', $rendered);
        $this->assertStringContainsString('Leadership', $rendered);
        $this->assertStringNotContainsString('View by department:', $rendered);
    }

    #[Test]
    public function modular_profile_listing_single_column_bumps_heading_level_under_component_heading(): void
    {
        $base = $this->sampleBase([
            'profile-listing-1' => [
                'data' => [
                    $this->sampleProfile('aa1234', 'Anthony Wayne', 'General'),
                ],
                'component' => [
                    'filename' => 'profile-listing',
                    'heading' => 'Leadership Team',
                    'columns' => 1,
                    'containerClass' => 'profile-listing px-container mb-gutter',
                ],
            ],
        ]);

        $rendered = view('childpage', ['base' => $base])->render();

        $this->assertStringContainsString('divide-y divide-gray-200', $rendered);
        $this->assertStringContainsString('<h3 class="text-2xl mt-0 mb-1 leading-tight font-bold">', $rendered);
    }

    #[Test]
    public function modular_directory_renders_grouped_profiles_with_nested_headings(): void
    {
        $base = $this->sampleBase([
            'directory-1' => [
                'data' => [
                    'Executive Office' => [
                        $this->sampleProfile('aa1234', 'Anthony Wayne', 'General'),
                    ],
                ],
                'component' => [
                    'filename' => 'directory',
                    'heading' => 'Department Directory',
                    'columns' => 1,
                    'listing_fields' => ['Title', 'Office'],
                    'containerClass' => 'directory px-container mb-gutter',
                ],
            ],
        ]);

        $rendered = view('childpage', ['base' => $base])->render();

        $this->assertStringContainsString('Department Directory', $rendered);
        $this->assertStringContainsString('<h3>Executive Office</h3>', $rendered);
        $this->assertStringContainsString('<h4 class="text-2xl mt-0 mb-1 leading-tight font-bold">', $rendered);
        $this->assertStringContainsString('300 Prentis', $rendered);
    }

    #[Test]
    public function modular_contact_tables_renders_custom_fields_and_scoped_toc(): void
    {
        $base = $this->sampleBase([
            'contact-tables-1' => [
                'data' => [
                    'Administration' => [
                        $this->sampleProfile('aa1234', 'Anthony Wayne', 'General'),
                    ],
                ],
                'component' => [
                    'filename' => 'contact-tables',
                    'heading' => 'Key Contacts',
                    'table_fields' => ['Title', 'Department'],
                    'table_name_link' => 'profile',
                    'toc_id' => 'contact-tables-1-contents',
                    'anchors' => ['Administration' => 'contact-tables-1-administration'],
                    'containerClass' => 'contact-tables px-container mb-gutter',
                ],
            ],
        ]);

        $rendered = view('childpage', ['base' => $base])->render();

        $this->assertStringContainsString('Key Contacts', $rendered);
        $this->assertStringContainsString('<a id="contact-tables-1-contents"></a>', $rendered);
        $this->assertStringContainsString('href="#contact-tables-1-administration"', $rendered);
        $this->assertStringContainsString('<h3 id="contact-tables-1-administration">Administration</h3>', $rendered);
        $this->assertStringContainsString('href="#contact-tables-1-contents"', $rendered);
        $this->assertStringContainsString('<th>Title</th>', $rendered);
        $this->assertStringContainsString('<th class="w-40">Department</th>', $rendered);
        $this->assertStringNotContainsString('Phone', $rendered);
        $this->assertStringContainsString('<a href="/profile/aa1234">Anthony Wayne</a>', $rendered);
    }

    #[Test]
    public function multiple_modular_profile_components_render_independently_on_same_childpage(): void
    {
        $base = $this->sampleBase([
            'profile-listing-1' => [
                'data' => [
                    $this->sampleProfile('aa1111', 'Alice Leader', 'Dean'),
                ],
                'component' => [
                    'filename' => 'profile-listing',
                    'heading' => 'Leadership',
                    'columns' => 2,
                    'listing_fields' => ['Title'],
                    'containerClass' => 'profile-listing px-container mb-gutter',
                ],
            ],
            'contact-tables-1' => [
                'data' => [
                    'Support Staff' => [
                        $this->sampleProfile('bb2222', 'Bob Staff', 'Coordinator'),
                    ],
                ],
                'component' => [
                    'filename' => 'contact-tables',
                    'heading' => 'Staff Contacts',
                    'table_fields' => ['Office', 'Phone'],
                    'table_name_link' => 'email',
                    'toc_id' => 'contact-tables-1-contents',
                    'anchors' => [],
                    'containerClass' => 'contact-tables px-container mb-gutter',
                ],
            ],
        ]);

        $rendered = view('childpage', ['base' => $base])->render();

        $this->assertStringContainsString('Alice Leader', $rendered);
        $this->assertStringContainsString('grid-cols-2', $rendered);
        $this->assertStringContainsString('Bob Staff', $rendered);
        $this->assertStringContainsString('<a href="mailto:bb2222@wayne.edu">Bob Staff</a>', $rendered);
        $this->assertStringNotContainsString('Table of contents', $rendered);
    }

    #[Test]
    public function styleguide_modular_profile_component_pages_render_successfully(): void
    {
        $this->assertEquals(200, $this->call('GET', '/styleguide/component/profilelisting')->getStatusCode());
        $this->assertEquals(200, $this->call('GET', '/styleguide/component/directory')->getStatusCode());
        $this->assertEquals(200, $this->call('GET', '/styleguide/component/contacttables')->getStatusCode());
    }
}
