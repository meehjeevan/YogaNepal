@use(App\Support\SiteContent)
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $title ?? 'Nepal Yoga | Yoga & Meditation Retreats in the Himalayas' }}</title>
<meta name="description" content="{{ $description ?? 'Authentic yoga, meditation and wellness retreats in Nepal.' }}">
<link rel="canonical" href="{{ SiteContent::canonical(request()->path()) }}">
<meta property="og:title" content="{{ $title ?? 'Nepal Yoga | Yoga & Meditation Retreats in the Himalayas' }}">
<meta property="og:description" content="{{ $description ?? 'Authentic yoga, meditation and wellness retreats in Nepal.' }}">
<meta property="og:type" content="website">
<meta property="og:image" content="{{ url($shareImage ?? asset('assets/images/hero/hero-slide-01.jpg')) }}">
<meta property="og:url" content="{{ SiteContent::canonical(request()->path()) }}">
<noscript><style>.reveal{opacity:1;transform:none}</style></noscript>
<link rel="icon" href="{{ asset('assets/logo/favicon.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=DM+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/base.css') }}">
<link rel="stylesheet" href="{{ asset('css/components.css') }}">
<link rel="stylesheet" href="{{ asset('css/sections.css') }}">
</head>
<body class="{{ $bodyClass ?? 'site-inner' }}">
<a class="skip" href="#main">Skip to content</a>

<div class="topbar">
  <div class="container">
    <div class="topbar-contact">
      @include('partials.contact-details')
    </div>
    <div class="soc">
      @foreach(['instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube'] as $platform => $label)
        @php($socialLink = $siteSocial->get($platform))
        @if($socialLink)
          <a href="{{ $socialLink }}" aria-label="{{ $label }}" target="_blank" rel="noopener">
            @include('partials.social-icon', ['platform' => $platform])
          </a>
        @else
          <span role="img" aria-label="{{ $label }}">
            @include('partials.social-icon', ['platform' => $platform])
          </span>
        @endif
      @endforeach
    </div>
  </div>
</div>

<header id="hdr" class="hdr{{ request()->routeIs('home') ? '' : ' solid' }}">
  <div class="container">
    <a href="{{ request()->routeIs('home') ? '#home' : route('home') }}" class="logo">
      <img src="{{ asset(request()->routeIs('home') ? 'assets/logo/logo-standard-ivory.svg' : 'assets/logo/logo-standard-forest.svg') }}" alt="{{ $siteSettings['siteName'] ?? 'Nepal Yoga' }}" height="46">
    </a>
    <button id="burger" class="burger" type="button" aria-label="Menu" aria-controls="nav" aria-expanded="false"><span></span><span></span><span></span></button>
    <nav id="nav" aria-label="Main">
      <ul>
        @include('partials.menu-items', ['items' => $headerMenu])
        <li class="navbook"><button class="btn gold" type="button" data-book>Book Now</button></li>
      </ul>
    </nav>
    <button class="btn gold" type="button" data-book>Book Now</button>
  </div>
</header>

<main id="main">
  @yield('content')
</main>

<footer class="foot">
  <div class="container fgrid">
    <div>
      <img src="{{ asset('assets/logo/logo-standard-ivory.svg') }}" alt="{{ $siteSettings['siteName'] ?? 'Nepal Yoga' }}" height="46" loading="lazy">
      <p>{{ $siteSettings['tagline'] ?? '' }}</p>
      <span class="soc">
        @foreach($siteSocial as $platform => $link)
          <a href="{{ $link }}" aria-label="{{ ucfirst($platform) }}"><img src="{{ asset('assets/icons/'.$platform.'.svg') }}" class="i" alt=""></a>
        @endforeach
      </span>
    </div>
    @foreach(['explore' => 'Explore', 'more' => 'More'] as $group => $label)
      <div>
        <h3>{{ $label }}</h3>
        @foreach($footerMenu->get($group, collect()) as $item)
          <a href="{{ $item->href }}">{{ $item->title }}</a>
        @endforeach
      </div>
    @endforeach
    <div>
      <h3>Contact</h3>
      @include('partials.contact-details')
      <button type="button" data-book class="lnk">WhatsApp</button>
    </div>
  </div>
  <div class="container fbot">
    <span>&copy; {{ date('Y') }} {{ $siteSettings['siteName'] ?? 'Nepal Yoga' }}</span>
    <span>
      @foreach($footerMenu->get('legal', collect()) as $item)
        <a href="{{ $item->href }}">{{ $item->title }}</a>@unless($loop->last) &middot; @endunless
      @endforeach
    </span>
  </div>
</footer>

<button id="wafab" class="wafab" type="button" data-book aria-label="Enquire on WhatsApp">
  <img src="{{ asset('assets/icons/whatsapp.svg') }}" class="i" alt=""><span>Enquire on WhatsApp</span>
</button>
<button id="totop" class="totop" type="button" aria-label="Back to top">↑</button>

<div id="modal" class="modal" role="dialog" aria-modal="true" aria-labelledby="mt" hidden>
  <div class="mbox">
    <button class="x" data-close aria-label="Close">×</button>
    <h2 id="mt">Plan Your Enquiry</h2>
    <p class="note">WhatsApp enquiries are not automatically confirmed bookings.</p>
    <form id="bform" novalidate>
      <label>Full name *<input name="name" required></label>
      <label>Country *<input name="country" required></label>
      <label>Program / retreat *<select name="program" id="program" required>
        <option value="General enquiry">General enquiry</option>
        @foreach($enquiryPrograms as $programName)
          <option value="{{ $programName }}">{{ $programName }}</option>
        @endforeach
      </select></label>
      <label>Preferred arrival date *<input type="date" name="date" required></label>
      <label>Participants *<input type="number" name="pax" min="1" max="20" value="1" required></label>
      <label>Additional requirements<textarea name="notes" rows="3"></textarea></label>
      <p id="err" class="err" role="alert"></p>
      <div class="btns">
        <button class="btn gold" type="submit">Open WhatsApp</button>
        <button class="btn dark" type="button" id="copy">Copy message</button>
      </div>
      <textarea id="preview" rows="6" readonly aria-label="Message preview" hidden></textarea>
    </form>
  </div>
</div>

<div id="lb" class="lb" role="dialog" aria-modal="true" aria-label="Gallery" hidden>
  <button data-lbc aria-label="Close">×</button>
  <button id="lprev" aria-label="Previous">&#8249;</button>
  <img id="lbimg" alt="" loading="lazy" decoding="async">
  <button id="lnext" aria-label="Next">&#8250;</button>
</div>


<script>
window.NY = { CONFIG: {{ \Illuminate\Support\Js::from([
    'WHATSAPP_NUMBER' => $whatsappNumber,
    'SITE_NAME' => $siteSettings['siteName'] ?? 'Nepal Yoga',
    'SLIDE_INTERVAL' => 7000,
]) }} };
</script>
@foreach(['nav', 'slider', 'booking', 'gallery', 'animations', 'main'] as $script)
  <script src="{{ asset('js/'.$script.'.js') }}" defer></script>
@endforeach
@stack('scripts')
</body>
</html>
