@extends('layouts.app')

@section('content')
  @include('partials.detail', [
    'record' => $retreat,
    'summary' => $retreat->description ?? $retreat->short_description,
    'detailSections' => ['Itinerary' => $retreat->itinerary, 'Inclusions' => $retreat->inclusions],
  ])
@endsection
