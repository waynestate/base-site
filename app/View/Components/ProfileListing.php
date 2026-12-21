<?php

namespace App\View\Components;

/**
 * Profile listing
 *
 * Profiles as a grid of photos with names, each linked to the person's profile. Use it to show the people in one or more groups without the department filter.
 *
 * Profiles come from the profile application, not a promo group: the site's profiles, or only the groups in group_id.
 *
 * @group Profiles
 * @item full_name  Name under the photo, linked to the profile
 * @item link       Link to the person's profile
 * @item data       Profile fields: Picture for the photo, and the fields named in listing_fields
 * @setting site_id               Profile site ID to list from (default the site's own)
 * @setting group_id              Only these profile group IDs, separated by commas, in that order
 * @setting profiles_by_accessid  AccessIDs listed first, in that order, separated by commas
 * @setting columns               Profiles per row on wide screens, 1 to 4 (default 4); 1 lists them with the photo beside the details
 * @setting listing_fields        Profile fields shown under each name (default ["Title"])
 */
class ProfileListing extends BaseComponent
{
    /**
     * Grid classes for each columns value; any other value gets four columns.
     */
    private const GRID_CLASSES = [
        2 => 'grid-cols-2',
        3 => 'grid-cols-2 md:grid-cols-3',
    ];

    public int $columns;

    public string $gridCols;

    public mixed $listingFields;

    /**
     * Heading level for each person's name in the one-column list.
     */
    public string $rowHeadingLevel;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $columns = $component['columns'] ?? config('base.profile.columns', 4);

        $this->columns = is_numeric($columns) && (int) $columns >= 1 && (int) $columns <= 4 ? (int) $columns : 4;
        $this->gridCols = self::GRID_CLASSES[$this->columns] ?? 'grid-cols-2 md:grid-cols-3 xl:grid-cols-4';
        $this->listingFields = $component['listing_fields'] ?? config('base.profile.listing_fields');
        $this->rowHeadingLevel = self::headingBelow($component);
    }
}
