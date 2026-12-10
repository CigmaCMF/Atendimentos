import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';

const blade = readFileSync(new URL('../../resources/views/gestion.blade.php', import.meta.url), 'utf8');
const start = blade.indexOf('/* ---------- gerador de PDF');
const end = blade.indexOf('\n}\n', blade.indexOf('function pdfFolha(')) + 3;
const helpers = blade.slice(blade.indexOf('/* número do pedido (identificador'), blade.indexOf('const t0 = r =>'));
const objetos = blade.slice(blade.indexOf('function objParse('), blade.indexOf('function naoRecolhido('));
const pdfCode = helpers + objetos + blade.slice(start, end);

function serviceSheet(rows, fichas = true) {
  const context = {
    rows,
    atob: value => Buffer.from(value, 'base64').toString('binary'),
    LOGO_JPG: {w: 1, h: 1, b64: Buffer.from('jpeg').toString('base64')},
    LOGO_RP: {w: 5, h: 1, b64: Buffer.from('jpeg').toString('base64')},
    fmtY: date => date.split('-').reverse().join('/'), cap: text => text, diaSemana: () => 'segunda-feira',
    fmtNif: nif => nif, fmtDTs: value => value, utilizadorNome: login => login, esc: value => String(value),
    norm: text => String(text).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(),
    estadoDe: record => /tolerancia/i.test(String(record.codigo).normalize('NFD').replace(/[\u0300-\u036f]/g, '')) ? 'Tolerância' : 'Agendado',
    intervalo: hours => hours.length > 1 ? `${hours[0].slice(0, 5)} - ${hours[hours.length - 1].slice(-5)}` : hours[0],
  };
  context.fichas = fichas;
  runInNewContext(pdfCode + '\nglobalThis.result = pdfFolha("2026-10-26", rows, fichas);', context);
  return Buffer.from(context.result).toString('latin1');
}

const request = (code, extra = {}) => ({id: code, codigo: code, numero: '2026/' + code.slice(-1).padStart(4, '0'), codigoFA: '', nome: 'Requerente ' + code, nif: '123456789', telefone: '912345678', morada: 'Rua', freguesia: 'Sé', objetos: 'Colchão', obs: '', ...extra});

test('the service sheet is followed by one appointment sheet per request', () => {
  const grouped = request('FNC-3', {_request_id: 3, codigoFA: 'FNC-1234567-26'});
  const pdf = serviceSheet([
    {h: '08:00 - 09:00', r: request('FNC-1'), e: 'Agendado'},
    {h: '09:00 - 10:00'},
    {h: '10:00 - 11:00', r: grouped, e: 'Agendado'},
    {h: '11:00 - 12:00', r: {...grouped, id: 'FNC-3b'}, e: 'Agendado'},
    {h: '12:00 - 13:00', r: {id: 't', codigo: 'TOLERÂNCIA'}, e: 'Tolerância'},
  ]);
  assert.match(pdf, /\/Count 3 >>/);
  assert.ok(pdf.includes('(FNC-1234567-26)'), 'the Funchal Alerta code is printed when it exists');
  assert.equal((pdf.match(/\(FOLHA DE AGENDAMENTO\)/g) || []).length, 2);
  assert.ok(pdf.indexOf('(2026/0001)') < pdf.lastIndexOf('(2026/0003)'));
  assert.match(pdf, /10:00 - 12:00/);
  assert.match(pdf, /\(N.º PEDIDO\)|N\.\xba PEDIDO/);
});

test('by default only the general service sheet is printed, without the individual appointment sheets', () => {
  const pdf = serviceSheet([{h: '08:00 - 09:00', r: request('FNC-1'), e: 'Agendado'}, {h: '09:00 - 10:00', r: request('FNC-2'), e: 'Agendado'}], false);
  assert.match(pdf, /\/Count 1 >>/);
  assert.equal((pdf.match(/\(FOLHA DE AGENDAMENTO\)/g) || []).length, 0);
});

test('an empty day prints only the service sheet', () => {
  assert.match(serviceSheet([{h: '08:00 - 09:00'}]), /\/Count 1 >>/);
});
