@use(App\Support\SiteContent)
@extends('layouts.app')

@section('content')
  <nav class="container breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> › <span aria-current="page">Gallery</span></nav>
  <section class="sec ">
    <div class="container">
      @if($listingIntro)
        <h1 class="visually-hidden">{{ Str::before($title, ' |') }}</h1>
        {!! SiteContent::html($listingIntro) !!}
      @else
        <h1>Gallery</h1>
      @endif
      @include('partials.gallery-grid')
    </div>
  </section>
@endsection
