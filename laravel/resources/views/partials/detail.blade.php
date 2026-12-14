@use(App\Support\SiteContent)

<section class="sec container">
  <header class="head left">
    <nav class="breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> › <span aria-current="page">{{ $record->title }}</span></nav>
    <h1>{{ $record->title }}</h1>
    <p class="meta">{{ implode(' · ', array_filter([$record->location, $record->duration, $record->level])) }}</p>
    @if($record->price)
      <p class="price">{{ $record->price }} {{ $record->currency }}</p>
    @endif
  </header>
  @if($summary || SiteContent::image($record->image))
    <div class="split">
      @if($image = SiteContent::image($record->image))
        <img class="detail-image" src="{{ $image }}" alt="{{ $record->image_alt ?? $record->title }}" decoding="async">
      @endif
      @if($summary)<p>{{ $summary }}</p>@endif
    </div>
  @endif
</section>
@foreach(($detailSections ?? []) as $label => $detail)
  @if($detail)
    @if(str_starts_with(ltrim($detail), '<section'))
      {!! SiteContent::html($detail) !!}
    @elseif(str_starts_with(ltrim($detail), '<article'))
      <div class="container">{!! SiteContent::html($detail) !!}</div>
    @else
      <section class="sec container narrow">
        <h2>{{ $label }}</h2>
        <div class="detail-copy">{!! SiteContent::html($detail) !!}</div>
      </section>
    @endif
  @endif
@endforeach
{!! SiteContent::html($record->body) !!}
@if($enquiry ?? true)
  <section id="contact" class="cta">
    <div class="container">
      <h2>Enquire About {{ $record->title }}</h2>
      <p>Send a WhatsApp enquiry for this experience.</p>
      <button class="btn wa" type="button" data-book data-program="{{ $record->title }}">Enquire via WhatsApp</button>
    </div>
  </section>
@endif
