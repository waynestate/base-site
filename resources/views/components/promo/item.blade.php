{{--
    $item => array // ['title', 'link', 'description', 'excerpt', 'relative_url', 'option']
--}}

<div @class([
     'promo',
     $class ?? 'promo--column' => @empty(! $class),
     $component['promoItemClass'] ?? '' => @empty(! $component['promoItemClass']),
     'promo--image-small' => !empty($component['imageSize']) && $component['imageSize'] == "small",
     'promo--image-right' => !empty($component['imagePosition']) && $component['imagePosition'] == "right",
     'promo--image-alternate' => !empty($component['imagePosition']) && $component['imagePosition'] == "alternate",
     'promo--gradient-overlay' => !empty($component['gradientOverlay']) && $component['gradientOverlay'] == true,
     'promo--play-button' => !empty($item['youtube_id']) && !empty($item['relative_url']) 
     ])>

     @if(! empty($item['relative_url']))
         <div class="promo__image-wrapper">
             <img data-src="{{ $item['relative_url'] }}" 
                  alt="{{ $item['filename_alt_text'] }}" 
                  @class(['promo__image', 'lazy'])
                  >

              @if(! empty($component['gradientOverlay']) && $component['gradientOverlay'] == true)
                  <div class="promo__gradient"></div>
              @endif

              @if(! empty($component['youtube_id']) && !empty($item['relative_url']))
                  <div class="promo__play-button"></div>
              @endif
         </div>
     @endif

    <div class="promo__content">

        @if(!empty($item['secondary_relative_url']))
            <img data-src="{{ $item['relative_url'] }}" 
                 alt="{{ $item['filename_alt_text'] }}" 
                 @class(['promo__secondary-image-container', 'lazy'])>
        @endif

        @if(! empty($item['title']))
            <div class="promo__title">
                @if(! empty($item['link']))<a href="{{ $item['link'] }}" class="promo__link">@endif
                    {{ $item['title'] }}
                @if(! empty($item['link']))<span class="promo__link-cover"></span></a>@endif
            </div>
        @endif

        @if(! empty($item['excerpt']))
            <div class="promo__excerpt">
                {!! strip_tags($item['excerpt'], ['em', 'strong', 'br', '&ldquo;', '&rdquo;']) !!}
            </div>
        @endif 

        @if(! empty($item['description']))
            <div class="promo__description content">
                {!! !empty($item['link']) ? preg_replace(['"<a href(.*?)>"', '"</a>"'], '', $item['description']) : $item['description'] !!}
            </div>
        @endif

    </div>
</div>
