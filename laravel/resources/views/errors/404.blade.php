@extends('layouts.app')

@section('content')
  <section class="sec container narrow">
    <h1>Page not found</h1>
    <p>The page you requested may have moved or is currently unavailable.</p>
    <a class="btn gold" href="{{ route('home') }}">Back to home</a>
  </section>
@endsection
