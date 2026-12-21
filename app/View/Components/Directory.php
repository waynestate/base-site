<?php

namespace App\View\Components;

/**
 * Directory
 *
 * Profiles grouped by department, each group under its own heading as a grid of photos with names. Use it for a department directory.
 *
 * Profiles come from the profile application, not a promo group: every group, or only the groups in group_id in that order.
 *
 * @group Profiles
 * @item full_name  Name under the photo, linked to the profile
 * @item link       Link to the person's profile
 * @item data       Profile fields: Picture for the photo, and the fields named in listing_fields
 * @setting site_id               Profile site ID to list from (default the site's own)
 * @setting group_id              Only these profile group IDs, separated by commas, in that order
 * @setting profiles_by_accessid  AccessIDs listed first in each group, in that order, separated by commas
 * @setting columns               Profiles per row on wide screens, 1 to 4 (default 4); 1 lists them with the photo beside the details
 * @setting listing_fields        Profile fields shown under each name (default ["Title"])
 */
class Directory extends ProfileListing
{
    /**
     * Heading level for each group's name.
     */
    public string $groupHeadingTag;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->groupHeadingTag = self::headingBelow($component);
        $this->rowHeadingLevel = $this->groupHeadingTag === 'h2' ? 'h3' : 'h4';
    }
}
