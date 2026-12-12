<?php

namespace Tests\Unit\View\Components;

use App\View\Components\ButtonRow;
use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ButtonRowTest extends TestCase
{
    #[Test]
    public function without_settings_it_uses_three_columns_at_xl_and_full_width_buttons(): void
    {
        $row = new ButtonRow([['title' => 'One'], ['title' => 'Two']]);

        $this->assertSame('', $row->colCountMd);
        $this->assertSame('3', $row->colCountXl);
        $this->assertSame('w-full', $row->allClasses);
    }

    #[Test]
    public function columns_set_two_md_columns_for_an_even_number_of_buttons_and_three_for_odd(): void
    {
        $this->assertSame('2', (new ButtonRow(array_fill(0, 4, []), ['columns' => 4]))->colCountMd);
        $this->assertSame('3', (new ButtonRow(array_fill(0, 3, []), ['columns' => 4]))->colCountMd);
        $this->assertSame('', (new ButtonRow([[]], ['columns' => 4]))->colCountMd);
        $this->assertSame('4', (new ButtonRow(array_fill(0, 4, []), ['columns' => 4]))->colCountXl);
    }

    #[Test]
    public function a_one_column_row_doesnt_stretch_its_buttons(): void
    {
        $this->assertSame('', (new ButtonRow([[]], ['columns' => 1]))->allClasses);
    }

    #[Test]
    public function button_size_adds_the_size_class(): void
    {
        $this->assertSame('button--large w-full', (new ButtonRow([], ['buttonSize' => 'large']))->allClasses);
    }

    #[Test]
    public function the_button_option_adds_its_style_class_and_the_component_option_overrides_it(): void
    {
        $this->assertSame('button--green w-full', (new ButtonRow([['option' => 'Green']]))->allClasses);
        $this->assertSame('button--gold-gradient w-full', (new ButtonRow([['option' => 'Green']], ['option' => 'Gold gradient']))->allClasses);
    }

    #[Test]
    public function the_tag_renders_the_view_with_the_prepared_values(): void
    {
        $html = Blade::render('<x-button-row :data="$data" :component="$component" />', [
            'data' => [['title' => 'One', 'link' => '/one'], ['title' => 'Two', 'link' => '/two', 'option' => 'Image']],
            'component' => ['columns' => 2, 'buttonSize' => 'large'],
        ]);

        $this->assertStringContainsString('class="grid md:grid-cols-2 xl:grid-cols-2 ', $html);
        $this->assertSame(1, substr_count($html, 'button--large'));
    }
}
