@use(App\Support\SiteContent)
<div class="masonry">
  @foreach($items as $item)
    @if($image = SiteContent::image($item->image))
      <figure class="reveal">
        <button type="button" data-lb aria-label="Open image{{ $item->alt ? ' — '.$item->alt : '' }}">
          <img src="{{ $image }}" alt="{{ $item->alt ?? '' }}" loading="lazy" decoding="async">
        </button>
        @if($item->caption)<figcaption>{{ $item->caption }}</figcaption>@endif
      </figure>
    @endif
  @endforeach
</div>
