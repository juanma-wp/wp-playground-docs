(function () {
	var config = window.docsMdEditorGuide || {};
	var path = config.path || '';
	var collapsed = window.sessionStorage.getItem('docsPrGuideCollapsed') === '1';
	var savedThisSession = false;
	var wasSaving = false;
	var guide = null;
	var lastSignature = '';

	function fileLabel() {
		if (path) {
			return 'docs/' + path;
		}
		return '';
	}

	function editorSnapshot() {
		if (!window.wp || !wp.data || !wp.data.select('core/editor')) {
			return null;
		}
		var editor = wp.data.select('core/editor');
		return {
			dirty: !!editor.isEditedPostDirty(),
			saving: !!editor.isSavingPost(),
			published: !!editor.isCurrentPostPublished(),
			id: editor.getCurrentPostId(),
		};
	}

	function refreshPath(postId) {
		if (path || !postId || !config.restRoot || !config.nonce) {
			return;
		}
		window.fetch(config.restRoot + 'wp/v2/pages/' + postId + '?context=edit', {
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': config.nonce },
		}).then(function (response) {
			return response.ok ? response.json() : null;
		}).then(function (page) {
			var metaPath = page && page.meta && page.meta._docs_md_path;
			if (metaPath) {
				path = metaPath;
				render();
			}
		}).catch(function () {});
	}

	function stepOne(state) {
		if (!state.published) {
			return {
				done: false,
				current: true,
				text: 'Click Publish. Publishing creates a new Markdown file under docs/.',
			};
		}
		if (state.saving) {
			return {
				done: false,
				current: true,
				text: 'Saving writes this page to ' + (fileLabel() || 'its Markdown file') + '.',
			};
		}
		if (state.dirty) {
			return {
				done: false,
				current: true,
				text: 'You have unsaved edits. Click Save so ' + (fileLabel() || 'the Markdown file') + ' updates.',
			};
		}
		if (savedThisSession) {
			return {
				done: true,
				current: false,
				text: 'Saved. ' + (fileLabel() || 'The Markdown file') + ' is updated and ready for a pull request.',
			};
		}
		return {
			done: true,
			current: false,
			text: (fileLabel() || 'This Markdown file') + ' matches the editor. Save again after you make a change.',
		};
	}

	function stepTwo(state, first) {
		if (!first.done || state.dirty || state.saving || !state.published) {
			return {
				current: false,
				text: 'Save first. Then click Export, then Export to GitHub. The form is already filled in.',
			};
		}
		return {
			current: true,
			text: 'Click Export, then Export to GitHub. All fields are already filled in. Leave them as they are, edit the commit message if you want, then click Create pull request.',
		};
	}

	function ensureGuide() {
		if (guide && document.body.contains(guide)) {
			return guide;
		}
		var header = document.querySelector('.interface-interface-skeleton__header');
		if (!header || !header.parentNode) {
			return null;
		}
		guide = document.createElement('section');
		guide.className = 'docs-pr-guide';
		guide.setAttribute('aria-label', 'Propose a pull request');
		header.parentNode.insertBefore(guide, header.nextSibling);
		return guide;
	}

	function ensureHeaderButton() {
		if (document.querySelector('.docs-pr-guide__header-button')) {
			return;
		}
		var settings = document.querySelector('.editor-header__settings');
		if (!settings) {
			return;
		}
		var button = document.createElement('button');
		button.type = 'button';
		button.className = 'docs-pr-guide__header-button';
		button.textContent = 'Pull request';
		button.addEventListener('click', function () {
			collapsed = false;
			window.sessionStorage.setItem('docsPrGuideCollapsed', '0');
			render();
			if (guide) {
				guide.scrollIntoView({ block: 'nearest' });
			}
		});
		settings.insertBefore(button, settings.firstChild);
	}

	function render() {
		var state = editorSnapshot();
		var root = ensureGuide();
		if (!state || !root) {
			return;
		}
		ensureHeaderButton();

		if (state.saving) {
			wasSaving = true;
		} else if (wasSaving && !state.dirty) {
			savedThisSession = true;
			wasSaving = false;
			refreshPath(state.id);
		}

		var first = stepOne(state);
		var second = stepTwo(state, first);
		var signature = [path, collapsed, first.text, second.text, first.current, first.done, second.current].join('|');
		if (signature === lastSignature && root.childNodes.length) {
			return;
		}
		lastSignature = signature;
		root.classList.toggle('is-collapsed', collapsed);
		root.replaceChildren();

		var bar = document.createElement('div');
		bar.className = 'docs-pr-guide__bar';
		var heading = document.createElement('div');
		var title = document.createElement('p');
		title.className = 'docs-pr-guide__title';
		title.textContent = 'Propose a pull request';
		var file = document.createElement('p');
		file.className = 'docs-pr-guide__file';
		if (fileLabel()) {
			file.append('Markdown file: ');
			var code = document.createElement('code');
			code.textContent = fileLabel();
			file.append(code);
		} else {
			file.textContent = 'Publishing a new page creates a new .md file under docs/.';
		}
		heading.append(title, file);

		var toggle = document.createElement('button');
		toggle.type = 'button';
		toggle.className = 'docs-pr-guide__toggle';
		toggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
		toggle.textContent = collapsed ? 'Show steps' : 'Hide steps';
		toggle.addEventListener('click', function () {
			collapsed = !collapsed;
			window.sessionStorage.setItem('docsPrGuideCollapsed', collapsed ? '1' : '0');
			render();
		});
		bar.append(heading, toggle);

		var steps = document.createElement('ol');
		steps.className = 'docs-pr-guide__steps';
		steps.append(stepItem(1, 'Save to Markdown', first.text, first.done ? 'done' : 'next'));
		steps.append(stepItem(2, 'Open the GitHub pull request', second.text, second.current ? 'next' : 'waiting'));
		root.append(bar, steps);
	}

	function stepItem(number, title, text, state) {
		var item = document.createElement('li');
		item.className = 'docs-pr-guide__step is-' + state;
		item.append(stepIcon(number, state));

		var body = document.createElement('div');
		body.className = 'docs-pr-guide__step-body';
		var heading = document.createElement('div');
		heading.className = 'docs-pr-guide__step-heading';
		var strong = document.createElement('strong');
		strong.textContent = title;
		var pill = document.createElement('span');
		pill.className = 'docs-pr-guide__pill';
		pill.textContent = state === 'done' ? 'Done' : state === 'next' ? 'Next step' : 'Waiting';
		heading.append(strong, pill);
		var paragraph = document.createElement('p');
		paragraph.textContent = text;
		body.append(heading, paragraph);
		item.append(body);
		return item;
	}

	function stepIcon(number, state) {
		var icon = document.createElement('span');
		icon.className = 'docs-pr-guide__icon';
		icon.setAttribute('aria-hidden', 'true');
		if (state === 'done') {
			icon.innerHTML = '<svg viewBox="0 0 20 20" width="20" height="20"><circle cx="10" cy="10" r="9" fill="#00a32a"/><path d="M6 10.2l2.4 2.4 5.2-5.4" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		} else if (state === 'next') {
			icon.innerHTML = '<svg viewBox="0 0 20 20" width="20" height="20"><circle cx="10" cy="10" r="9" fill="#2271b1"/><path d="M8 6.5L12.5 10 8 13.5" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		} else {
			icon.textContent = String(number);
		}
		return icon;
	}

	function start() {
		if (!window.wp || !wp.data) {
			return;
		}
		wp.data.subscribe(render);
		render();
		window.setInterval(render, 1000);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
