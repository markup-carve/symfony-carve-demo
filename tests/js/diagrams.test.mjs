// The page promises that a diagram's source stays visible when its renderer fails.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';

const template = readFileSync(new URL('../../templates/demo/diagrams.html.twig', import.meta.url), 'utf8');
const script = template.match(/<script>([\s\S]*)<\/script>/)[1];

class Element {
    constructor(tag, text = '') {
        this.tag = tag;
        this.textContent = text;
        this.children = [];
        this.parentNode = null;
        this.style = {};
    }

    appendChild(child) {
        child.remove();
        child.parentNode = this;
        this.children.push(child);
    }

    insertBefore(child, before) {
        child.remove();
        child.parentNode = this;
        this.children.splice(this.children.indexOf(before), 0, child);
    }

    remove() {
        if (this.parentNode) {
            this.parentNode.children.splice(this.parentNode.children.indexOf(this), 1);
            this.parentNode = null;
        }
    }

    replaceWith(other) {
        this.parentNode.insertBefore(other, this);
        this.remove();
    }

    querySelector(tag) {
        return this.children.find((child) => child.tag === tag) ?? null;
    }

    getContext() {
        return Element.context;
    }
}

/** Runs the page script over one source block and returns the tags left in its container. */
function draw(preset, source, libraries, context = {}) {
    Element.context = context;
    const container = new Element('div');
    container.appendChild(new Element('pre', source));
    const document = {
        addEventListener: (event, run) => run(),
        createElement: (tag) => new Element(tag),
        querySelectorAll: (selector) => (selector === `.live-render .${preset}` ? [...container.children] : []),
    };
    const window = libraries(container);
    new Function('window', 'document', 'console', ...Object.keys(window), script)(
        window, document, { error() {} }, ...Object.values(window),
    );
    return container.children.map((child) => child.tag);
}

const fail = () => { throw new Error('failed'); };

test('Chart.js', () => {
    assert.deepEqual(draw('chart', '{}', () => ({ Chart: class {} })), ['canvas']);
    assert.deepEqual(draw('chart', '{}', () => ({ Chart: class {} }), null), ['pre']);
    assert.deepEqual(draw('chart', '{}', () => ({ Chart: class { constructor() { fail(); } } })), ['pre']);
});

test('WaveDrom', () => {
    const drawn = (container) => ({ WaveDrom: { ProcessAll() { container.children[0].appendChild(new Element('svg')); } } });
    assert.deepEqual(draw('wavedrom', '{}', drawn), ['div']);
    assert.deepEqual(draw('wavedrom', '{}', () => ({ WaveDrom: { ProcessAll: fail } })), ['pre']);
    assert.deepEqual(draw('wavedrom', '{}', () => ({ WaveDrom: { ProcessAll() {} } })), ['pre']);
    assert.deepEqual(draw('wavedrom', '{}', () => ({ WaveDrom: {} })), ['pre']);
});

test('ABC', () => {
    assert.deepEqual(draw('abc', 'X:1', () => ({ ABCJS: { renderAbc() {} } })), ['div']);
    assert.deepEqual(draw('abc', 'X:1', () => ({ ABCJS: { renderAbc: fail } })), ['pre']);
});
