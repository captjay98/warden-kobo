// Runs resources/js/wk-codes.js against a fake Alpine and window; prints "ok" when the store behaves.
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import assert from 'node:assert/strict';

const here = dirname(fileURLToPath(import.meta.url));
const source = readFileSync(join(here, '../../resources/js/wk-codes.js'), 'utf8');

const listeners = { document: {}, window: {} };
const stores = {};
const document = { addEventListener: (n, f) => { listeners.document[n] = f; } };
const window = { addEventListener: (n, f) => { listeners.window[n] = f; } };
const Alpine = { store: (name, value) => (value === undefined ? stores[name] : (stores[name] = value)) };

new Function('document', 'window', 'Alpine', source)(document, window, Alpine);
listeners.document['alpine:init']();
const codes = Alpine.store('wkCodes');

listeners.window['codes-revealed']({ detail: { dealId: 7, release: '4813', reject: '0275' } });
assert.deepEqual(codes.get(7), { release: '4813', reject: '0275' });

listeners.window['codes-revealed']({ detail: { dealId: 7, release: '1111', reject: '2222' } });
assert.deepEqual(codes.get(7), { release: '1111', reject: '2222' }, 'a reissue replaces the old pair');

listeners.window['deal-state-changed']({ detail: { dealId: 7, state: 'arrived' } });
assert.notEqual(codes.get(7), null, 'arrived keeps the codes');

listeners.window['deal-state-changed']({ detail: { dealId: 7, state: 'completed_released' } });
assert.equal(codes.get(7), null, 'a state other than arrived clears them');

console.log('ok');
