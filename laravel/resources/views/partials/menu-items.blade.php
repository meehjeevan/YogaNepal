@foreach($items as $item)
  @if($item->visibleChildren->isNotEmpty())
    <li class="has-dd" data-section="{{ $item->home_target }}">
      <button class="dd-btn" type="button" aria-controls="menu-{{ $item->id }}" aria-expanded="false">{{ $item->title }}</button>
      <ul class="dd" id="menu-{{ $item->id }}">
        @include('partials.menu-items', ['items' => $item->visibleChildren])
      </ul>
    </li>
  @elseif($item->href)
    <li><a href="{{ $item->href }}"@if(!request()->routeIs('home') && url()->current() === $item->href)  aria-current="page"@endif>{{ $item->title }}</a></li>
  @endif
@endforeach
