#!/usr/bin/env node
/**
 * Pre-render Markdown fences with the same Shiki version Code Block Pro uses.
 * Writes /code-highlights.json for the Playground import.
 */
import { createHash } from 'node:crypto';
import { readdirSync, readFileSync, statSync, writeFileSync } from 'node:fs';
import { join } from 'node:path';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const shiki = require(process.env.SHIKI_MODULE || 'shiki');

const docsRoot = process.argv[2];
const outFile = process.argv[3];
if (!docsRoot || !outFile) {
	console.error('Usage: highlight-code-blocks.mjs <docs-dir> <output.json>');
	process.exit(1);
}

const aliases = {
	js: 'javascript',
	ts: 'typescript',
	yml: 'yaml',
	sh: 'shellscript',
	shell: 'shellscript',
	py: 'python',
	rb: 'ruby',
	md: 'markdown',
	text: 'plaintext',
	txt: 'plaintext',
};

function languageName(raw) {
	const language = String(raw || '').trim().toLowerCase();
	if (!language) return 'plaintext';
	return aliases[language] || language;
}

function listMarkdown(dir) {
	const files = [];
	for (const name of readdirSync(dir)) {
		const path = join(dir, name);
		const stat = statSync(path);
		if (stat.isDirectory()) {
			if (name === 'assets') continue;
			files.push(...listMarkdown(path));
		} else if (name.endsWith('.md')) {
			files.push(path);
		}
	}
	return files;
}

function fences(markdown) {
	const found = [];
	const pattern = /^(`{3,})([^`\n]*)\n([\s\S]*?)^\1[ \t]*$/gm;
	let match;
	while ((match = pattern.exec(markdown))) {
		const info = match[2].trim().split(/\s+/)[0] || '';
		if (info === 'block') continue;
		found.push({ language: languageName(info), code: match[3] });
	}
	return found;
}

const highlighter = await shiki.getHighlighter({ theme: 'github-light' });
const cache = {};

for (const file of listMarkdown(docsRoot)) {
	const markdown = readFileSync(file, 'utf8');
	for (const fence of fences(markdown)) {
		const key = createHash('sha256').update(`${fence.language}\0${fence.code}`).digest('hex');
		if (cache[key]) continue;
		let lang = fence.language;
		try {
			cache[key] = highlighter.codeToHtml(fence.code, { lang });
		} catch {
			cache[key] = highlighter.codeToHtml(fence.code, { lang: 'plaintext' });
		}
	}
}

writeFileSync(outFile, JSON.stringify(cache));
console.log(`Wrote ${Object.keys(cache).length} highlighted snippets to ${outFile}`);
