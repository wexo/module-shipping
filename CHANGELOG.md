# Changelog

## 2.1.11

- Parcel shop map: CARTO basemaps now require an API key, so the map showed "API KEY REQUIRED". The Leaflet map provider now loads OpenStreetMap tiles through a cached proxy at `/wexoshippingmap/tile/get/z/{z}/x/{x}/y/{y}` and shows the "© OpenStreetMap contributors" attribution, as the [OSM tile usage policy](https://operations.osmfoundation.org/policies/tiles/) requires. Tiles are cached for at least 7 days in the new "Shipping Map Tiles" cache type.
- Parcel shop search: the country was empty when checkout restored a saved shipping address before the parcel shop component loaded, so carriers that search by country (e.g. GLS) found no parcel shops. The country is now read on load as well.

After upgrading:

1. Run `bin/magento setup:upgrade` and deploy static content so the new route, cache type and map provider are picked up.
2. Run `bin/magento cache:enable wexo_shipping_map_tiles`. New cache types start disabled, and without the cache every map view hits tile.openstreetmap.org, which the OSM policy does not allow.
