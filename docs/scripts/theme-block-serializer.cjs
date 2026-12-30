#!/usr/bin/env node
/**
 * Serialize theme templates, parts, and patterns with the block editor.
 *
 * The Site Editor writes wp.blocks.serialize(wp.blocks.parse(markup)).
 * This script loads that serializer from a running Playground and either
 * rewrites the files or checks that they already match.
 */
const fs = require('node:fs');
const path = require('node:path');
const puppeteer = require('puppeteer-core');

function usage() {
	console.error('Usage: theme-block-serializer.cjs --url URL --chrome PATH [--check] file...');
	process.exit(2);
}

function splitPattern(source) {
	const marker = source.indexOf('?>');
	if (marker === -1) {
		return { header: '', body: source };
	}
	const header = source.slice(0, marker + 2);
	let body = source.slice(marker + 2);
	if (body.startsWith('\r\n')) body = body.slice(2);
	else if (body.startsWith('\n')) body = body.slice(1);
	return { header, body };
}

function withRepoNewline(serialized, original) {
	if (original.endsWith('\n') && !serialized.endsWith('\n')) {
		return serialized + '\n';
	}
	return serialized;
}

async function main() {
	const args = process.argv.slice(2);
	const check = args.includes('--check');
	const urlIndex = args.indexOf('--url');
	const chromeIndex = args.indexOf('--chrome');
	if (urlIndex === -1 || chromeIndex === -1) usage();
	const url = args[urlIndex + 1];
	const chrome = args[chromeIndex + 1];
	const files = args.filter((arg, index) => {
		if (arg === '--check') return false;
		if (arg === '--url' || arg === '--chrome') return false;
		if (index === urlIndex + 1 || index === chromeIndex + 1) return false;
		return !arg.startsWith('--');
	});
	if (!url || !chrome || files.length === 0) usage();

	const browser = await puppeteer.launch({
		executablePath: chrome,
		headless: 'new',
		args: ['--no-sandbox', '--disable-gpu'],
	});
	const page = await browser.newPage();
	page.setDefaultTimeout(60000);
	await page.goto(url.replace(/\/$/, '') + '/wp-admin/site-editor.php', { waitUntil: 'domcontentloaded' });
	await page.waitForFunction(() => window.wp && wp.blocks && typeof wp.blocks.parse === 'function' && typeof wp.blocks.serialize === 'function');

	let failed = false;
	for (const file of files) {
		const original = fs.readFileSync(file, 'utf8');
		const pattern = file.endsWith('.php');
		const parts = pattern ? splitPattern(original) : { header: '', body: original };
		const serializedBody = await page.evaluate((markup) => {
			if (wp.blockLibrary && typeof wp.blockLibrary.registerCoreBlocks === 'function') {
				try { wp.blockLibrary.registerCoreBlocks(); } catch (error) { /* already registered */ }
			}
			return wp.blocks.serialize(wp.blocks.parse(markup));
		}, parts.body);
		const next = pattern
			? parts.header + '\n' + serializedBody.replace(/^\n/, '')
			: serializedBody;
		const canonical = withRepoNewline(next, original);
		if (canonical === original) {
			continue;
		}
		if (check) {
			failed = true;
			console.error('NOT CANONICAL ' + file);
			continue;
		}
		fs.writeFileSync(file, canonical);
		console.log('normalized ' + file);
	}

	await browser.close();
	if (failed) process.exit(1);
	console.log(check ? 'Theme block files are canonical.' : 'Theme block files normalized.');
}

main().catch((error) => {
	console.error(error);
	process.exit(1);
});
