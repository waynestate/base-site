<?php

namespace Styleguide\Pages;

use Factories\Page as PageFactory;

class ComponentDirectory extends Page
{
    /**
     * {@inheritdoc}
     */
    public function getPageData()
    {
        return app(PageFactory::class)->create(1, true, [
            'page' => [
                'controller' => 'ChildpageController',
                'title' => 'Directory',
                'id' => 128100,
                'content' => [
                    'main' => '<p>Embed a grouped profile directory anywhere on a page using a <code>modular-directory</code> custom page field.</p>
                    <table class="mt-2">
                        <thead>
                            <tr>
                                <th>Page field</th>
                                <th>Data</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><pre class="w-full">modular-directory-1</pre></td>
                                <td>
<pre class="w-full" tabindex="0">
{
"heading": "Department directory",
"site_id": 000000,
"group_id": "1234,5678",
"profiles_by_accessid": "aa0000,aa0001",
"columns": 4,
"listing_fields": ["Title", "Department", "Email"]
}
</pre>
<p>Setting <code>group_id</code> displays only the specified groups in the order provided. Omitting it displays all groups.</p>
<p>Setting <code>columns</code> to <code>1</code>, <code>2</code>, <code>3</code>, or <code>4</code> controls the column layout (defaults to <code>4</code>).</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>',
                ],
            ],
            'data' => [
                'modular-directory-1' => json_encode([
                    'heading' => 'Directory',
                    'group_id' => '0|1|2',
                    'columns' => 4,
                ]),
            ],
        ]);
    }
}
