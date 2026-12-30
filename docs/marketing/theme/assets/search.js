(function () {
	var pagefindPromise = null;
	var dialog = null;
	var input = null;
	var resultsEl = null;
	var statusEl = null;
	var lastFocus = null;
	var activeIndex = -1;
	var items = [];
	var searchTimer = 0;
	var searchSerial = 0;

	function isApple() {
		return /Mac|iPhone|iPad|iPod/.test(navigator.platform || '') || /Mac OS X/.test(navigator.userAgent || '');
	}

	function shortcutLabel() {
		return isApple() ? '⌘K' : 'Ctrl+K';
	}

	function siteRootUrl() {
		var script = document.querySelector('script[src*="assets/search.js"]');
		var root = script && script.getAttribute('data-pagefind-root');
		if (!root) {
			return new URL('./', window.location.href).href;
		}
		return new URL(root, window.location.href).href;
	}

	function resolveResultUrl(href) {
		if (!href) {
			return siteRootUrl();
		}
		if (/^https?:\/\//i.test(href)) {
			return href;
		}
		var root = new URL(siteRootUrl());
		if (href.charAt(0) === '/') {
			if (href.indexOf(root.pathname) === 0) {
				return root.origin + href;
			}
			return root.origin + root.pathname + href.replace(/^\//, '');
		}
		return new URL(href, root).href;
	}

	function loadPagefind() {
		if (pagefindPromise) {
			return pagefindPromise;
		}
		var root = siteRootUrl();
		pagefindPromise = import(root + 'pagefind/pagefind.js').then(function (pagefind) {
			var ready = Promise.resolve();
			if (typeof pagefind.options === 'function') {
				ready = ready.then(function () {
					return pagefind.options({ baseUrl: new URL(root).pathname });
				});
			}
			if (typeof pagefind.init === 'function') {
				ready = ready.then(function () {
					return pagefind.init();
				});
			}
			return ready.then(function () {
				return pagefind;
			});
		});
		return pagefindPromise;
	}

	function stripHtml(html) {
		var node = document.createElement('div');
		node.innerHTML = html || '';
		return (node.textContent || '').replace(/\s+/g, ' ').trim();
	}

	function searchLive(query) {
		var endpoint = new URL('wp-json/wp/v2/pages', siteRootUrl());
		endpoint.searchParams.set('search', query);
		endpoint.searchParams.set('per_page', '8');
		endpoint.searchParams.set('_fields', 'link,title,excerpt');
		return fetch(endpoint.toString(), { credentials: 'same-origin' }).then(function (response) {
			if (!response.ok) {
				throw new Error('live search failed');
			}
			return response.json();
		}).then(function (pages) {
			return (pages || []).map(function (page) {
				var title = stripHtml(page.title && page.title.rendered);
				return {
					page: title,
					heading: title,
					excerpt: stripHtml(page.excerpt && page.excerpt.rendered),
					url: page.link
				};
			});
		});
	}

	function probeLiveSearch() {
		var endpoint = new URL('wp-json/wp/v2/pages', siteRootUrl());
		endpoint.searchParams.set('per_page', '1');
		endpoint.searchParams.set('_fields', 'id');
		return fetch(endpoint.toString(), { credentials: 'same-origin' }).then(function (response) {
			if (!response.ok) {
				throw new Error('live search failed');
			}
			return true;
		});
	}

	function focusable(container) {
		return Array.prototype.slice
			.call(container.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), [tabindex]:not([tabindex="-1"])'))
			.filter(function (el) {
				return !el.hasAttribute('disabled') && el.getAttribute('aria-hidden') !== 'true' && el.getClientRects().length > 0;
			});
	}

	function setStatus(text) {
		statusEl.textContent = text;
	}

	function renderResults(rows) {
		items = rows;
		activeIndex = rows.length ? 0 : -1;
		resultsEl.innerHTML = '';
		rows.forEach(function (row, index) {
			var link = document.createElement('a');
			link.className = 'docs-search-result';
			link.href = row.url;
			link.id = 'docs-search-result-' + index;
			link.setAttribute('role', 'option');
			link.innerHTML =
				'<span class="docs-search-result-page"></span>' +
				'<span class="docs-search-result-heading"></span>' +
				'<span class="docs-search-result-snippet"></span>';
			link.querySelector('.docs-search-result-page').textContent = row.page;
			link.querySelector('.docs-search-result-heading').textContent = row.heading;
			link.querySelector('.docs-search-result-snippet').innerHTML = row.excerpt;
			resultsEl.appendChild(link);
		});
		syncActive();
	}

	function syncActive() {
		var links = resultsEl.querySelectorAll('.docs-search-result');
		for (var i = 0; i < links.length; i++) {
			var active = i === activeIndex;
			links[i].classList.toggle('is-active', active);
			links[i].setAttribute('aria-selected', active ? 'true' : 'false');
			if (active) {
				links[i].scrollIntoView({ block: 'nearest' });
			}
		}
		if (activeIndex >= 0) {
			input.setAttribute('aria-activedescendant', 'docs-search-result-' + activeIndex);
		} else {
			input.removeAttribute('aria-activedescendant');
		}
	}

	function flattenResults(data) {
		var page = (data.meta && data.meta.title) || data.url;
		var rows = [];
		if (data.sub_results && data.sub_results.length) {
			data.sub_results.forEach(function (sub) {
				rows.push({
					page: page,
					heading: sub.title || page,
					excerpt: sub.excerpt || data.excerpt || '',
					url: resolveResultUrl(sub.url || data.url)
				});
			});
			return rows;
		}
		rows.push({
			page: page,
			heading: page,
			excerpt: data.excerpt || '',
			url: resolveResultUrl(data.url)
		});
		return rows;
	}

	function runSearch(query) {
		var serial = ++searchSerial;
		query = (query || '').trim();
		if (!query) {
			renderResults([]);
			setStatus('Type to search the documentation.');
			return;
		}
		setStatus('Searching…');
		loadPagefind()
			.then(function (pagefind) {
				return pagefind.search(query);
			})
			.then(function (search) {
				var top = search.results.slice(0, 8);
				return Promise.all(top.map(function (result) {
					return result.data();
				}));
			})
			.then(function (pages) {
				if (serial !== searchSerial) {
					return;
				}
				var rows = [];
				pages.forEach(function (data) {
					rows = rows.concat(flattenResults(data));
				});
				renderResults(rows.slice(0, 12));
				setStatus(rows.length ? rows.length + ' results' : 'No results for “' + query + '”.');
			})
			.catch(function () {
				return searchLive(query).then(function (rows) {
					if (serial !== searchSerial) {
						return;
					}
					renderResults(rows.slice(0, 12));
					setStatus(rows.length ? rows.length + ' results' : 'No results for “' + query + '”.');
				});
			})
			.catch(function () {
				if (serial !== searchSerial) {
					return;
				}
				renderResults([]);
				setStatus('Search is available on the published site.');
			});
	}

	function openSearch(trigger) {
		if (!dialog) {
			return;
		}
		lastFocus = trigger || document.activeElement;
		dialog.hidden = false;
		document.body.classList.add('docs-search-open');
		input.value = '';
		renderResults([]);
		setStatus('Type to search the documentation.');
		window.requestAnimationFrame(function () {
			input.focus();
		});
		loadPagefind().catch(function () {
			return probeLiveSearch();
		}).catch(function () {
			setStatus('Search is available on the published site.');
		});
	}

	function closeSearch() {
		if (!dialog || dialog.hidden) {
			return;
		}
		dialog.hidden = true;
		document.body.classList.remove('docs-search-open');
		if (lastFocus && typeof lastFocus.focus === 'function') {
			lastFocus.focus();
		}
		lastFocus = null;
	}

	function moveActive(delta) {
		if (!items.length) {
			return;
		}
		activeIndex = (activeIndex + delta + items.length) % items.length;
		syncActive();
	}

	function openActive() {
		if (activeIndex < 0 || !items[activeIndex]) {
			return;
		}
		window.location.href = items[activeIndex].url;
	}

	function buildDialog() {
		dialog = document.createElement('div');
		dialog.className = 'docs-search-modal';
		dialog.hidden = true;
		dialog.innerHTML =
			'<div class="docs-search-backdrop" data-docs-search-close></div>' +
			'<div class="docs-search-dialog" id="docs-search-dialog" role="dialog" aria-modal="true" aria-labelledby="docs-search-title">' +
			'<div class="docs-search-dialog-head">' +
			'<h2 id="docs-search-title">Search</h2>' +
			'<button type="button" class="docs-search-close" data-docs-search-close aria-label="Close search">Esc</button>' +
			'</div>' +
			'<label class="docs-search-label" for="docs-search-input">Search documentation</label>' +
			'<input id="docs-search-input" class="docs-search-input" type="search" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-controls="docs-search-results" aria-autocomplete="list">' +
			'<p class="docs-search-status" id="docs-search-status" role="status"></p>' +
			'<div class="docs-search-results" id="docs-search-results" role="listbox"></div>' +
			'</div>';
		document.body.appendChild(dialog);
		input = dialog.querySelector('#docs-search-input');
		resultsEl = dialog.querySelector('#docs-search-results');
		statusEl = dialog.querySelector('#docs-search-status');

		dialog.addEventListener('click', function (event) {
			if (event.target.closest('[data-docs-search-close]')) {
				closeSearch();
			}
		});
		input.addEventListener('input', function () {
			window.clearTimeout(searchTimer);
			var value = input.value;
			searchTimer = window.setTimeout(function () {
				runSearch(value);
			}, 120);
		});
	}

	function addMenuTrigger() {
		var sidebar = document.querySelector('.docs-sidebar');
		if (!sidebar || sidebar.querySelector('[data-docs-search-open]')) {
			return;
		}
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'docs-search-trigger docs-search-trigger-menu';
		button.setAttribute('data-docs-search-open', '');
		button.setAttribute('aria-haspopup', 'dialog');
		button.setAttribute('aria-controls', 'docs-search-dialog');
		button.innerHTML = '<span>Search</span><kbd class="docs-search-shortcut" data-docs-search-shortcut></kbd>';
		var label = sidebar.querySelector('.docs-sidebar-label');
		if (label && label.nextSibling) {
			sidebar.insertBefore(button, label.nextSibling);
		} else {
			sidebar.insertBefore(button, sidebar.firstChild);
		}
	}

	function typingTarget(target) {
		if (!target) {
			return false;
		}
		var tag = (target.tagName || '').toLowerCase();
		return tag === 'input' || tag === 'textarea' || tag === 'select' || target.isContentEditable;
	}

	function boot() {
		if (!document.querySelector('[data-docs-search-open]')) {
			return;
		}
		buildDialog();
		addMenuTrigger();
		var hint = shortcutLabel();
		Array.prototype.forEach.call(document.querySelectorAll('[data-docs-search-shortcut]'), function (node) {
			node.textContent = hint;
		});

		document.addEventListener('click', function (event) {
			var trigger = event.target.closest('[data-docs-search-open]');
			if (!trigger) {
				return;
			}
			event.preventDefault();
			var sidebar = document.querySelector('.docs-sidebar');
			if (sidebar && sidebar.classList.contains('is-open')) {
				var close = sidebar.querySelector('.docs-nav-close');
				if (close) {
					close.click();
				}
			}
			openSearch(trigger);
		});

		document.addEventListener('keydown', function (event) {
			var key = event.key;
			var metaK = (event.metaKey || event.ctrlKey) && (key === 'k' || key === 'K');
			if (metaK) {
				event.preventDefault();
				if (dialog.hidden) {
					openSearch(document.querySelector('.docs-header [data-docs-search-open]'));
				} else {
					closeSearch();
				}
				return;
			}
			if (key === '/' && dialog.hidden && !typingTarget(event.target) && !event.metaKey && !event.ctrlKey && !event.altKey) {
				event.preventDefault();
				openSearch(document.querySelector('.docs-header [data-docs-search-open]'));
				return;
			}
			if (dialog.hidden) {
				return;
			}
			if (key === 'Escape') {
				event.preventDefault();
				closeSearch();
				return;
			}
			if (key === 'ArrowDown') {
				event.preventDefault();
				moveActive(1);
				return;
			}
			if (key === 'ArrowUp') {
				event.preventDefault();
				moveActive(-1);
				return;
			}
			if (key === 'Enter' && document.activeElement === input) {
				event.preventDefault();
				openActive();
				return;
			}
			if (key !== 'Tab') {
				return;
			}
			var nodes = focusable(dialog.querySelector('.docs-search-dialog'));
			if (!nodes.length) {
				return;
			}
			var first = nodes[0];
			var last = nodes[nodes.length - 1];
			if (event.shiftKey && document.activeElement === first) {
				event.preventDefault();
				last.focus();
			} else if (!event.shiftKey && document.activeElement === last) {
				event.preventDefault();
				first.focus();
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
