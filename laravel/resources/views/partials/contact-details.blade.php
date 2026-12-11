@if($siteSettings['location'] ?? null)
  <span>{{ $siteSettings['location'] }}</span>
@endif
@if(filter_var($siteSettings['email'] ?? '', FILTER_VALIDATE_EMAIL))
  <a href="mailto:{{ $siteSettings['email'] }}">{{ $siteSettings['email'] }}</a>
@endif
@if($siteSettings['phone'] ?? null)
  <a href="tel:{{ preg_replace('/[^+0-9]/', '', $siteSettings['phone']) }}">{{ $siteSettings['phone'] }}</a>
@endif
