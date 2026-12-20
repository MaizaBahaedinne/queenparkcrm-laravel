{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($urls as $u)
    <url>
        <loc>{{ $u['loc'] }}</loc>
@if (! empty($u['modifie']))
        <lastmod>{{ $u['modifie'] }}</lastmod>
@endif
@foreach ($u['versions'] as $l => $v)
        <xhtml:link rel="alternate" hreflang="{{ $l }}" href="{{ $v }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $u['versions']['fr'] ?? $u['loc'] }}"/>
    </url>
@endforeach
</urlset>
