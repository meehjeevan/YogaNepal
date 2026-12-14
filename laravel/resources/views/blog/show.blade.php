@extends('layouts.app')

@section('content')
  @include('partials.detail', ['record' => $post, 'summary' => $post->excerpt, 'enquiry' => false])
@endsection
