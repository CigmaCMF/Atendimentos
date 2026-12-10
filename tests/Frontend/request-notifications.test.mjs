import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {webcrypto} from 'node:crypto';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';

const source = readFileSync(new URL('../../public/js/request-notifications.js', import.meta.url), 'utf8');
function composer() {
  const writes = [], controls = {};
  let definition, closed = 0;
  const preview = {request_code: 'FNC-1-26', recipient: '+351910000001', body: 'CM Funchal - Recolha agendada.',
    appointment_version: 3, request_version: 2, types: [{code: 'telefone', name: 'Manual / telefone'}, {code: 'sms', name: 'SMS'}]};
  const context = {
    crypto: webcrypto, VIEWS: {}, esc: value => String(value ?? ''),
    Api: {get: async () => ({data: preview}), post: async (url, body) => { writes.push({url, body}); return {data: {status_label: 'Aguarda envio'}}; }},
    document: {getElementById: () => null}, toast() {},
    $: selector => controls[selector],
    modal: value => {
      definition = value;
      controls['#notifyEnabled'] = {checked: /id="notifyEnabled"[^>]*\bchecked\b/.test(value.body)};
      controls['#notifyType'] = {value: 'telefone'};
      controls['#notifyBody'] = {value: preview.body, parentElement: {hidden: false}};
      controls['#notifyRecipient'] = {value: preview.recipient, parentElement: {hidden: false}};
      controls['#notifyFields'] = {hidden: true};
      controls['#notifyTemplateField'] = {hidden: false};
      controls['#notifyTemplate'] = {value: ''};
      controls['#notifyExplanation'] = {};
      controls['#notifyLength'] = {};
      controls['.mf'] = {lastElementChild: {}};
      return {ov: {}};
    },
  };
  runInNewContext(source + '\nglobalThis.notifications = CigmaNotifications;', context);
  return {context, writes, controls, async open(smsOnly = false) { await context.notifications.offer('appointment-1', 'confirmed', smsOnly); }, definition: () => definition,
    submit: async () => definition.actions[1].onClick(() => closed++), closed: () => closed};
}

test('notification is off by default and closing does not create a manual record', async () => {
  const c = composer(); await c.open();
  assert.equal(c.controls['#notifyEnabled'].checked, false);
  assert.equal(c.controls['#notifyFields'].hidden, true);
  await c.submit();
  assert.equal(c.writes.length, 0);
  assert.equal(c.closed(), 1);
});

test('manual is preselected only within explicit opt-in and records the edited text', async () => {
  const c = composer(); await c.open();
  c.controls['#notifyEnabled'].checked = true; c.controls['#notifyEnabled'].onchange();
  c.controls['#notifyBody'].value = 'Contacto telefónico efetuado pelo operador.';
  assert.equal(c.controls['.mf'].lastElementChild.textContent, 'Registar notificação manual');
  await c.submit();
  assert.equal(c.writes[0].body.enabled, true);
  assert.equal(c.writes[0].body.type, 'telefone');
  assert.equal(c.writes[0].body.body, 'Contacto telefónico efetuado pelo operador.');
  assert.equal(c.writes[0].body.appointment_version, 3);
  assert.equal(c.writes[0].body.request_version, 2);
});

test('SMS explicitly identifies sending and retains one idempotency key across retries', async () => {
  const c = composer(); await c.open();
  c.controls['#notifyEnabled'].checked = true;
  c.controls['#notifyType'].value = 'sms'; c.controls['#notifyType'].onchange();
  assert.equal(c.controls['.mf'].lastElementChild.textContent, 'Enviar SMS');
  await c.submit(); await c.submit();
  assert.equal(c.writes[0].body.type, 'sms');
  assert.equal(c.writes[0].body.idempotency_key, c.writes[1].body.idempotency_key);
  assert.equal(c.writes[0].body.recipient, '+351910000001');
});

test('oversized Unicode SMS is stopped before submitting', async () => {
  const c = composer(); await c.open();
  c.controls['#notifyEnabled'].checked = true; c.controls['#notifyType'].value = 'sms';
  c.controls['#notifyBody'].value = '😀'.repeat(168);
  await c.submit();
  assert.equal(c.writes.length, 0);
});

