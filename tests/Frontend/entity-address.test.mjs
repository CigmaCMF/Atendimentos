import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';

const blade = readFileSync(new URL('../../resources/views/gestion.blade.php', import.meta.url), 'utf8');
const mapper = blade.slice(blade.indexOf('function moradaEntidade('), blade.indexOf('async function consultarEntidade('));
const context = {FREGUESIAS: ['Sé', 'São Martinho', 'São Pedro']};
runInNewContext(mapper + '\nglobalThis.mapAddress = moradaEntidade;', context);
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
  assert.equal(map({preferred_address: {id: 1, address: 'Other municipality', conc: {conc: 'Other'}, freg: {freg: 'São Pedro'}}}).freguesia, '');
});

test('deleted preferred addresses are not filled', () => {
  assert.deepEqual(map({preferred_address: {id: 1, address: 'Deleted street', deleted_at: '2026-10-22'}}), {morada: '', freguesia: ''});
});
