import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';

const source = readFileSync(new URL('../resources/views/editor-bridge.blade.php', import.meta.url), 'utf8');
const start = source.indexOf('            // Page readiness is independent');
const code = source.slice(start, source.indexOf('            // Share scroll position', start));
const image = (options = {}) => ({
    complete: false, naturalWidth: 0, loading: 'eager', listeners: {},
    getAttribute: key => key === 'src' ? '/photo.jpg' : null,
    getBoundingClientRect: () => ({ top: 0, bottom: 100, width: 100, height: 100 }),
    addEventListener(type, handler) { this.listeners[type] = handler; },
    ...options,
});
const settle = () => new Promise(resolve => setImmediate(resolve));
function fixture(images = [], backgrounds = []) {
    const messages = [], created = [], timers = new Map();
    let timerId = 0;
    vm.runInNewContext(code, {
        window: { innerHeight: 800, parent: { postMessage: (data, origin) => messages.push({ data, origin }) } },
        document: { querySelectorAll: selector => selector === 'main img' ? images : backgrounds },
        Image: function () { const i = image(); created.push(i); return i; },
        parentOrigin: 'https://pilot.test',
        setTimeout: (fn, ms) => { const id = ++timerId; timers.set(id, { fn, ms }); return id; },
        clearTimeout: id => timers.delete(id),
    });
    return { messages, created, timers,
        ready: () => messages.filter(m => m.data.type === 'pilot-preview-ready'),
        expireMediaWait() { for (const [id, timer] of timers) { assert.equal(timer.ms, 1200); timers.delete(id); timer.fn(); } },
    };
}

test('announces the rendered document immediately and gives visible replacement media a head start', async () => {
    const visible = image();
    const offscreen = image({ getBoundingClientRect: () => ({ top: 2000, bottom: 2100, width: 100, height: 100 }) });
    const background = { ...image(), style: { backgroundImage: 'url("https://media.test/hero.jpg")' } };
    const f = fixture([visible, offscreen], [background]);
    assert.equal(f.messages[0].data.type, 'pilot-preview-document-ready');
    assert.equal(f.messages[0].origin, 'https://pilot.test');
    await settle(); assert.equal(f.ready().length, 0); assert.equal(f.created.length, 1);
    visible.listeners.load(); await settle(); assert.equal(f.ready().length, 0);
    f.created[0].listeners.load(); await settle();
    assert.equal(f.ready().length, 1);
    assert.equal(f.ready()[0].data.mediaIncomplete, false);
    assert.equal(f.timers.size, 0);
});

test('a broken visible image never turns a rendered page into a load failure', async () => {
    const broken = image(); const f = fixture([broken]);
    broken.listeners.error(); await settle();
    assert.equal(f.ready().length, 1);
    assert.equal(f.ready()[0].data.mediaIncomplete, true);
    assert.equal(f.messages.some(m => m.data.type === 'pilot-preview-assets-failed'), false);
});

test('cached media becomes ready without animation frames in a hidden iframe', async () => {
    const f = fixture([image({ complete: true, naturalWidth: 640 })]);
    await settle();
    assert.equal(f.ready().length, 1);
    assert.equal(f.ready()[0].data.mediaIncomplete, false);
});

test('stalled media has a bounded wait, and late completion clears its warning without reopening the page', async () => {
    const stalled = image(); const f = fixture([stalled]);
    await settle(); assert.equal(f.ready().length, 0);
    f.expireMediaWait();
    assert.equal(f.ready().length, 1);
    assert.equal(f.ready()[0].data.mediaIncomplete, true);
    stalled.listeners.load(); await settle();
    assert.equal(f.ready().length, 1);
    assert.equal(f.messages.at(-1).data.type, 'pilot-preview-media-status');
    assert.equal(f.messages.at(-1).data.mediaIncomplete, false);
});

test('lazy, empty-source and hidden images cannot gate document readiness', async () => {
    const lazy = image({ loading: 'lazy' });
    const empty = image({ getAttribute: () => '' });
    // Matches the broken signature on Governor's Welcome: loaded unsuccessfully with zero height.
    const hidden = image({ complete: true, getBoundingClientRect: () => ({ top: 610, bottom: 610, width: 0, height: 0 }) });
    const f = fixture([lazy, empty, hidden]);
    await settle();
    assert.equal(f.ready().length, 1);
    assert.equal(f.ready()[0].data.mediaIncomplete, false);
    assert.equal(Object.keys(lazy.listeners).length, 0);
    assert.equal(f.timers.size, 0);
});

test('a background image failing after the deadline stays a non-blocking warning', async () => {
    const background = { ...image(), style: { backgroundImage: 'url("/missing.jpg")' } };
    const f = fixture([], [background]);
    f.expireMediaWait();
    f.created[0].listeners.error(); await settle();
    assert.equal(f.ready().length, 1);
    assert.equal(f.messages.at(-1).data.type, 'pilot-preview-media-status');
    assert.equal(f.messages.at(-1).data.mediaIncomplete, true);
});
