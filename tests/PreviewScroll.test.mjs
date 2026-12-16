import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';

const source = readFileSync(new URL('../resources/views/editor-bridge.blade.php', import.meta.url), 'utf8');
const start = source.indexOf('            // Share scroll position');
const code = source.slice(start, source.indexOf("            document.addEventListener('keydown'", start));

test('cross-origin previews report initial scroll and coalesce scrolling to one message per frame', () => {
    const messages = [], frames = [], listeners = {};
    const win = { scrollX: 12, scrollY: 400, parent: { postMessage: (data, origin) => messages.push({ data, origin }) },
        addEventListener: (type, handler, options) => { listeners[type] = { handler, options }; } };
    vm.runInNewContext(code, { window: win, parentOrigin: 'https://pilot.test', requestAnimationFrame: f => frames.push(f) });
    assert.equal(messages[0].data.position.y, 400);
    assert.equal(messages[0].origin, 'https://pilot.test');
    assert.equal(listeners.scroll.options.passive, true);
    listeners.scroll.handler(); listeners.scroll.handler(); listeners.scroll.handler();
    assert.equal(frames.length, 1);
    win.scrollY = 850; frames.shift()();
    assert.equal(messages.length, 2);
    assert.equal(messages[1].data.type, 'pilot-preview-scroll');
    assert.equal(messages[1].data.position.y, 850);
});

test('standalone pages do not send preview scroll messages', () => {
    let sent = 0;
    const win = { scrollX: 0, scrollY: 0, postMessage: () => sent++, addEventListener: () => {} };
    win.parent = win;
    vm.runInNewContext(code, { window: win, parentOrigin: 'https://pilot.test', requestAnimationFrame: () => {} });
    assert.equal(sent, 0);
});
