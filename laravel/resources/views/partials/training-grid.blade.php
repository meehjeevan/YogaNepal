@use(App\Support\SiteContent)
<div class="grid3">
  @foreach($training as $course)
    <article class="prog reveal" id="{{ SiteContent::homepageCardId('training', $course->slug) }}">
      <p class="dur">{{ $course->duration }}</p>
      <h3>{{ $course->title }}</h3>
      <p>{{ $course->description }}</p>
      <button class="btn gold" type="button" data-book data-program="{{ $course->title }}">Enquire</button>
      <a class="arrow" href="{{ route('training.show', $course->slug) }}">View Course →</a>
    </article>
  @endforeach
</div>
