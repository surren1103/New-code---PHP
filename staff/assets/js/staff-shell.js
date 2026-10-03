/* Staff Portal shell: navigation drawer (mobile) and collapsible sidebar (desktop).
   Presentation only. It never reads or changes permissions: the menu itself is
   rendered server-side by header.php from the existing permission logic. */
(function () {
  'use strict';

  var body = document.body;
  var nav = document.getElementById('portal-nav');
  var btn = document.getElementById('portal-nav-btn');
  var backdrop = document.getElementById('portal-backdrop');
  if (!nav || !btn) { return; }

  var desktop = window.matchMedia('(min-width: 992px)');
  var KEY = 'portalNavCollapsed';
  var lastFocus = null;

  function store(value) { try { localStorage.setItem(KEY, value); } catch (e) { /* storage may be blocked */ } }
  function read() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }

  function labelFor(state) {
    if (desktop.matches) { return state ? 'Expand sidebar' : 'Collapse sidebar'; }
    return state ? 'Close navigation menu' : 'Open navigation menu';
  }

  function setCollapsed(collapsed, persist) {
    body.classList.toggle('portal-collapsed', collapsed);
    btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    btn.setAttribute('aria-label', labelFor(collapsed));
    if (persist) { store(collapsed ? '1' : '0'); }
  }

  function setDrawer(open) {
    body.classList.toggle('portal-nav-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-label', labelFor(open));
    if (backdrop) { backdrop.hidden = !open; }
    if (open) {
      lastFocus = document.activeElement;
      var first = nav.querySelector('a[href]');
      if (first) { first.focus(); }
    } else if (lastFocus && lastFocus.focus) {
      lastFocus.focus();
      lastFocus = null;
    }
  }

  function sync() {
    if (desktop.matches) {
      body.classList.remove('portal-nav-open');
      if (backdrop) { backdrop.hidden = true; }
      setCollapsed(read() === '1', false);
    } else {
      body.classList.remove('portal-collapsed');
      btn.setAttribute('aria-expanded', body.classList.contains('portal-nav-open') ? 'true' : 'false');
      btn.setAttribute('aria-label', labelFor(body.classList.contains('portal-nav-open')));
    }
  }

  btn.addEventListener('click', function () {
    if (desktop.matches) { setCollapsed(!body.classList.contains('portal-collapsed'), true); }
    else { setDrawer(!body.classList.contains('portal-nav-open')); }
  });

  /* collapsed rail: clicking a group icon (no hover on touch screens) opens the full menu */
  nav.addEventListener('click', function (e) {
    if (!desktop.matches || !body.classList.contains('portal-collapsed')) { return; }
    if (e.target.closest && e.target.closest('.portal-group__title')) { setCollapsed(false, false); }
  });

  if (backdrop) { backdrop.addEventListener('click', function () { setDrawer(false); }); }

  document.addEventListener('keydown', function (e) {
    if (!body.classList.contains('portal-nav-open')) { return; }
    if (e.key === 'Escape') { e.preventDefault(); setDrawer(false); btn.focus(); return; }
    if (e.key === 'Tab') {            /* keep keyboard focus inside the open drawer */
      var items = Array.prototype.slice.call(nav.querySelectorAll('a[href]'));
      items.unshift(btn);
      var i = items.indexOf(document.activeElement);
      var next = e.shiftKey ? (i <= 0 ? items.length - 1 : i - 1) : (i === -1 || i === items.length - 1 ? 0 : i + 1);
      e.preventDefault(); items[next].focus();
    }
  });

  var change = desktop.addEventListener ? 'addEventListener' : 'addListener';
  desktop[change]('change', sync);

  /* landmark + skip-link target for the existing page markup */
  var main = document.querySelector('.main-content');
  if (main) {
    if (!main.id) { main.id = 'portal-main'; }
    main.setAttribute('role', 'main');
    main.setAttribute('tabindex', '-1');
  }

  sync();

  /* keep the current page visible in a long sidebar */
  var current = nav.querySelector('a.active');
  if (current && current.scrollIntoView) { current.scrollIntoView({ block: 'nearest' }); }
}());
