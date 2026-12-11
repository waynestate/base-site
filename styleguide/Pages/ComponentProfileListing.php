<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentProfileListing extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'title' => 'Profile listing',
                'id' => 127100,
                'content' => [
                    'main' => '<p>Embed a profile listing anywhere on a page without the department filter dropdown using a <code>modular-profile-listing</code> custom page field.</p>
                    <table class="mt-2">
                        <thead>
                            <tr>
                                <th>Page field</th>
                                <th>Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><pre class="w-full">modular-profile-listing-1</pre></td>
                                <td>
<pre class="w-full" tabindex="0">
{
"heading": "Leadership",
"site_id": 000000,
"group_id": "1234,5678",
"profiles_by_accessid": "aa0000,aa0001",
"columns": 4,
"listing_fields": ["Title", "Department", "Email"]
}
</pre>
<p>Setting <code>columns</code> to <code>1</code>, <code>2</code>, <code>3</code>, or <code>4</code> controls the column layout (defaults to <code>4</code>). Setting to <code>1</code> displays a single column with the photo on the left and information on the right.</p>
<p>Setting <code>listing_fields</code> specifies which profile fields to display under each name (defaults to <code>["Title"]</code>).</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>',
                ],
            ],
            'data' => [
                'modular-profile-listing-1' => json_encode([
                    'heading' => 'Profile listing (4 columns)',
                    'columns' => 4,
                ]),
                'modular-profile-listing-2' => json_encode([
                    'heading' => 'Profile listing (1 column)',
                    'columns' => 1,
                    'listing_fields' => ['Title', 'Department', 'Email'],
                ]),
            ],
        ]);
    }
}
