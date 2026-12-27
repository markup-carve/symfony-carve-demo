import assert from 'node:assert/strict';
import { test } from 'node:test';
import { applyCodeLines, codeText, writeClipboard } from '../../templates/demo/carve-code-blocks.js';

function clipboardFallback(execCommand) {
    const area = { style: {}, attached: false, setAttribute() {}, select() {}, remove() { this.attached = false; } };
    Object.defineProperty(globalThis, 'navigator', { value: {}, configurable: true });
    globalThis.window = { isSecureContext: false };
    globalThis.document = {
        createElement: () => area,
        body: { append(element) { element.attached = true; } },
        execCommand,
    };
    return area;
}

test('the clipboard fallback copies and cleans up', async () => {
    const area = clipboardFallback(() => true);
    await writeClipboard('text');
    assert.equal(area.value, 'text');
    assert.equal(area.attached, false);
});

test('a refused copy is a failure', async () => {
    const area = clipboardFallback(() => false);
    await assert.rejects(writeClipboard('text'));
    assert.equal(area.attached, false);
});

test('a throwing copy still removes the textarea', async () => {
    const area = clipboardFallback(() => { throw new Error('denied'); });
    await assert.rejects(writeClipboard('text'), /denied/);
    assert.equal(area.attached, false);
});

function numbered(html, lineStart) {
    const code = {
        dataset: {},
        innerHTML: html,
        querySelector: () => null,
        get textContent() { return this.innerHTML.replace(/<[^>]*>/g, ''); },
        cloneNode() { return { textContent: this.textContent, querySelectorAll: () => [] }; },
    };
    const pre = { dataset: { lineStart }, style: { setProperty() {} }, querySelector: () => code };
    applyCodeLines({ querySelectorAll: () => [pre] });
    return code;
}

test('copying numbered code keeps an authored blank last line', () => {
    assert.equal(codeText(numbered('A\n\n')), 'A\n');
    assert.equal(codeText(numbered('A\n')), 'A');
    assert.equal(codeText(numbered('<span class="s">A\nB\n</span>')), 'A\nB');
    assert.equal(codeText(numbered('<span class="s">A\n\n</span>')), 'A\n');
});

test('callout markers are not copied', () => {
    const removed = [];
    const code = {
        dataset: {},
        cloneNode: () => ({ textContent: 'a\n', querySelectorAll: (selector) => { removed.push(selector); return []; } }),
    };
    assert.equal(codeText(code), 'a');
    assert.match(removed[0], /b\.callout/);
});

test('large line starts keep counting', () => {
    const { innerHTML } = numbered('a\nb\n', '9007199254740992');
    const lines = [...innerHTML.matchAll(/data-line="(\d+)"/g)].map((match) => match[1]);
    assert.deepEqual(lines, ['9007199254740992', '9007199254740993']);
});
