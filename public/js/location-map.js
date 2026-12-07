/* ==========================================================================
   Canvass map (Leaflet + OpenStreetMap tiles)
   --------------------------------------------------------------------------
   Shows only the member's current location — no store markers.

     var map = CanvassMap.init(document.getElementById('map'), {
         latitude: 10.3157, longitude: 123.8854, accuracy: 30
     });

     map.setUser(10.32, 123.89, 25);   // optionally move the pin later

   If Leaflet or the tile server is unavailable the container is hidden so the
   rest of the page keeps working.
   ========================================================================== */

(function (window) {
    'use strict';

    var TILE_URL = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
    var TILE_ATTRIBUTION = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors';

    function init(container, options) {
        if (! container) {
            return null;
        }

        if (! window.L) {
            container.classList.add('is-unavailable');
            return null;
        }

        var settings = options || {};

        var map = window.L.map(container, {
            zoomControl: true,
            scrollWheelZoom: false,      // avoid hijacking page scroll
            attributionControl: true
        });

        window.L.tileLayer(TILE_URL, {
            maxZoom: 19,
            attribution: TILE_ATTRIBUTION
        }).addTo(map);

        var userMarker = null;
        var accuracyCircle = null;

        function setUser(latitude, longitude, accuracy) {
            var point = [latitude, longitude];

            if (userMarker) {
                userMarker.setLatLng(point);
            } else {
                userMarker = window.L.circleMarker(point, {
                    radius: 9,
                    color: '#ffffff',
                    weight: 3,
                    fillColor: '#0f766e',
                    fillOpacity: 1
                }).addTo(map);

                userMarker.bindTooltip('You are here', { direction: 'top', offset: [0, -8] });
            }

            if (typeof accuracy === 'number' && isFinite(accuracy)) {
                if (accuracyCircle) {
                    accuracyCircle.setLatLng(point).setRadius(accuracy);
                } else {
                    accuracyCircle = window.L.circle(point, {
                        radius: accuracy,
                        color: '#0f766e',
                        weight: 1,
                        fillColor: '#2dd4bf',
                        fillOpacity: 0.12
                    }).addTo(map);
                }
            }
        }

        if (typeof settings.latitude === 'number' && typeof settings.longitude === 'number') {
            setUser(settings.latitude, settings.longitude, settings.accuracy);
            map.setView([settings.latitude, settings.longitude], 15);
        } else {
            map.setView([10.3157, 123.8854], 13);
        }

        // Recalculate after the card becomes visible (tabs, responsive reflow).
        window.setTimeout(function () { map.invalidateSize(); }, 250);

        return {
            map: map,
            setUser: setUser
        };
    }

    window.CanvassMap = { init: init };
})(window);
