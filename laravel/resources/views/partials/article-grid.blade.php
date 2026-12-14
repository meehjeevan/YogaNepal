@use(App\Support\SiteContent)
<div class="grid3">
  @foreach($posts as $post)
    <article class="post reveal">
      @if($image = SiteContent::image($post->image))
        <img src="{{ $image }}" alt="{{ $post->image_alt ?? '' }}" loading="lazy" decoding="async">
      @endif
      <div>
        <h3>{{ $post->title }}</h3>
        <p>{{ $post->excerpt }}</p>
        <a class="arrow" href="{{ route('blog.show', $post->slug) }}">Read More →</a>
      </div>
    </article>
  @endforeach
</div>
