@extends('layouts.app')

@section('content')
  @include('partials.detail', ['record' => $program, 'summary' => $program->description])
@endsection
