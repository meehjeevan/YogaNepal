@use(App\Support\SiteContent)
@extends('layouts.app')

@section('content')
  <nav class="container breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> › <span aria-current="page">Yoga &amp; Wellness</span></nav>
  <section class="sec container">
    @if($listingIntro)
        <h1 class="visually-hidden">{{ Str::before($title, ' |') }}</h1>
      {!! SiteContent::html($listingIntro) !!}
    @else
      <h1>Yoga &amp; Wellness</h1>
    @endif
    <div class="grid3">
      @foreach($programs as $program)
        <article class="card svc reveal">
          @if($image = SiteContent::image($program->card_image ?? $program->image))
            <img src="{{ $image }}" alt="{{ $program->image_alt ?? '' }}" loading="lazy">
          @endif
          <div class="body">
            <h3>{{ $program->title }}</h3>
            <p>{{ $program->summary ?? $program->description }}</p>
            <a class="arrow" href="{{ route('programs.show', $program->slug) }}">View Details →</a>
          </div>
        </article>
      @endforeach
    </div>
  </section>
@endsection
