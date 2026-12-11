@use(App\Support\SiteContent)
<div class="destgrid">
  @foreach($destinations as $destination)
    <article class="dest reveal">
      @if($image = SiteContent::image($destination->image))
        <img src="{{ $image }}" alt="" loading="lazy">
      @endif
      <div><h3>{{ $destination->name }}</h3><p>{{ $destination->description }}</p></div>
    </article>
  @endforeach
</div>
