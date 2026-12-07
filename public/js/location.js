/* ==========================================================================
   Canvass location helper
   --------------------------------------------------------------------------
   Thin wrapper around two browser/OSS libraries:

   - Geolocation API  (navigator.geolocation) for the member's coordinates.
   - OpenStreetMap Nominatim for reverse geocoding (coordinates -> address).

   Exposed as `window.CanvassLocation`:

     CanvassLocation.getPosition(options)   -> Promise<{latitude, longitude, accuracy}>
     CanvassLocation.requestPermission()    -> Promise<{state, position}> (opens the browser prompt)
     CanvassLocation.getPermissionState()   -> Promise<"granted"|"denied"|"prompt"|"unsupported">
     CanvassLocation.watchPermission(fn)    -> cleanup() (calls fn when the state changes)
     CanvassLocation.reverseGeocode(lat,lng) -> Promise<{label, address}>
     CanvassLocation.describe(lat, lng)      -> Promise<{label, address, resolved}>
     CanvassLocation.formatCoords(lat, lng)  -> "10.31570, 123.88540"
     CanvassLocation.formatAccuracy(meters)  -> "± 25 m"

   Nominatim is rate limited to ~1 request/second, so results are cached in
   sessionStorage rounded to 4 decimals (~11 m). Calls never throw a network
   error at the UI: `describe()` always resolves with a fallback label.
   ========================================================================== */

