@use(App\Support\SiteContent)
@extends('layouts.app')

@section('content')
  <nav class="container breadcrumb" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a> › <span aria-current="page">{{ $page->title }}</span></nav>
  @if($page->body)
    @unless(preg_match('/<h1\b/i', $page->body))<h1 class="visually-hidden">{{ $page->title }}</h1>@endunless
    {!! SiteContent::html($page->body) !!}
  @else
    <section class="sec container narrow"><h1>{{ $page->title }}</h1></section>
  @endif
@endsection
