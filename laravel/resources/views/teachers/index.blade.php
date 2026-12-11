@use(App\Support\SiteContent)
@extends('layouts.app')

@section('content')
  <nav class="container breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> › <span aria-current="page">Teachers</span></nav>
  <section class="sec sage">
    <div class="container">
      @if($listingIntro)
        <h1 class="visually-hidden">{{ Str::before($title, ' |') }}</h1>
        {!! SiteContent::html($listingIntro) !!}
      @else
        <h1>Teachers</h1>
      @endif
      @include('partials.teacher-grid')
    </div>
  </section>
@endsection
