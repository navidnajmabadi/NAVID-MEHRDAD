/* SIPAW maps: one place for the OpenStreetMap tile rules. Load right after Leaflet.
 * - Uses OSM's current address (the a/b/c subdomains are retired) and the attribution OSM asks for.
 * - If tiles keep failing (blocked network, OSM refusing), says so on the map instead of a silent grey box. */
(function () {
  if (!window.L || L.__sipawTiles) return;
  L.__sipawTiles = true;
  var orig = L.tileLayer;
  L.tileLayer = function (url, opts) {
    if (!/tile\.openstreetmap\.org/.test(String(url))) return orig.call(L, url, opts);
    opts = L.Util.extend({}, opts || {}, {
      maxZoom: Math.min((opts && opts.maxZoom) || 19, 19),
      attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors'
    });
    var layer = orig.call(L, 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', opts);
    var fails = 0, loaded = 0, shown = false;
    layer.on('tileload', function () { loaded++; });
    layer.on('tileerror', function () {
      fails++;
      if (shown || loaded > 0 || fails < 4 || !layer._map) return;
      shown = true;
      var box = L.DomUtil.create('div', 'map-tiles-note');
      box.setAttribute('role', 'status');
      box.textContent = 'The map could not load right now. Check your connection; everything else still works.';
      box.style.cssText = 'position:absolute;left:12px;right:12px;top:12px;z-index:500;padding:10px 12px;border-radius:12px;background:#fff;color:#2b2420;font:600 13px/1.35 system-ui,sans-serif;box-shadow:0 2px 10px rgba(0,0,0,.15)';
      layer._map.getContainer().appendChild(box);
      // Admin -> Errors picks this up through error-report.js (signed-in pages only).
      try { window.dispatchEvent(new ErrorEvent('error', {message: 'Map tiles failed to load (OpenStreetMap)'})); } catch (e) {}
    });
    return layer;
  };
})();
