// Copy buttons for code blocks. Everything else works without JavaScript.
document.querySelectorAll('[data-copy]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var pre = document.getElementById(btn.getAttribute('data-copy'));
    if (!pre || !navigator.clipboard) return;
    navigator.clipboard.writeText(pre.innerText).then(function () {
      var old = btn.textContent;
      btn.textContent = 'Copied';
      setTimeout(function () { btn.textContent = old; }, 1500);
    });
  });
});

// Mobile / tablet menu button (the panel layout lives in site.css under html.js).
(function () {
  var toggle = document.querySelector('.nav-toggle');
  var nav = document.getElementById('site-nav');
  if (!toggle || !nav) return;
  var compact = window.matchMedia('(max-width: 960px)');

  function isOpen() { return toggle.getAttribute('aria-expanded') === 'true'; }
  function setOpen(open) {
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    nav.classList.toggle('is-open', open);
  }

  toggle.addEventListener('click', function () { setOpen(!isOpen()); });

  // Close after choosing a link (including same-page anchors).
  nav.addEventListener('click', function (e) {
    if (e.target.closest('a') && isOpen()) setOpen(false);
  });

  // Esc closes the panel and returns focus to the button.
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && isOpen()) {
      setOpen(false);
      if (compact.matches) toggle.focus();
    }
  });

  // Tap / click outside the header closes the panel.
  document.addEventListener('click', function (e) {
    if (isOpen() && !toggle.contains(e.target) && !nav.contains(e.target)) setOpen(false);
  });

  // Leaving the compact layout (e.g. rotating a tablet) resets the panel.
  function onChange() { if (!compact.matches && isOpen()) setOpen(false); }
  if (compact.addEventListener) compact.addEventListener('change', onChange);
  else if (compact.addListener) compact.addListener(onChange);
})();

// Light/dark theme toggle. The saved choice ("light" or "dark") lives in localStorage
// under "jwt-theme"; with no saved choice the page follows the system setting.
// The inline script in <head> applies the saved choice before first paint.
(function () {
  var KEY = 'jwt-theme';
  var root = document.documentElement;
  var btn = document.querySelector('.theme-toggle');
  var systemDark = window.matchMedia('(prefers-color-scheme: dark)');

  function saved() {
    try { var t = localStorage.getItem(KEY); return (t === 'light' || t === 'dark') ? t : null; } catch (e) { return null; }
  }
  function current() { return saved() || (systemDark.matches ? 'dark' : 'light'); }

  function apply(theme) {
    if (theme) root.setAttribute('data-theme', theme); else root.removeAttribute('data-theme');
    if (!btn) return;
    var dark = current() === 'dark';
    btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
    // The label names the theme the button switches to.
    var label = dark ? 'Switch to light theme' : 'Switch to dark theme';
    btn.setAttribute('aria-label', label);
    btn.setAttribute('title', label);
    // Browser UI colour (mobile address bar): follow the chosen theme when there is one.
    document.querySelectorAll('meta[name="theme-color"]').forEach(function (meta) {
      var forDark = (meta.getAttribute('media') || '').indexOf('dark') !== -1;
      if (theme) meta.setAttribute('content', theme === 'dark' ? '#0F1C2E' : '#FEFDF0');
      else meta.setAttribute('content', forDark ? '#0F1C2E' : '#FEFDF0');
    });
  }

  apply(saved());

  if (btn) {
    btn.addEventListener('click', function () {
      var next = current() === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem(KEY, next); } catch (e) {}
      apply(next);
    });
  }

  // Follow system changes while the visitor hasn't chosen a theme.
  function onSystem() { if (!saved()) apply(null); }
  if (systemDark.addEventListener) systemDark.addEventListener('change', onSystem);
  else if (systemDark.addListener) systemDark.addListener(onSystem);

  // Keep tabs in sync when the theme is changed in another tab.
  window.addEventListener('storage', function (e) { if (e.key === KEY) apply(saved()); });
})();

// Docs menu: always open next to the article on wide screens, collapsed on narrow ones.
// Without JavaScript the menu stays open.
(function () {
  var menu = document.querySelector('.docs-menu');
  if (!menu) return;
  var narrow = window.matchMedia('(max-width: 980px)');
  function sync() { menu.open = !narrow.matches; }
  sync();
  if (narrow.addEventListener) narrow.addEventListener('change', sync);
  else if (narrow.addListener) narrow.addListener(sync);
})();
