# Modal Maps

Modal Maps is a map-only structured directory framework for WordPress.

## Features

- No CPT dependency.
- Structured schema with dedicated tables.
- Dynamic listing types, sections, and fields.
- Filterable/searchable map data via `admin-ajax.php`.
- Leaflet + marker clustering.
- Local-first Leaflet asset loading (vendor files first; CDN fallback can be disabled via filter).
- Modal popup rendering (no single listing pages).
- CSV/JSON import-export service layer.
- React-style admin app (powered by `wp-element`, no build step required for baseline CRUD).
- CSV import mapping UI in admin (header detection + dedupe by field).
- Background/chunked CSV import processing with progress polling.
- Resumable CSV import recovery after admin page reload.
- Gutenberg block: `modal-maps/map` (server-rendered).

## Shortcode

```txt
[modal_maps id="123"]
```

## Gutenberg Block

- Block name: `modal-maps/map`
- Attribute: `mapId`
- Render mode: dynamic (server-side)

## Database Tables

Tables are created using the active WordPress table prefix:

- `{prefix}mm_listing_types`
- `{prefix}mm_sections`
- `{prefix}mm_fields`
- `{prefix}mm_field_options`
- `{prefix}mm_listings`
- `{prefix}mm_listing_values`
- `{prefix}mm_coordinates`
- `{prefix}mm_maps`

## AJAX Endpoint

- Action: `mm_get_map_data`
- URL: `admin-ajax.php`

Request payload (POST):

```json
{
  "action": "mm_get_map_data",
  "nonce": "nonce",
  "map_id": 123,
  "bounds": {
    "northEast": { "lat": 40.7, "lng": -73.9 },
    "southWest": { "lat": 40.5, "lng": -74.2 }
  },
  "filters": {
    "12": ["restaurant", "cafe"],
    "19": { "min": 3, "max": 5 }
  },
  "search": "pizza",
  "limit": 500
}
```

## Hooks and Filters

- `mm_before_listing_save`
- `mm_after_listing_save`
- `mm_listing_query_args`
- `mm_after_map_render`
- `mm_map_popup_template`
- `mm_import_geocode_coordinates`

## Admin AJAX Endpoint

- Action: `mm_admin_request`
- Auth: `manage_options` + `mm_admin` nonce
- Route examples:
  - `bootstrap`
  - `save_listing_type`, `delete_listing_type`
  - `save_section`, `delete_section`
  - `save_field`, `delete_field`
  - `save_listing`, `delete_listing`, `listings`, `get_listing`
  - `save_map`, `delete_map`
  - `export_listings_csv`, `export_structure_json`
  - `import_csv_prepare`, `import_csv_process_chunk`, `import_csv_cancel`

## Next Build Phases

1. Add background chunk processing for very large CSV imports.
2. Add map picker UI for admin listing coordinates.
3. Add template override files for popup and sidebar rendering.
4. Add automated geocoder adapters for bulk import.
