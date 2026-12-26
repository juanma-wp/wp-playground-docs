(function () {
	function setup() {
		var sidebar = document.querySelector('.docs-sidebar');
		if (!sidebar || sidebar.querySelector('.docs-nav-toggle')) {
			return;
		}
		var list = sidebar.querySelector('.wp-block-page-list');
		if (!list) {
			return;
		}
		if (!list.id) {
			list.id = 'docs-sidebar-nav';
		}
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'docs-nav-toggle';
		button.setAttribute('aria-expanded', 'false');
		button.setAttribute('aria-controls', list.id);
		button.textContent = 'Contents';
		sidebar.insertBefore(button, sidebar.firstChild);
		button.addEventListener('click', function () {
			var open = sidebar.classList.toggle('is-open');
			button.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', setup);
	} else {
		setup();
	}
})();
