import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';

const source = readFileSync(new URL('../resources/views/editor-bridge.blade.php', import.meta.url), 'utf8');
const start = source.indexOf('            const SELECTION_MOTION');
const end = source.indexOf('            const patchPreviewField', start);
const code = source.slice(start, end);

function focus(bounds, reduced = false) {
    const calls = [];
    const scroll = vm.runInNewContext(`(() => { ${code}; return scrollBlockIntoView; })()`, {
        document: { querySelectorAll: () => [{ dataset: { pilotBlockId: '7' }, getBoundingClientRect: () => bounds }] },
        window: { innerHeight: 800, scrollY: 400, matchMedia: () => ({ matches: reduced }), scrollTo: value => calls.push(value) },
    });
    return { scroll, calls };
}

test('bridge leaves visible and oversized visible blocks in place', () => {
    for (const bounds of [{ top: 100, bottom: 300, height: 200 }, { top: -300, bottom: 900, height: 1200 }]) {
        const f = focus(bounds);
        assert.equal(f.scroll(7), true);
        assert.equal(f.calls.length, 0);
    }
});

test('bridge gently reveals offscreen content without centering it', () => {
    const f = focus({ top: 900, bottom: 1100, height: 200 });
    f.scroll(7);
    assert.equal(f.calls[0].top, 748);
    assert.equal(f.calls[0].behavior, 'smooth');
});

test('initial positioning and reduced-motion selection are immediate', () => {
    for (const reduced of [true, false]) {
        const f = focus({ top: -100, bottom: 100, height: 200 }, reduced);
        f.scroll(7, reduced ? 'smooth' : 'instant');
        assert.equal(f.calls[0].top, 252);
        assert.equal(f.calls[0].behavior, 'instant');
    }
});

test('unknown or empty selection does not move the preview', () => {
    const f = focus({ top: 900, bottom: 1100, height: 200 });
    assert.equal(f.scroll(null), false);
    assert.equal(f.scroll(99), false);
    assert.equal(f.calls.length, 0);
});
