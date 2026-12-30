#!/usr/bin/env node
/**
 * Drive the Playground block editor and Site Editor, then leave the saved
 * export files on disk for the shell wrapper to diff.
 */
const puppeteer = require('puppeteer-core');

function arg(name, fallback) {
	const index = process.argv.indexOf(name);
	return index === -1 ? fallback : process.argv[index + 1];
}

async function withPage(url, chrome, fn) {
	const browser = await puppeteer.launch({
		executablePath: chrome,
		headless: 'new',
		args: ['--no-sandbox', '--disable-gpu'],
	});
	const page = await browser.newPage();
	page.setDefaultTimeout(90000);
	try {
		await page.goto(url, { waitUntil: 'domcontentloaded' });
		return await fn(page);
	} finally {
		await browser.close();
	}
}

async function waitForEditor(page) {
	await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/block-editor'));
	await page.waitForFunction(() => {
		const blocks = wp.data.select('core/block-editor').getBlocks();
		const content = wp.data.select('core/editor').getEditedPostContent?.() || '';
		return Array.isArray(blocks) && blocks.length > 0 && content.length > 0;
	});
}

async function saveEditor(page) {
	await page.evaluate(async () => {
		await wp.data.dispatch('core/editor').savePost();
	});
	await page.waitForFunction(() => !wp.data.select('core/editor').isSavingPost());
	await new Promise((resolve) => setTimeout(resolve, 1500));
}

async function replaceInPostContent(page, from, to) {
	const changed = await page.evaluate((needle, replacement) => {
		const content = wp.data.select('core/editor').getEditedPostContent();
		if (!content.includes(needle)) return false;
		wp.data.dispatch('core/editor').editPost({ content: content.replace(needle, replacement) });
		return wp.data.select('core/editor').getEditedPostContent().includes(replacement);
	}, from, to);
	if (!changed) throw new Error('Could not replace ' + from);
}

async function boldParagraph(page, phrase) {
	const changed = await page.evaluate((needle) => {
		const walk = (blocks) => {
			for (const block of blocks) {
				const content = block.attributes && block.attributes.content;
				const text = typeof content === 'string' ? content : (content == null ? '' : String(content));
				if (text.includes(needle) && !text.includes('<strong>' + needle + '</strong>')) {
					wp.data.dispatch('core/block-editor').updateBlockAttributes(block.clientId, {
						content: text.replace(needle, '<strong>' + needle + '</strong>'),
					});
					return true;
				}
				if (block.innerBlocks && walk(block.innerBlocks)) return true;
			}
			return false;
		};
		return walk(wp.data.select('core/block-editor').getBlocks());
	}, phrase);
	if (!changed) {
		const snapshot = await page.evaluate(() => wp.data.select('core/editor').getEditedPostContent?.() || '');
		throw new Error('Could not bold ' + phrase + ' in ' + snapshot.slice(0, 300));
	}
}

async function main() {
	const base = arg('--url');
	const chrome = arg('--chrome');
	const action = arg('--action');
	if (!base || !chrome || !action) {
		throw new Error('Usage: editor-export-cases.cjs --url URL --chrome PATH --action NAME');
	}
	const root = base.replace(/\/$/, '');

	if (action === 'bold-landing-hero') {
		await withPage(root + '/wp-admin/site-editor.php?postType=wp_template&postId=' + encodeURIComponent('playground-docs//landing') + '&canvas=edit', chrome, async (page) => {
			await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor').getCurrentPostId?.() === 'playground-docs//landing');
			await page.waitForFunction(() => (wp.data.select('core/editor').getEditedPostContent() || '').includes('Markdown in your repo stays the source of truth'));
			await waitForEditor(page);
			await boldParagraph(page, 'Markdown in your repo stays the source of truth');
			await saveEditor(page);
		});
		return;
	}

	if (action === 'edit-header') {
		await withPage(root + '/wp-admin/site-editor.php?postType=wp_template_part&postId=' + encodeURIComponent('playground-docs//header') + '&canvas=edit', chrome, async (page) => {
			await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor').getCurrentPostId?.() === 'playground-docs//header');
			await page.waitForFunction(() => (wp.data.select('core/editor').getEditedPostContent() || '').includes('Templates'));
			await replaceInPostContent(page, '>Templates<', '>Templatez<');
			await saveEditor(page);
		});
		return;
	}

	if (action === 'edit-footer') {
		const from = arg('--from');
		const to = arg('--to');
		await withPage(root + '/wp-admin/site-editor.php?postType=wp_template_part&postId=' + encodeURIComponent('playground-docs//footer') + '&canvas=edit', chrome, async (page) => {
			await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core/editor').getCurrentPostId?.() === 'playground-docs//footer');
			await page.waitForFunction((needle) => (wp.data.select('core/editor').getEditedPostContent() || '').includes(needle), {}, from);
			await replaceInPostContent(page, from, to);
			await saveEditor(page);
		});
		return;
	}

	if (action === 'edit-template-text') {
		const slug = arg('--slug');
		const from = arg('--from');
		const to = arg('--to');
		await withPage(root + '/wp-admin/site-editor.php?postType=wp_template&postId=' + encodeURIComponent('playground-docs//' + slug) + '&canvas=edit', chrome, async (page) => {
			await page.waitForFunction((id) => window.wp && wp.data && wp.data.select('core/editor').getCurrentPostId?.() === id, {}, 'playground-docs//' + slug);
			await page.waitForFunction((needle) => (wp.data.select('core/editor').getEditedPostContent() || '').includes(needle), {}, from);
			await replaceInPostContent(page, from, to);
			await saveEditor(page);
		});
		return;
	}

	if (action === 'change-background') {
		await withPage(root + '/wp-admin/site-editor.php?path=%2Fwp_global_styles', chrome, async (page) => {
			await page.waitForFunction(() => window.wp && wp.data && wp.data.select('core').__experimentalGetCurrentGlobalStylesId);
			await page.waitForFunction(() => !!wp.data.select('core').__experimentalGetCurrentGlobalStylesId());
			await page.evaluate(async () => {
				const id = wp.data.select('core').__experimentalGetCurrentGlobalStylesId();
				wp.data.dispatch('core').editEntityRecord('root', 'globalStyles', id, {
					styles: { color: { background: '#ffffff', text: 'var:preset|color|contrast' } },
				});
				await wp.data.dispatch('core').saveEditedEntityRecord('root', 'globalStyles', id);
			});
			await new Promise((resolve) => setTimeout(resolve, 1500));
		});
		return;
	}

	if (action === 'bold-markdown') {
		const postPath = arg('--post');
		const phrase = arg('--phrase');
		await withPage(root + '/wp-admin/edit.php?post_type=page', chrome, async (page) => {
			const editorUrl = await page.evaluate(async (slug) => {
				const response = await fetch('/wp-json/wp/v2/pages?slug=' + encodeURIComponent(slug));
				const pages = await response.json();
				if (!pages[0]) throw new Error('missing page ' + slug);
				return '/wp-admin/post.php?post=' + pages[0].id + '&action=edit';
			}, arg('--slug', 'quickstart'));
			await page.goto(root + editorUrl, { waitUntil: 'domcontentloaded' });
			await waitForEditor(page);
			await page.waitForFunction((needle) => (wp.data.select('core/editor').getEditedPostContent() || '').includes(needle), {}, phrase);
			await replaceInPostContent(page, phrase, '<strong>' + phrase + '</strong>');
			await saveEditor(page);
		});
		return;
	}

	throw new Error('Unknown action ' + action);
}

main().catch((error) => {
	console.error(error);
	process.exit(1);
});
