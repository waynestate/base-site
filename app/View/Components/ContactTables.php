<?php

namespace App\View\Components;

/**
 * Contact tables
 *
 * Profiles grouped by department, each group as a table of names and contact details, with a table of contents above. Use it for a contact list people scan for a phone number or email.
 *
 * Profiles come from the profile application, not a promo group: every group, or only the groups in group_id in that order.
 *
 * @group Profiles
 * @item full_name  Name in the first column
 * @item link       Link to the person's profile, used when table_name_link is profile
 * @item data       Profile fields: Email for the name's link, and the fields named in table_fields
 * @setting site_id               Profile site ID to list from (default the site's own)
 * @setting group_id              Only these profile group IDs, separated by commas, in that order
 * @setting profiles_by_accessid  AccessIDs listed first in each group, in that order, separated by commas
 * @setting table_fields          Columns after Name (default ["Title", "Office", "Phone"])
 * @setting table_name_link       Where the name links: email (default), profile or none
 * @setting table_of_contents     hide removes the table of contents above the tables
 */
class ContactTables extends BaseComponent
{
    public mixed $tableFields;

    public mixed $tableNameLink;

    /**
     * Anchor id for each group's heading, keyed by group name; empty hides the table of contents.
     */
    public array $anchors;

    /**
     * Anchor id the Back to top links go to.
     */
    public string $tocId;

    /**
     * Heading level for the table of contents and each group's name.
     */
    public string $groupHeadingTag;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->tableFields = $component['table_fields'] ?? config('base.profile.table_fields');
        $this->tableNameLink = $component['table_name_link'] ?? config('base.profile.table_name_link');
        $this->anchors = $component['anchors'] ?? [];
        $this->tocId = $component['toc_id'] ?? 'directory-contents';
        $this->groupHeadingTag = self::headingBelow($component);
    }
}
