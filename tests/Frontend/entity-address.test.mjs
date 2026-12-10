import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';

const blade = readFileSync(new URL('../../resources/views/gestion.blade.php', import.meta.url), 'utf8');
const mapper = blade.slice(blade.indexOf('function enderecoEntidade('), blade.indexOf('async function consultarEntidade('));
const context = {FREGUESIAS: ['Imaculado Coração de Maria', 'Monte', 'Santa Luzia', 'Santa Maria Maior', 'Santo António', 'São Gonçalo', 'São Martinho', 'São Pedro', 'São Roque', 'Sé'], codigoPostal: m => (String(m || '').match(/\b(9\d{3})\s*-\s*\d{3}\b/) || [])[1] || ''};
runInNewContext(mapper + '\nglobalThis.mapAddress = moradaEntidade; globalThis.allAddresses = moradasEntidade;', context);
const map = entity => JSON.parse(JSON.stringify(context.mapAddress(entity)));

test('only the selected preferred address is used, with relationships from the same address ID', () => {
  const result = map({preferred_address: {id: 2, address: 'Selected street'}, addresses: [
    {id: 1, address: 'Other street', favorite: 1, freg: {freg: 'São Pedro'}},
    {id: 2, address: 'Selected street', conc: {conc: 'Funchal'}, freg: {freg: 'Funchal (São Martinho)'}}
  ]});
  assert.deepEqual(result, {morada: 'Selected street', freguesia: 'São Martinho'});
});

test('a favorite or sole address is ignored without preferred_address', () => {
  assert.deepEqual(map({addresses: [{id: 1, address: 'Not selected', favorite: 1, freg: {freg: 'Sé'}}]}), {morada: '', freguesia: ''});
});

test('a preferred address is usable even without the addresses collection', () => {
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Selected street'}}), {morada: 'Selected street', freguesia: ''});
});

test('a missing parish remains blank and another municipality cannot select a Funchal parish', () => {
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Selected street', freg: null}}), {morada: 'Selected street', freguesia: ''});
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Other municipality', conc: {conc: 'Other'}, freg: {freg: 'São Pedro'}}}), {morada: 'Other municipality', freguesia: '', fora: true});
});

test('deleted preferred addresses are not filled', () => {
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Deleted street', deleted_at: '2026-10-22'}}), {morada: '', freguesia: ''});
});

test('DICOFRE codes identify Funchal and its parishes, and every active address of the entity is offered', () => {
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Caminho das Adegas, 63', distr: {distr: '31'}, conc: {conc: '03'}, freg: {freg: '07'}}}), {morada: 'Caminho das Adegas, 63', freguesia: 'São Martinho'});
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Rua X', conc: {conc: '3103', name: 'Funchal'}, freg: {freg: '310310'}}}), {morada: 'Rua X', freguesia: 'Sé'});
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Rua Y', postal_code: '9125-001', conc: {conc: 'Santa Cruz'}}}), {morada: 'Rua Y', freguesia: '', fora: true});
  const all = JSON.parse(JSON.stringify(context.allAddresses({preferred_address: {id: 2, address: 'B'}, addresses: [{id: 1, address: 'A', freg: {freg: 'Monte'}}, {id: 2, address: 'B'}, {id: 3, address: 'C', deleted_at: '2026-01-01'}]})));
  assert.deepEqual(all.map(a => a.morada), ['B', 'A']);
  assert.equal(all[1].freguesia, 'Monte');
});
