(function () {
	var MOBILE = '(max-width: 800px)';
	var menuIcon =
		'<svg class="docs-nav-toggle-icon" width="22" height="22" viewBox="0 0 22 22" aria-hidden="true" focusable="false"><path d="M3 6h16M3 11h16M3 16h16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
	var closeIcon =
		'<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false"><path d="M4 4l10 10M14 4L4 14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

	function isMobile() {
		return window.matchMedia(MOBILE).matches;
	}

	function focusable(container) {
		return Array.prototype.slice
			.call(container.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'))
			.filter(function (el) {
				return !el.hasAttribute('disabled') && el.getAttribute('aria-hidden') !== 'true';
			});
	}

	function setup() {
		var sidebar = document.querySelector('.docs-sidebar');
		var header = document.querySelector('.docs-header');
		if (!sidebar || !header || sidebar.dataset.docsNavReady === 'true') {
			return;
		}
		sidebar.dataset.docsNavReady = 'true';

		document.documentElement.classList.add('docs-js');

		if (!sidebar.id) {
			sidebar.id = 'docs-sidebar';
		}

		var toggle = header.querySelector('.docs-nav-toggle');
		if (!toggle) {
			toggle = document.createElement('button');
			toggle.type = 'button';
			toggle.className = 'docs-nav-toggle';
			toggle.innerHTML = menuIcon;
			header.insertBefore(toggle, header.firstChild);
		}
		toggle.setAttribute('aria-controls', sidebar.id);
		toggle.setAttribute('aria-expanded', 'false');
		if (isMobile()) {
			sidebar.setAttribute('inert', '');
		}
		if (!toggle.getAttribute('aria-label')) {
			toggle.setAttribute('aria-label', 'Open documentation menu');
		}

		var overlay = document.querySelector('.docs-nav-overlay');
		if (!overlay) {
			overlay = document.createElement('div');
			overlay.className = 'docs-nav-overlay';
			overlay.hidden = true;
			document.body.appendChild(overlay);
		}

		var closeBtn = sidebar.querySelector('.docs-nav-close');
		if (!closeBtn) {
			closeBtn = document.createElement('button');
			closeBtn.type = 'button';
			closeBtn.className = 'docs-nav-close';
			closeBtn.setAttribute('aria-label', 'Close documentation menu');
			closeBtn.innerHTML = closeIcon;
			sidebar.insertBefore(closeBtn, sidebar.firstChild);
		}

		var lastFocus = null;
		var locked = [];

		function setBackgroundInert(inert) {
			if (inert) {
				var nodes = document.querySelectorAll('header, .docs-header, .docs-main, main, footer, .docs-footer, .skip-link');
				Array.prototype.forEach.call(nodes, function (node) {
					if (sidebar.contains(node) || node.contains(sidebar)) {
						return;
					}
					if (!node.hasAttribute('inert')) {
						node.setAttribute('inert', '');
						locked.push(node);
					}
				});
				return;
			}
			locked.forEach(function (node) {
				node.removeAttribute('inert');
			});
			locked = [];
		}

		function setOpen(open) {
			open = !!(open && isMobile());
			sidebar.classList.toggle('is-open', open);
			document.body.classList.toggle('docs-nav-open', open);
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.setAttribute('aria-label', open ? 'Close documentation menu' : 'Open documentation menu');
			overlay.hidden = !open;
			if (open) {
				sidebar.removeAttribute('inert');
				sidebar.setAttribute('role', 'dialog');
				sidebar.setAttribute('aria-modal', 'true');
				sidebar.setAttribute('aria-label', 'Documentation');
				lastFocus = document.activeElement;
				setBackgroundInert(true);
				window.requestAnimationFrame(function () {
					closeBtn.focus();
				});
			} else {
				sidebar.removeAttribute('role');
				sidebar.removeAttribute('aria-modal');
				sidebar.removeAttribute('aria-label');
				if (isMobile()) {
					sidebar.setAttribute('inert', '');
				} else {
					sidebar.removeAttribute('inert');
				}
				setBackgroundInert(false);
				if (lastFocus && typeof lastFocus.focus === 'function') {
					lastFocus.focus();
				}
				lastFocus = null;
			}
		}

		toggle.addEventListener('click', function () {
			setOpen(!sidebar.classList.contains('is-open'));
		});
		closeBtn.addEventListener('click', function () {
			setOpen(false);
		});
		overlay.addEventListener('click', function () {
			setOpen(false);
		});
		sidebar.addEventListener('click', function (event) {
			var link = event.target.closest('a');
			if (link && isMobile()) {
				setOpen(false);
			}
		});
		document.addEventListener('keydown', function (event) {
			if (!sidebar.classList.contains('is-open')) {
				return;
			}
			if (event.key === 'Escape') {
				event.preventDefault();
				setOpen(false);
				return;
			}
			if (event.key !== 'Tab') {
				return;
			}
			var items = focusable(sidebar);
			if (!items.length) {
				return;
			}
			var first = items[0];
			var last = items[items.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		});
		window.addEventListener('resize', function () {
			if (!isMobile()) {
				if (sidebar.classList.contains('is-open')) {
					setOpen(false);
				}
				sidebar.removeAttribute('inert');
			} else if (!sidebar.classList.contains('is-open')) {
				sidebar.setAttribute('inert', '');
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', setup);
	} else {
		setup();
	}
})();
