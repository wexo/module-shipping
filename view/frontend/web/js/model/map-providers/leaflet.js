define([
    './abstract-map-provider',
    'Wexo_Shipping/lib/leaflet',
    'mage/url'
], function(Class, Leaflet, url) {

    return Class.extend({
        defaults: {
            mapInstance: null,
            // OpenStreetMap tiles served through our own cache, see Wexo\Shipping\Controller\Tile\Get
            tilePath: 'wexoshippingmap/tile/get/z/{z}/x/{x}/y/{y}',
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors',
            zoom: 13
        },

        triggerResize: function() {
            this.mapInstance && this.mapInstance.invalidateSize();
        },

        cleanMarkers: function() {
            this.markers.forEach(function(marker) {
                marker.remove();
            });
        },

        addMarker: function(lng, lat) {
            this.markers.push(
                Leaflet.marker([lat, lng]).addTo(this.mapInstance)
            );
        },

        moveTo: function(lng, lat) {
            this.mapInstance && this.mapInstance.panTo([lat, lng]);
        },

        create: function() {
            if (!this.mapInstance) {
                this.mapInstance = Leaflet.map(this.element, {
                    center: [0, 0],
                    zoom: this.zoom,
                    pan: true,
                    attributionControl: false,
                    zoomControl: false,
                    preferCanvas: true,
                    trackResize: true,
                    boxZoom: false,
                    dragging: false,
                    doubleClickZoom: false,
                    keyboard: false,
                    scrollWheelZoom: false,
                    touchZoom: false,
                    tap: false
                });

                // Built here, not in defaults, as mage/url only knows the store base URL once the page has set it
                Leaflet.tileLayer(url.build(this.tilePath)).addTo(this.mapInstance);

                // OSM tile usage policy requires visible attribution
                Leaflet.control.attribution({prefix: false})
                    .addAttribution(this.attribution)
                    .addTo(this.mapInstance);
            }
        },

        /**
         * Is allowed to view map
         */
        isAllowed: function() {
            return true;
        }
    });
});
