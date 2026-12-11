@use(App\Support\SiteContent)
<div class="grid3">
  @foreach($teachers as $teacher)
    <article class="teacher reveal">
      @if($image = SiteContent::image($teacher->image))<img src="{{ $image }}" alt="" loading="lazy">@endif
      @if(str_contains($teacher->name, 'Instructor Name'))<p class="demo">Demonstration profile</p>@endif
      <h3>{{ $teacher->name }}</h3>
      @if($teacher->focus)<p><em>{{ $teacher->focus }}</em></p>@endif
      <p>{{ $teacher->bio }}</p>
    </article>
  @endforeach
</div>
