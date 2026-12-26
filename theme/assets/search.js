(function () {
	function siteRootUrl() {
		var script = document.querySelector('script[src*="pagefind/pagefind-ui.js"]');
		if (!script) {
			return new URL('./', window.location.href).href;
		}
		return new URL(script.getAttribute('src'), window.location.href).href.replace(/pagefind\/pagefind-ui\.js.*$/, '');
	}

	function rewriteResultLinks() {
		var rootPath = new URL(siteRootUrl()).pathname;
		var links = document.querySelectorAll('#docs-search a[href]');
		for (var i = 0; i < links.length; i++) {
			var href = links[i].getAttribute('href');
			if (!href || href.charAt(0) !== '/') {
				continue;
			}
			if (href.indexOf(rootPath) === 0) {
				continue;
			}
			links[i].setAttribute('href', rootPath + href.replace(/^\//, ''));
		}
	}

	function boot() {
		var mount = document.getElementById('docs-search');
		if (!mount || typeof PagefindUI === 'undefined') {
			return;
		}
		new PagefindUI({
			element: '#docs-search',
			showSubResults: true,
			showImages: false
		});
		rewriteResultLinks();
		new MutationObserver(rewriteResultLinks).observe(mount, {
			childList: true,
			subtree: true
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