(function (window, navigator) {
    'use strict';

    var NOMINATIM_ENDPOINT = 'https://nominatim.openstreetmap.org/reverse';
    var CACHE_PREFIX = 'canvass.geocode:';
    var DEFAULT_OPTIONS = {
        enableHighAccuracy: true,
        timeout: 10000,
        maximumAge: 60000
    };

    var ERROR_MESSAGES = {
        1: 'Location permission was denied.',
        2: 'Your location is unavailable right now.',
        3: 'Location lookup timed out.'
    };

    function cacheKey(latitude, longitude) {
        return CACHE_PREFIX + Number(latitude).toFixed(4) + ',' + Number(longitude).toFixed(4);
    }

    function readCache(key) {
        try {
            var raw = window.sessionStorage.getItem(key);
            return raw ? JSON.parse(raw) : null;
        } catch (error) {
            return null;
        }
    }

    function writeCache(key, value) {
        try {
            window.sessionStorage.setItem(key, JSON.stringify(value));
        } catch (error) {
            /* storage may be disabled — caching is optional */
        }
    }

    /**
     * Browser permission state for geolocation:
     * "granted", "denied", "prompt" or "unsupported".
     */
    function getPermissionState() {
        if (! navigator.geolocation) {
            return Promise.resolve('unsupported');
        }

        if (! navigator.permissions || ! navigator.permissions.query) {
            // Safari (older) does not expose the Permissions API for geolocation.
            return Promise.resolve('prompt');
        }

        return navigator.permissions.query({ name: 'geolocation' })
            .then(function (status) {
                return status.state;
            })
            .catch(function () {
                return 'prompt';
            });
    }

    /**
     * React when the member changes the permission in the browser UI.
     * Returns a no-op cleanup function when watching is not supported.
     */
    function watchPermission(onChange) {
        if (! navigator.permissions || ! navigator.permissions.query) {
            return function () {};
        }

        var permission = null;

        navigator.permissions.query({ name: 'geolocation' })
            .then(function (status) {
                permission = status;
                status.onchange = function () {
                    onChange(status.state);
                };
            })
            .catch(function () {
                /* ignore — the button still works */
            });

        return function () {
            if (permission) {
                permission.onchange = null;
            }
        };
    }

    /**
     * Ask the browser for the current coordinates.
     * Rejects with a human readable Error when it is not possible.
     */
    function getPosition(options) {
        return new Promise(function (resolve, reject) {
            if (!navigator.geolocation) {
                reject(new Error('This browser does not support geolocation.'));
                return;
            }

            var settings = {};
            Object.keys(DEFAULT_OPTIONS).forEach(function (key) {
                settings[key] = DEFAULT_OPTIONS[key];
            });
            Object.keys(options || {}).forEach(function (key) {
                settings[key] = options[key];
            });

            navigator.geolocation.getCurrentPosition(
                function (position) {
                    resolve({
                        latitude: position.coords.latitude,
                        longitude: position.coords.longitude,
                        accuracy: position.coords.accuracy
                    });
                },
                function (error) {
                    var failure = new Error(ERROR_MESSAGES[error.code] || 'Unable to read your location.');
                    failure.code = error.code;
                    reject(failure);
                },
                settings
            );
        });
    }

    /**
     * Explicitly request permission to use the browser's location.
     *
     * There is no standalone API that opens the geolocation prompt in every
     * browser, so this does two things:
     *
     *   1. Tries `navigator.permissions.request({ name: 'geolocation' })` when
     *      the browser implements it (wrapped in try/catch — most browsers do
     *      not support request() for geolocation and reject it).
     *   2. Calls getCurrentPosition(), which is the call that actually opens
     *      the browser's "Allow this site to know your location?" prompt.
     *
     * Resolves with `{ state: 'granted', position }`. Rejects with a readable
     * Error (with `error.code === 1` when permission was denied).
     */
    function requestPermission(options) {
        var permission = Promise.resolve(null);

        if (navigator.permissions && typeof navigator.permissions.request === 'function') {
            try {
                permission = Promise.resolve(navigator.permissions.request({ name: 'geolocation' }))
                    .catch(function () {
                        // Unsupported permission name or blocked request — fall
                        // through to getCurrentPosition(), which still prompts.
                        return null;
                    });
            } catch (error) {
                permission = Promise.resolve(null);
            }
        }

        return permission.then(function (status) {
            if (status && status.state === 'denied') {
                var failure = new Error(ERROR_MESSAGES[1]);
                failure.code = 1;
                throw failure;
            }

            return getPosition(options).then(function (position) {
                return { state: 'granted', position: position };
            });
        });
    }

    /**
     * Turn part of a Nominatim response into "Barangay, City, Province".
     */
    function formatLabel(data) {
        var address = (data && data.address) || {};
        var parts = [
            address.neighbourhood || address.suburb || address.quarter || address.village || address.hamlet,
            address.city || address.town || address.municipality || address.county,
            address.state || address.region
        ].filter(Boolean);

        // Drop duplicates such as "Cebu City, Cebu City".
        var unique = parts.filter(function (part, index) {
            return parts.indexOf(part) === index;
        });

        if (unique.length) {
            return unique.join(', ');
        }

        if (data && data.display_name) {
            return data.display_name.split(',').slice(0, 2).join(',').trim();
        }

        return 'Your current location';
    }

    /**
     * Coordinates -> readable address (via OpenStreetMap Nominatim).
     */
    function reverseGeocode(latitude, longitude) {
        var key = cacheKey(latitude, longitude);
        var cached = readCache(key);

        if (cached) {
            return Promise.resolve(cached);
        }

        var url = NOMINATIM_ENDPOINT
            + '?format=jsonv2&zoom=18&addressdetails=1&accept-language=en'
            + '&lat=' + encodeURIComponent(latitude)
            + '&lon=' + encodeURIComponent(longitude);

        return fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'omit'
        }).then(function (response) {
            if (! response.ok) {
                throw new Error('Address lookup failed (' + response.status + ').');
            }

            return response.json();
        }).then(function (data) {
            var result = {
                label: formatLabel(data),
                address: (data && data.display_name) || ''
            };

            writeCache(key, result);

            return result;
        });
    }

    /**
     * Always resolves. Falls back to a coordinate label when the geocoder is
     * unavailable (offline, blocked, rate limited…).
     */
    function describe(latitude, longitude) {
        return reverseGeocode(latitude, longitude).catch(function () {
            return {
                label: 'Current location',
                address: formatCoords(latitude, longitude),
                resolved: false
            };
        }).then(function (result) {
            if (typeof result.resolved === 'undefined') {
                result.resolved = true;
            }

            return result;
        });
    }

    function formatCoords(latitude, longitude) {
        return Number(latitude).toFixed(5) + ', ' + Number(longitude).toFixed(5);
    }

    function formatAccuracy(meters) {
        if (typeof meters !== 'number' || ! isFinite(meters)) {
            return '';
        }

        return '± ' + Math.round(meters) + ' m';
    }

    window.CanvassLocation = {
        getPosition: getPosition,
        requestPermission: requestPermission,
        getPermissionState: getPermissionState,
        watchPermission: watchPermission,
        reverseGeocode: reverseGeocode,
        describe: describe,
        formatLabel: formatLabel,
        formatCoords: formatCoords,
        formatAccuracy: formatAccuracy
    };
})(window, navigator);
