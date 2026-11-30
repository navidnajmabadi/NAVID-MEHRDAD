/* Paw prints walk across the screen while the next page loads (only if it takes more than a moment). */
(function () {
  "use strict";
  var el = document.getElementById("pawLoad");
  if (!el) return;
  var timer = null;
  function show() { clearTimeout(timer); timer = setTimeout(function () { el.hidden = false; }, 350); }
  function hide() { clearTimeout(timer); el.hidden = true; }
  window.SIPAW_LOADING = { show: show, hide: hide };
  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest("a[href]");
    if (!a || a.target === "_blank" || a.hasAttribute("download") || a.hasAttribute("data-no-loader")) return;
    var url;
    try { url = new URL(a.href, location.href); } catch (err) { return; }
    if (url.origin !== location.origin || (url.pathname === location.pathname && url.hash)) return;
    if (/\.(pdf|png|jpe?g|webp)$/i.test(url.pathname) || /logout/.test(url.pathname)) return;
    show();
  });
  document.addEventListener("submit", function (e) {
    var f = e.target;
    if (e.defaultPrevented || !f || f.hasAttribute("data-no-loader") || f.target === "_blank") return;
    show();
  });
  window.addEventListener("pageshow", hide);
  window.addEventListener("pagehide", function () { clearTimeout(timer); });
})();
