@use(App\Support\SiteContent)

@php($labels = ['yoga' => 'Yoga', 'meditation' => 'Meditation', 'wellness' => 'Wellness', 'trekking' => 'Yoga Trekking'])
<div data-retreats>
  <div class="filters" role="group" aria-label="Filter retreats" hidden>
    <button class="on" type="button" data-filter="all" aria-pressed="true">All</button>
    @foreach($retreats->pluck('category')->filter()->unique() as $category)
      <button type="button" data-filter="{{ $category }}" aria-pressed="false">{{ $labels[$category] ?? ucfirst($category) }}</button>
    @endforeach
  </div>
  <div class="grid3" aria-live="polite">
    @foreach($retreats as $retreat)
      <article class="rc reveal" data-retreat-category="{{ $retreat->category }}">
        @if($image = SiteContent::image($retreat->image))
          <div class="imgw">
            <img src="{{ $image }}" alt="{{ $retreat->image_alt ?? $retreat->title }}" loading="lazy">
            @if($retreat->category)<span class="tag">{{ $labels[$retreat->category] ?? ucfirst($retreat->category) }}</span>@endif
          </div>
        @endif
        <div class="rb">
          <p class="dur">{{ $retreat->duration }}</p>
          <h3>{{ $retreat->title }}</h3>
          <p class="meta">{{ $retreat->location }}</p>
          <div class="rf">
            <span class="price">{{ $retreat->price ?? 'Enquire' }}{{ $retreat->price && $retreat->currency ? ' '.$retreat->currency : '' }}</span>
            <button class="wl" type="button" data-book data-program="{{ $retreat->title }}">WhatsApp Enquiry</button>
            <a class="arrow" href="{{ route('retreats.show', $retreat->slug) }}">View Details →</a>
          </div>
        </div>
      </article>
    @endforeach
  </div>
</div>
