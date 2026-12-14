@extends('layouts.app')

@section('content')
  @include('partials.detail', [
    'record' => $program,
    'summary' => $program->description,
    'detailSections' => ['Curriculum' => $program->curriculum, 'Schedule' => $program->schedule, 'Eligibility' => $program->eligibility],
  ])
@endsection
