{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ url('/') }}</loc>
        <changefreq>hourly</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>{{ route('wanted.index') }}</loc>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    <url>
        <loc>{{ route('market-prices.index') }}</loc>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>

    <!-- Crop SEO Pages -->
    @foreach($crops as $crop)
    @if(!empty($crop->slug))
    <url>
        <loc>{{ route('crop.show', $crop->slug) }}</loc>
        <lastmod>{{ $crop->updated_at->toAtomString() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.9</priority>
    </url>
    @endif
    @endforeach

    <!-- Farmer Shops -->
    @foreach($shops as $shop)
    @if(!empty($shop->shop_slug))
    <url>
        <loc>{{ route('shop.show', $shop->shop_slug) }}</loc>
        <lastmod>{{ $shop->updated_at->toAtomString() }}</lastmod>
        <changefreq>daily</changefreq>
        <priority>0.8</priority>
    </url>
    @endif
    @endforeach

    <!-- Open Listings -->
    @foreach($listings as $item)
    <url>
        <loc>{{ route('listings.show', $item) }}</loc>
        <lastmod>{{ $item->updated_at->toAtomString() }}</lastmod>
        <changefreq>hourly</changefreq>
        <priority>0.9</priority>
    </url>
    @endforeach
</urlset>
