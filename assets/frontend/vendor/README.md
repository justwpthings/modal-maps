# Vendor Assets

Modal Maps loads Leaflet and MarkerCluster from these local paths first:

- `leaflet/leaflet.css`
- `leaflet/leaflet.js`
- `leaflet.markercluster/MarkerCluster.css`
- `leaflet.markercluster/MarkerCluster.Default.css`
- `leaflet.markercluster/leaflet.markercluster.js`

By default, external CDN fallback is enabled for reliability when vendor assets are missing.
To disable CDN fallback, use:

```php
add_filter( 'mm_allow_external_asset_fallback', '__return_false' );
```

These vendor files are bundled in this plugin package for self-contained distribution.
