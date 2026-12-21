<?php

namespace Tests\Unit\View\Components;

use App\View\Components\ButtonColumn;
use App\View\Components\ContactTables;
use App\View\Components\Directory;
use App\View\Components\EventsFeaturedColumn;
use App\View\Components\EventsFeaturedRow;
use App\View\Components\IconsColumn;
use App\View\Components\IconsRow;
use App\View\Components\IconsTopRow;
use App\View\Components\NewsFeaturedColumn;
use App\View\Components\NewsRow;
use App\View\Components\ProfileListing;
use App\View\Components\SpotlightColumn;
use App\View\Components\SpotlightRow;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ComponentClassesTest extends TestCase
{
    public static function titleIds(): array
    {
        $promo = ['promo_item_id' => 12];
        $event = ['event_id' => 34];
        $news = ['id' => 56];

        return [
            'icons-column' => [IconsColumn::class, $promo, 'promo-12'],
            'icons-row' => [IconsRow::class, $promo, 'promo-12'],
            'icons-top-row' => [IconsTopRow::class, $promo, 'promo-12'],
            'spotlight-column' => [SpotlightColumn::class, $promo, 'promo-12'],
            'spotlight-row' => [SpotlightRow::class, $promo, 'promo-12'],
            'events-featured-column' => [EventsFeaturedColumn::class, $event, 'event-34'],
            'events-featured-row' => [EventsFeaturedRow::class, $event, 'event-34'],
            'news-featured-column' => [NewsFeaturedColumn::class, $news, 'news-56'],
            'news-row' => [NewsRow::class, $news, 'news-56'],
        ];
    }

    #[Test]
    #[DataProvider('titleIds')]
    public function title_id_is_the_items_id_with_its_type_prefix(string $class, array $item, string $expected): void
    {
        $this->assertSame($expected, (new $class())->titleId($item));
    }

    #[Test]
    public function button_column_uses_the_same_button_classes_as_button_row(): void
    {
        $this->assertSame('button--green button--large w-full', (new ButtonColumn([['option' => 'Green']], ['buttonSize' => 'large']))->allClasses);
        $this->assertSame('w-full', (new ButtonColumn())->allClasses);
    }

    #[Test]
    public function page_content_column_renders_the_page_content(): void
    {
        $html = Blade::render('<x-page-content-column :base="$base" />', [
            'base' => ['page' => ['content' => ['main' => '<p>Main content</p>']]],
        ]);

        $this->assertStringContainsString('<p>Main content</p>', $html);
    }

    public static function headingLevels(): array
    {
        return [
            'no heading' => [[], 'h2', 'h2', 'h3'],
            'h2 heading' => [['heading' => 'People'], 'h3', 'h3', 'h4'],
            'H3 heading' => [['heading' => 'People', 'headingLevel' => 'H3'], 'h4', 'h4', 'h4'],
            'h4 heading' => [['heading' => 'People', 'headingLevel' => 'h4'], 'h4', 'h4', 'h4'],
            'h5 heading' => [['heading' => 'People', 'headingLevel' => 'h5'], 'h2', 'h2', 'h3'],
        ];
    }

    #[Test]
    #[DataProvider('headingLevels')]
    public function profile_components_put_their_headings_one_level_below_the_component_heading(array $component, string $listingName, string $group, string $directoryName): void
    {
        $directory = new Directory([], $component);

        $this->assertSame($listingName, (new ProfileListing([], $component))->rowHeadingLevel);
        $this->assertSame($group, (new ContactTables([], $component))->groupHeadingTag);
        $this->assertSame($group, $directory->groupHeadingTag);
        $this->assertSame($directoryName, $directory->rowHeadingLevel);
    }
}
