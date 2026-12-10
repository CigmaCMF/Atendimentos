import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';
import {webcrypto} from 'node:crypto';

const runtime = readFileSync(new URL('../../public/js/standalone-client.js', import.meta.url), 'utf8');
const api = readFileSync(new URL('../../public/js/application-api.js', import.meta.url), 'utf8');
const origin = 'https://api.example';
const profile = {user: {utilizador: 'operator', isAdministrator: false}, entities: {url: 'https://entities.example', configured: true}};
const memory = entries => {
  const values = new Map(entries);
  return {values, getItem: key => values.get(key) ?? null, setItem: (key, value) => values.set(key, value), removeItem: key => values.delete(key)};
};
function standalone({session, fetcher = async () => ({ok: true, json: async () => profile}), href = 'file:///tmp/index.html?view=agenda&data=2026-11-03'} = {}) {
  const url = new URL(href), localStorage = memory(), sessionStorage = memory(session ? [['cigma.session:' + origin, JSON.stringify(session)]] : []);
  const controls = {elements: {api: {}, username: {value: 'operator'}, password: {value: 'password'}}, querySelector: selector => selector === 'button' ? {disabled: false} : {textContent: ''}};
  let shown = 0, reloads = 0;
  const dialog = {style: {}, querySelector: () => controls, addEventListener() {}, close() {}, remove() {}, showModal() { shown++; }};
  const window = {CIGMA_STATIC: true, CIGMA_STATIC_DEFAULTS: {apiUrl: origin}, localStorage, sessionStorage};
  const location = {href, origin: url.origin, pathname: url.pathname, reload() { reloads++; }};
  const ctx = {window, location, URL, URLSearchParams, FormData, crypto: webcrypto, fetch: fetcher, document: {body: {append() {}}, createElement: () => dialog}};
  runInNewContext(runtime, ctx);
  return {ctx, controls, localStorage, sessionStorage, client: window.CigmaStandalone, shown: () => shown, reloads: () => reloads};
}

test('restoring a valid session loads live permissions using the token without cookies', async () => {
  const calls = [];
  const state = standalone({session: {token: 'secret', expires_at: '2099-01-01T00:00:00Z'}, fetcher: async (url, options) => { calls.push({url, options}); return {ok: true, json: async () => profile}; }});
  await state.client.ready();
  assert.equal(calls[0].url, origin + '/api/auth/session');
  assert.equal(calls[0].options.headers.Authorization, 'Bearer secret');
  assert.equal(calls[0].options.credentials, 'omit');
  assert.equal(state.ctx.window.CIGMA_USER.isAdministrator, false);
  assert.equal(state.shown(), 0);
});

test('login persists only the API address in localStorage and clears the password', async () => {
  const state = standalone({fetcher: async () => ({ok: true, json: async () => ({...profile, token: 'new-secret', expires_at: '2099-01-01T00:00:00Z'})})});
  const ready = state.client.ready();
  assert.equal(state.shown(), 1);
  await state.controls.onsubmit({preventDefault() {}});
  await ready;
  assert.equal(state.localStorage.values.get('cigma.apiUrl'), origin);
  assert.equal(JSON.stringify([...state.localStorage.values]).includes('new-secret'), false);
  assert.equal(state.sessionStorage.values.get('cigma.session:' + origin).includes('new-secret'), true);
  assert.equal(state.controls.elements.password.value, '');
});

test('local HTML navigation retains the file and selected menu with a safe return URL', () => {
  const state = standalone();
  const record = new URL(state.client.pageUrl('reg', {id: '123', view: 'dados'}));
  assert.equal(record.protocol, 'file:');
  assert.equal(record.pathname, '/tmp/index.html');
  assert.equal(record.searchParams.get('view'), 'reg');
  assert.equal(record.searchParams.get('id'), '123');
  assert.equal(record.searchParams.get('voltar'), 'file:///tmp/index.html?view=agenda&data=2026-11-03');
  const malicious = standalone({href: 'file:///tmp/index.html?view=reg&id=1&voltar=https://untrusted.example'});
  assert.equal(new URL(malicious.ctx.window.CIGMA_PAGE.returnUrl).pathname, '/tmp/index.html');
});

test('the shared transport attaches the token to JSON, multipart and document requests', async () => {
  const calls = [];
  const state = standalone({session: {token: 'secret', expires_at: '2099-01-01T00:00:00Z'}});
  Object.assign(state.ctx, {structuredClone, DEFAULT_CONFIG: {}, setTimeout, clearTimeout, renderSyncChip() {}, toast() {}, esc: x => x});
  state.ctx.fetch = async (url, options) => { calls.push({url, options}); return {ok: true, status: 200, json: async () => ({}), blob: async () => new Blob(['document'])}; };
  runInNewContext(api + '\nglobalThis.ApiClient = Api; globalThis.FilesClient = Files;', state.ctx);
  await state.ctx.ApiClient.post('/agenda/transactions', {operations: []});
  const form = new FormData(); form.append('owner', 'folha:2026-11-03');
  await state.ctx.ApiClient.post('/documents', form);
  await state.ctx.FilesClient.get('document-id');
  assert.equal(calls[0].url, origin + '/api/agenda/transactions');
  assert.equal(calls[0].options.headers.Authorization, 'Bearer secret');
  assert.equal(calls[0].options.headers['X-CSRF-TOKEN'], undefined);
  assert.equal(calls[0].options.credentials, 'omit');
  assert.equal(calls[1].options.body, form);
  assert.equal(calls[1].options.headers['Content-Type'], undefined);
  assert.equal(calls[2].url, origin + '/api/documents/document-id');
  assert.equal(calls[2].options.headers.Authorization, 'Bearer secret');
});

test('logout revokes the server token and removes the local session', async () => {
  const calls = [];
  const state = standalone({session: {token: 'secret', expires_at: '2099-01-01T00:00:00Z'}, fetcher: async (url, options) => { calls.push({url, options}); return {ok: true, json: async () => ({})}; }});
  await state.client.logout();
  assert.equal(calls[0].options.method, 'DELETE');
  assert.equal(state.client.token, '');
  assert.equal(state.sessionStorage.values.size, 0);
  assert.equal(state.reloads(), 1);
});
