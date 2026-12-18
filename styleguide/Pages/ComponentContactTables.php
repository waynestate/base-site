<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentContactTables extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'title' => 'Contact tables',
                'id' => 129100,
                'content' => [
                    'main' => '<p>Embed grouped contact tables anywhere on a page using a <code>modular-contact-tables</code> custom page field.</p>
                    <table class="mt-2">
                        <thead>
                            <tr>
                                <th>Page field</th>
                                <th>Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><pre class="w-full">modular-contact-tables-1</pre></td>
                                <td>
<pre class="w-full" tabindex="0">
{
"heading": "Department contacts",
"site_id": 000000,
"group_id": "1234,5678",
"profiles_by_accessid": "aa0000,aa0001",
"table_of_contents": "hide",
"table_fields": ["Title", "Office", "Phone"],
"table_name_link": "email"
}
</pre>
<p>Setting <code>table_fields</code> specifies which columns to display after the Name column (defaults to <code>["Title", "Office", "Phone"]</code>).</p>
<p>Setting <code>table_name_link</code> configures the Name column link destination (<code>"email"</code>, <code>"profile"</code>, or <code>"none"</code>; defaults to <code>"email"</code>).</p>
<p>Setting <code>table_of_contents</code> to <code>"hide"</code> hides the table of contents above the tables.</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>',
                ],
            ],
            'data' => [
                'modular-contact-tables-1' => json_encode([
                    'heading' => 'Contact tables',
                    'group_id' => '0|1|2',
                ]),
            ],
        ]);
    }
}
