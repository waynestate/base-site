<?php

namespace App\View\Components;

/**
 * Listserv subscribe row
 *
 * A mailing list sign-up form with a heading, optional text and an optional image. It posts to the WSU Formy subscriptions service.
 *
 * It needs a Formy subscribe form already set up for the site: list, form_id and sitekey all come from that form, and without all three nothing shows. The first promo item supplies the heading, text and image. With a heading setting above it, the form's heading becomes an h3.
 *
 * @group Forms
 * @item title              Form heading (default the formHeading setting, then Subscribe to our mailing list)
 * @item description        Optional text above the form
 * @item relative_url       Optional image or icon beside the form
 * @item filename_alt_text  Alt text for that image (default decorative)
 * @setting id               Promo group ID that supplies the items
 * @setting config           Promo group filters, separated by | (default limit:1; only the first item is used)
 * @setting showTitle        false leaves the form heading empty
 * @setting showDescription  false hides every item's description
 * @setting list             Required. Formy subscriptions list slug
 * @setting form_id          Required. Formy form ID, e.g. 4970 from form-4970
 * @setting sitekey          Required. Google reCAPTCHA site key for that form
 * @setting campaign         Optional query parameters added to the form's address, e.g. {"utm_source":"base"}
 * @setting formHeading      Form heading when there's no promo group
 * @setting image            Image when there's no promo group
 */
class ListservSubscribeRow extends BaseComponent
{
    public array $item;

    public string $formId;

    public string $headingLevel;

    public string $headingText;

    public ?string $image;

    public string $imageAlt;

    public string $actionUrl;

    public function __construct(array $data = [], array $component = [])
    {
        parent::__construct($data, $component);

        $this->item = current($data) ?: [];
        $this->formId = 'form-' . ($component['form_id'] ?? '');
        $this->headingLevel = ! empty($component['heading']) ? 'h3' : 'h2';
        $this->headingText = $this->item['title'] ?? $component['formHeading'] ?? 'Subscribe to our mailing list';
        $this->image = $this->item['relative_url'] ?? $component['image'] ?? null;
        $this->imageAlt = $this->item['filename_alt_text'] ?? 'decorative';
        $this->actionUrl = 'https://forms.wayne.edu/subscriptions/?' . http_build_query(array_merge(['list' => $component['list'] ?? ''], $component['campaign'] ?? []));
    }
}
