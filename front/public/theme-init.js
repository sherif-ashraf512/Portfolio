/* Sets theme and direction before the first paint, so nothing flashes.
   A file rather than an inline script, so the Content-Security-Policy can forbid inline scripts. */
(function () {
  try {
    var d = document.documentElement;
    var th = localStorage.getItem("theme");
    if (th !== "dark" && th !== "light") th = matchMedia("(prefers-color-scheme: light)").matches ? "light" : "dark";
    d.dataset.theme = th;
    var path = location.pathname;
    var en = /^\/en\/?$/.test(path) || localStorage.getItem("lang") === "en";
    d.lang = en ? "en" : "ar";
    d.dir = en ? "ltr" : "rtl";
  } catch (e) {}
})();
