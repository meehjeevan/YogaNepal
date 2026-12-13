@use(App\Support\SiteContent)

@php($copy = fn ($section) => SiteContent::html($homeSections->get('home-'.$section)?->body))
<section id="home" class="hero" aria-label="Featured">
  <div class="slides">
    @forelse($heroSlides as $slide)
      <article class="slide{{ $loop->first ? ' active' : '' }}" @unless($loop->first) aria-hidden="true" @endunless>
        @if($image = SiteContent::image($slide->image))
          <picture>
            @if(preg_match('~^assets/images/hero/hero-slide-0[123]\.jpg$~D', $slide->image))
              <source srcset="{{ asset(str_replace('.jpg', '.webp', $slide->image)) }}" type="image/webp">
            @endif
            <img src="{{ $image }}" alt="{{ $slide->image_alt ?? '' }}" width="2000" height="1333"
              class="hero-image-{{ pathinfo($slide->image, PATHINFO_FILENAME) }}"
              loading="{{ $loop->first ? 'eager' : 'lazy' }}" @if($loop->first) fetchpriority="high" @endif decoding="async">
          </picture>
        @endif
        <div class="wrap container">
          @if($slide->eyebrow)<p class="eyebrow light">{{ $slide->eyebrow }}</p>@endif
          @if($loop->first)
            <h1>{!! nl2br(e($slide->title)) !!}</h1>
          @else
            <h2 class="h1">{!! nl2br(e($slide->title)) !!}</h2>
          @endif
          @if($slide->subtitle)<p class="lead">{{ $slide->subtitle }}</p>@endif
          <div class="btns">
            @foreach([[$slide->cta_text, $slide->cta_url, 'gold'], [$slide->secondary_text, $slide->secondary_url, 'ghost']] as [$label, $target, $style])
              @if($label && ($href = SiteContent::link($target)))
                <a class="btn {{ $style }}" href="{{ $href }}">{{ $label }}</a>
              @elseif($label && !$target)
                <button class="btn {{ $style }}" type="button" data-book>{{ $label }}</button>
              @endif
            @endforeach
          </div>
        </div>
      </article>
    @empty
      <div class="slide active"><div class="wrap container"><h1>Nepal Yoga</h1></div></div>
    @endforelse
  </div>
  @if($heroSlides->count() > 1)
    <div class="count" aria-hidden="true"><b id="cur">01</b> / {{ str_pad($heroSlides->count(), 2, '0', STR_PAD_LEFT) }}</div>
    <div class="ctl"><button id="prev" type="button" aria-label="Previous slide">‹</button><div id="dots"></div><button id="next" type="button" aria-label="Next slide">›</button></div>
  @endif
  <div class="scroll" aria-hidden="true"></div>
</section>

{!! $copy('about') !!}

@if($homeSections->has('home-services'))
  <section id="services" class="sec sage">
    <div class="container">
      {!! $copy('services') !!}
      <div class="grid3">
        @foreach($programs as $program)
          <article class="card svc reveal" id="{{ SiteContent::homepageCardId('services', $program->slug) }}">
            @if($image = SiteContent::image($program->card_image ?? $program->image))
              <img src="{{ $image }}" alt="{{ $program->image_alt ?? $program->title }}" loading="lazy" decoding="async">
            @endif
            <div class="body">
              <h3>{{ $program->title }}</h3>
              <p>{{ $program->summary ?? $program->description }}</p>
              <a class="arrow" href="{{ route('programs.show', $program->slug) }}">View Details →</a>
            </div>
          </article>
        @endforeach
      </div>
    </div>
  </section>
@endif

@if($homeSections->has('home-retreats'))
  <section id="retreats" class="sec container">
    {!! $copy('retreats') !!}
    @include('partials.retreat-grid')
    <p class="center"><a class="btn dark" href="{{ route('retreats.index') }}">View All Retreats</a></p>
  </section>
@endif

{!! $copy('immersive') !!}
{!! $copy('why') !!}

@if($homeSections->has('home-training'))
  <section id="training" class="sec forest">
    <div class="container">
      {!! $copy('training') !!}
      @include('partials.training-grid')
    </div>
  </section>
@endif

@if($homeSections->has('home-explore'))
  <section id="explore" class="sec container">
    {!! $copy('explore') !!}
    @include('partials.destination-grid')
  </section>
@endif

@if($homeSections->has('home-teachers'))
  <section id="teachers" class="sec sage">
    <div class="container">
      {!! $copy('teachers') !!}
      @include('partials.teacher-grid')
    </div>
  </section>
@endif

@if($homeSections->has('home-testimonials') && $testimonials->isNotEmpty())
  <section id="testimonials" class="sec container">
    {!! $copy('testimonials') !!}
    <div class="tcar reveal" data-testimonials>
      @if($testimonials->count() > 1)<button type="button" data-testimonial-step="-1" aria-label="Previous testimonial">‹</button>@endif
      <div class="tq" aria-live="polite">
        @foreach($testimonials as $testimonial)
          <blockquote @unless($loop->first) hidden @endunless>
            {{ $testimonial->quote }}
            <cite>{{ $testimonial->name }}@if($testimonial->country), {{ $testimonial->country }}@endif</cite>
          </blockquote>
        @endforeach
      </div>
      @if($testimonials->count() > 1)<button type="button" data-testimonial-step="1" aria-label="Next testimonial">›</button>@endif
    </div>
  </section>
@endif

@if($homeSections->has('home-gallery'))
  <section id="gallery" class="sec container">
    {!! $copy('gallery') !!}
    @include('partials.gallery-grid', ['items' => $gallery])
  </section>
@endif

@if($homeSections->has('home-journal'))
  <section id="journal" class="sec sage">
    <div class="container">
      {!! $copy('journal') !!}
      @include('partials.article-grid')
    </div>
  </section>
@endif

@if($homeSections->has('home-faq'))
  <section id="faq" class="sec container narrow">
    {!! $copy('faq') !!}
    @foreach($faqs as $faq)
      <div class="faq">
        <h3><button type="button" aria-expanded="false" aria-controls="faq-{{ $faq->id }}">{{ $faq->question }}</button></h3>
        <div class="ans" id="faq-{{ $faq->id }}" role="region"><p>{{ $faq->answer }}</p></div>
      </div>
    @endforeach
  </section>
@endif

{!! $copy('contact') !!}