function requestsList(params = {}) {
  const controls = Object.fromEntries(['#view', '#requestsFilters', '#requestsClear', '#requestsPrevious', '#requestsNext'].map(key => [key, {}]));
  controls['#requestsResults'] = {isConnected: true};
  const calls = [], routes = [];
  const context = {
    VIEWS: {}, UI: {params}, esc: value => String(value ?? ''), ic: () => '<svg></svg>',
    fmtY: value => value, fmtDTs: value => value, pageUrl: (view, p) => '/registos/' + p.id,
    $: selector => controls[selector], go: (...args) => routes.push(args),
    FormData: class { constructor(form) { return Object.entries(form.values); } },
    Api: {post: async (url, body) => { calls.push({url, body}); return {
      meta: {total: 31, from: 16, to: 30, last_page: 3},
      data: [{request_code: 'FNC-TEST', applicant_name: 'Entidade de teste', appointments: [{public_id: 'test', service_date: '2026-10-23', starts_at: '10:00', status: 'confirmed'}]}],
    }; }},
  };
  runInNewContext(source, context);
  return {context, controls, calls, routes};
}

test('pedidos loads fifteen through Orion and renders cards with filter-preserving pagination', async () => {
  const list = requestsList({q: 'FNC', estado: 'confirmed', page: 2});
  await list.context.VIEWS.pedidos();
  assert.equal(list.calls[0].url, '/pedidos/search?page=2&limit=15');
  assert.equal(list.calls[0].body.search.value, 'FNC');
  assert.match(list.controls['#requestsResults'].innerHTML, /<article class="card request-card"/);
  assert.match(list.controls['#requestsResults'].innerHTML, /Página 2 de 3/);
  assert.doesNotMatch(list.controls['#requestsResults'].innerHTML, /<table/);
  list.controls['#requestsNext'].onclick();
  assert.deepEqual(JSON.parse(JSON.stringify(list.routes[0])), ['pedidos', {q: 'FNC', estado: 'confirmed', page: 3}]);
});

test('Pesquisar performs a fresh filtered search from page one and clear removes filters', async () => {
  const list = requestsList({q: 'old', page: 2});
  await list.context.VIEWS.pedidos();
  assert.match(list.controls['#view'].innerHTML, /requests-actions/);
  assert.match(list.controls['#view'].innerHTML, />Pesquisar<\/button>/);
  assert.doesNotMatch(list.controls['#view'].innerHTML, />Atualizar<|>Filtrar</);
  list.controls['#requestsFilters'].onsubmit({preventDefault() {}, currentTarget: {values: {q: 'new', estado: 'confirmed'}}});
  assert.deepEqual(JSON.parse(JSON.stringify(list.routes[0])), ['pedidos', {q: 'new', estado: 'confirmed'}]);
  list.controls['#requestsClear'].onclick();
  assert.deepEqual(JSON.parse(JSON.stringify(list.routes[1])), ['pedidos']);
});


test('explicit Notificar entidade opens a compact SMS-only dialog without sending on open', async () => {
  const c = composer(); await c.open(true);
  const modal = c.definition();
  assert.match(modal.title, /Enviar SMS/);
  assert.doesNotMatch(modal.body, /id="notifyEnabled"|id="notifyType"|Confirme o contacto/);
  assert.equal(c.controls['#notifyFields'].hidden, false);
  assert.equal(c.controls['.mf'].lastElementChild.textContent, 'Enviar SMS');
  assert.equal(c.writes.length, 0);
  await c.submit();
  assert.equal(c.writes[0].body.type, 'sms');
});


const bladeSource = readFileSync(new URL('../../resources/views/gestion.blade.php', import.meta.url), 'utf8');
const importSource = bladeSource.slice(bladeSource.indexOf('async function importarJSON()'), bladeSource.indexOf('async function restaurarCopia()'));

test('JSON imports accept original and wrapped files, merge safely and preview inferred operators', async () => {
  const data = {agend: [{utilizador: 'Operator1'}, {utilizador: 'operator2'}], utilizadores: [{utilizador: 'operator1'}]};
  for (const source of [data, {dados: data}]) {
    const imports = [], confirmations = [];
    const context = {
      pickFile: async () => [{name: 'original.json', text: async () => JSON.stringify(source)}],
      norm: value => String(value || '').toLowerCase(), esc: String, toast() {}, render() {},
      confirmDlg: async text => { confirmations.push(text); return true; },
      DB: {importData: async (...args) => { imports.push(args); return true; }},
    };
    runInNewContext(importSource, context);
    await context.importarJSON();
    assert.match(confirmations[0], /2 operador/);
    assert.equal(imports[0][1], 'upsert');
    assert.deepEqual(JSON.parse(JSON.stringify(imports[0][0])), data);
    assert.deepEqual(JSON.parse(JSON.stringify(imports[0][2])), ['agend', 'utilizadores']);
  }
});

test('cancelling JSON import does not change the database', async () => {
  let imports = 0;
  const context = {
    pickFile: async () => [{name: 'original.json', text: async () => '{"agend":[]}'}],
    norm: String, esc: String, toast() {}, render() {}, confirmDlg: async () => false,
    DB: {importData: async () => { imports++; }},
  };
  runInNewContext(importSource, context);
  await context.importarJSON();
  assert.equal(imports, 0);
});
