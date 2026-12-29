(function () {
	var config = window.docsMdEditorGuide || {};
	var path = config.path || '';
	var siteEditor = !!config.siteEditor;
	var isLanding = !!config.isLanding;
	var siteEditorUrl = config.siteEditorUrl || '';
	var themeDir = (config.themeDir || 'theme').replace(/\/$/, '') + '/';
	var contentDir = (config.contentDir || 'docs').replace(/\/$/, '') + '/';
	var themeSavedAt = 0;
	var collapsed = window.sessionStorage.getItem('docsPrGuideCollapsed') === '1';
	var savedThisSession = false;
	var wasSaving = false;
	var guide = null;
	var lastSignature = '';

	function fileLabel() {
		if (path) {
			return contentDir + path;
		}
		return '';
	}

	function siteEditorSnapshot() {
		if (!window.wp || !wp.data || !wp.data.select('core')) {
			return null;
		}
		var dirtyRecords = [];
		if (wp.data.select('core').__experimentalGetDirtyEntityRecords) {
			dirtyRecords = wp.data.select('core').__experimentalGetDirtyEntityRecords() || [];
		}
		var saving = false;
		if (wp.data.select('core').isSavingEntityRecord) {
			saving = dirtyRecords.some(function (record) {
				return wp.data.select('core').isSavingEntityRecord(record.kind, record.name, record.key);
			});
		}
		return {
			dirty: dirtyRecords.length > 0,
			saving: saving,
			published: true,
			id: 0,
		};
	}

	function editorSnapshot() {
		if (siteEditor) {
			return siteEditorSnapshot();
		}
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
				text: 'Click Publish. Publishing creates a new Markdown file under ' + contentDir + '.',
			};
		}
		if (state.saving) {
			return {
				done: false,
				current: true,
				text: siteEditor ? 'Saving writes Site Editor changes into ' + themeDir + '.' : 'Saving writes this page to ' + (fileLabel() || 'its Markdown file') + '.',
			};
		}
		if (state.dirty) {
			return {
				done: false,
				current: true,
				text: siteEditor ? 'You have unsaved edits. Click Save so ' + themeDir + ' updates.' : 'You have unsaved edits. Click Save so ' + (fileLabel() || 'the Markdown file') + ' updates.',
			};
		}
		if (siteEditor) {
			if (savedThisSession || themeSavedAt) {
				return {
					done: true,
					current: false,
					text: 'Saved. Theme files under ' + themeDir + ' are updated and ready for a pull request.',
				};
			}
			return {
				done: true,
				current: false,
				text: 'Change styles, templates, or patterns, then click Save. Saving writes those changes into ' + themeDir + '.',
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
		guide = document.createElement('section');
		guide.className = 'docs-pr-guide';
		guide.setAttribute('aria-label', 'Propose a pull request');
		if (header && header.parentNode) {
			header.parentNode.insertBefore(guide, header.nextSibling);
			return guide;
		}
		var site = document.querySelector('.edit-site, #site-editor');
		if (!site) {
			guide = null;
			return null;
		}
		document.body.appendChild(guide);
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
		var signature = [path, collapsed, isLanding, first.text, second.text, first.current, first.done, second.current].join('|');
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
		if (siteEditor) {
			file.append('Theme files: ');
			var themeCode = document.createElement('code');
			themeCode.textContent = themeDir;
			file.append(themeCode);
		} else if (fileLabel()) {
			file.append('Markdown file: ');
			var code = document.createElement('code');
			code.textContent = fileLabel();
			file.append(code);
		} else {
			file.textContent = 'Publishing a new page creates a new .md file under ' + contentDir + '.';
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
		steps.append(stepItem(1, siteEditor ? 'Save theme files' : 'Save to Markdown', first.text, first.done && !first.current ? 'done' : 'next'));
		steps.append(stepItem(2, 'Open the GitHub pull request', second.text, second.current ? 'next' : 'waiting'));
		root.append(bar, steps);
		if (isLanding && !siteEditor) {
			root.append(landingDesignNote());
		}
	}

	function landingDesignNote() {
		var note = document.createElement('p');
		note.className = 'docs-pr-guide__note';
		note.append('The hero, diagram, feature strip, header, and footer are template design. They stay locked here. Edit those parts in the Site Editor');
		if (siteEditorUrl) {
			note.append(' with ');
			var link = document.createElement('a');
			link.href = siteEditorUrl;
			link.textContent = 'Edit template';
			note.append(link);
		}
		note.append('. Saving there writes the theme files through Create Block Theme. Then use Export to GitHub to open the pull request.');
		return note;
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

	function refreshThemeSave() {
		if (!siteEditor || !config.restRoot || !config.nonce) {
			return;
		}
		window.fetch(config.restRoot + 'docs-markdown/v1/theme-save', {
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': config.nonce },
		}).then(function (response) {
			return response.ok ? response.json() : null;
		}).then(function (status) {
			if (status && status.savedAt) {
				themeSavedAt = status.savedAt;
				render();
			}
		}).catch(function () {});
	}

	function markSidebar() {
		if (siteEditor || !window.wp || !wp.data || !wp.data.select('core/editor')) {
			return;
		}
		var iframe = document.querySelector('iframe[name="editor-canvas"]');
		var doc = iframe && iframe.contentDocument;
		if (!doc) {
			return;
		}
		var title = wp.data.select('core/editor').getEditedPostAttribute('title') || '';
		var links = doc.querySelectorAll('.docs-sidebar .wp-block-page-list a');
		if (!links.length) {
			return;
		}
		links.forEach(function (link) {
			var item = link.parentElement;
			if (!item) {
				return;
			}
			item.classList.remove('current-menu-item', 'current-menu-ancestor');
		});
		links.forEach(function (link) {
			if ((link.textContent || '').trim() !== title.trim()) {
				return;
			}
			var item = link.parentElement;
			if (!item) {
				return;
			}
			item.classList.add('current-menu-item');
			var parent = item.parentElement ? item.parentElement.closest('li') : null;
			while (parent) {
				parent.classList.add('current-menu-ancestor');
				parent = parent.parentElement ? parent.parentElement.closest('li') : null;
			}
		});
	}

	function start() {
		if (!window.wp || !wp.data) {
			return;
		}
		wp.data.subscribe(render);
		render();
		refreshThemeSave();
		markSidebar();
		window.setInterval(function () {
			render();
			refreshThemeSave();
			markSidebar();
		}, 1000);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', start);
	} else {
		start();
	}
})();
