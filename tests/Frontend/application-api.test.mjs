import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {webcrypto} from 'node:crypto';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';

const source = readFileSync(new URL('../../public/js/application-api.js', import.meta.url), 'utf8');
const row = (id, extra = {}) => ({id, data: '2026-10-26', horario: '08:00 - 09:00', codigo: 'FNC-1-26', nome: 'Applicant', _version: 1, _request_version: 1, ...extra});
const bootstrap = () => ({config: {}, versions: {}, feriados: [], impressoes: [], utilizadores: [], alertas: [], reservations: [], revision: 1});
const plain = value => JSON.parse(JSON.stringify(value));
function client(handler) {
  const context = {
    crypto: webcrypto, structuredClone, URLSearchParams, FormData,
    DEFAULT_CONFIG: {}, window: {CIGMA_CSRF: 'test', CIGMA_USER: {utilizador: 'tester'}},
    setTimeout: () => 1, clearTimeout() {}, renderSyncChip() {}, toast() {}, esc: value => value,
    fetch: async (url, options) => {
      const result = await handler(url, options);
      return {ok: result.status < 400, status: result.status, json: async () => result.body};
    }
  };
  runInNewContext(source + '\nglobalThis.client = {DB, Api};', context);
  const {DB} = context.client;
  DB.d = DB.empty();
  return context.client;
}

test('calendar pages resolve sequentially and untouched months remain cached', async () => {
  let active = 0, peak = 0;
  const calls = [];
  const {DB} = client(async url => {
    calls.push(url); active++; peak = Math.max(peak, active);
    await Promise.resolve(); active--;
    const page = Number(new URL(url, 'http://localhost').searchParams.get('page'));
    return {status: 200, body: {data: [row('page-' + page)], meta: {last_page: 2}}};
  });
  DB.merge([row('other-month', {data: '2026-11-02'})]);
  await DB.monthRange('2026-10');
  await DB.monthRange('2026-10');
  assert.equal(calls.length, 2);
  assert.equal(peak, 1);
  assert.equal(DB.d.agend.length, 3);
});

test('saving one edit sends a partial patch and keeps unloaded records untouched', async () => {
  const writes = [];
  const {DB} = client(async (url, options) => {
    if (url.startsWith('/api/app/bootstrap')) return {status: 200, body: bootstrap()};
    const body = JSON.parse(options.body); writes.push(body);
    return {status: 200, body: {data: [row('edited', {nome: 'Changed', _version: 2})], revision: 2}};
  });
  DB.merge([row('edited'), row('untouched')]);
  DB.get('agend', 'edited').nome = 'Changed';
  assert.equal(await DB.persist(), true);
  assert.deepEqual(writes[0].operations[0].data, {nome: 'Changed'});
  assert.equal(writes[0].operations.length, 1);
  assert.equal(DB.get('agend', 'untouched')._version, 1);
});

test('a lost response retries the exact same transaction ID and preserves pending edits', async () => {
  const writes = []; let fail = true;
  const {DB} = client(async (url, options) => {
    if (url.startsWith('/api/app/bootstrap')) return {status: 200, body: bootstrap()};
    writes.push(JSON.parse(options.body));
    if (fail) { fail = false; throw new Error('Connection lost'); }
    return {status: 200, body: {data: [row('edited', {nome: 'Changed', _version: 2})], revision: 2}};
  });
  DB.merge([row('edited')]); DB.get('agend', 'edited').nome = 'Changed';
  assert.equal(await DB.persist(), false);
  assert.equal(DB.get('agend', 'edited').nome, 'Changed');
  assert.equal(await DB.persist(), true);
  assert.deepEqual(writes[0], writes[1]);
  assert.equal(DB.saveDirty, false);
});

test('edits made during an in-flight save are committed in the next transaction', async () => {
  const writes = []; let db;
  const {DB} = client(async (url, options) => {
    if (url.startsWith('/api/app/bootstrap')) return {status: 200, body: bootstrap()};
    const body = JSON.parse(options.body); writes.push(body);
    if (writes.length === 1) db.get('agend', 'edited').nome = 'Second change';
    return {status: 200, body: {data: [row('edited', {nome: body.operations[0].data.nome, _version: writes.length + 1})], revision: writes.length + 1}};
  });
  db = DB; DB.merge([row('edited')]); DB.get('agend', 'edited').nome = 'First change';
  assert.equal(await DB.persist(), true);
  assert.deepEqual(plain(writes.map(write => write.operations[0].data)), [{nome: 'First change'}, {nome: 'Second change'}]);
  assert.equal(writes[1].operations[0].version, 2);
  assert.equal(DB.get('agend', 'edited').nome, 'Second change');
});

test('refreshes preserve dirty input while removing records deleted on another workstation', async () => {
  const {DB} = client(async () => ({status: 200, body: {data: [row('editing', {nome: 'Remote edit'})], meta: {last_page: 1}}}));
  DB.merge([row('editing'), row('deleted-elsewhere')]);
  DB.get('agend', 'editing').nome = 'Unsaved local input';
  await DB.monthRange('2026-10');
  assert.equal(DB.get('agend', 'editing').nome, 'Unsaved local input');
  assert.equal(DB.get('agend', 'deleted-elsewhere'), undefined);
});
