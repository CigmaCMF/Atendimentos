import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {test} from 'node:test';
import {runInNewContext} from 'node:vm';

const blade = readFileSync(new URL('../../resources/views/gestion.blade.php', import.meta.url), 'utf8');
const statistics = readFileSync(new URL('../../public/js/page-estatisticas.js', import.meta.url), 'utf8');

test('page scripts load after the shared code and before start-up', () => {
  const stack = blade.indexOf("@stack('page-scripts')");
  assert.ok(stack > blade.indexOf('function pdfMontar('), 'shared PDF helpers must be defined first');
  assert.ok(stack < blade.indexOf('ARRANQUE'), 'page scripts must be defined before start-up reads the view');
});

test('the statistics page lives only in its own script', () => {
  assert.equal(blade.includes('VIEWS.estatisticas ='), false);
  assert.equal(blade.includes('function pdfEstatisticas('), false);
  const context = {VIEWS: {}};
  runInNewContext(statistics + '\nglobalThis.exported = {ST, pdfEstatisticas, htmlEstadoFreg, countBy, bars};', context);
  assert.equal(typeof context.VIEWS.estatisticas, 'function');
  assert.equal(typeof context.exported.pdfEstatisticas, 'function');
  assert.deepEqual(JSON.parse(JSON.stringify(context.exported.countBy([{f: 'Sé'}, {f: 'Sé'}, {f: 'Monte'}], row => row.f))), [['Sé', 2], ['Monte', 1]]);
});

test('the statistics CSV has one section per table of the page', () => {
  const context = {VIEWS: {}, fmtDT: () => '06/11/2026 17:40', nowStr: () => ''};
  runInNewContext(statistics + '\nglobalThis.csv = csvEstatisticas;', context);
  const csv = context.csv({
    lbl: 'Ano 2026',
    kpis: [['PEDIDOS', 1266, ''], ['TAXA DE OCUPAÇÃO', '83%', '1040 de 1248 horários (dias já decorridos)']],
    estado: {total: 1266, ag: 1101, can: 165, agDet: [['Realizados', 421], ['Não realizados', 9], ['Por realizar / validar', 671]], canDet: [['Pelo munícipe', 153], ['Pelo departamento', 12], ['Outro', 0]]},
    freg: [{f: 'São Martinho', ag: 262, can: 38, t: 300}, {f: 'Sé', ag: 79, can: 21, t: 100}],
    dims: [['Por horário', [['09:00 - 10:00', 205], ['08:00 - 09:00', 173]]], ['Registos por utilizador', [['iosofe', 1266]]]],
  });
  const sections = csv.replace(/^\ufeff/, '').trim().split('\r\n\r\n').map(section => section.split('\r\n'));
  assert.deepEqual(sections.map(section => section[0].split(';')[0]), ['Estatísticas · Remoções a Pedido', 'Taxa de ocupação', 'Estado dos pedidos', 'Pedidos por freguesia', 'Por horário']);
  assert.ok(sections[1].includes('Taxa;83%'));
  assert.ok(sections[2].includes('Agendados;1101;87%') && sections[2].includes('  Pelo munícipe;153;12%'));
  assert.deepEqual(sections[3].slice(1), ['São Martinho;262;38;300;75%', 'Sé;79;21;100;25%', 'Total de pedidos;341;59;400;100%']);
  assert.deepEqual(sections[4], ['Por horário;Pedidos', '09:00 - 10:00;205', '08:00 - 09:00;173']);
  assert.equal(csv.includes('iosofe'), false);
});


test('the registration-date CSV brings «serviço noutro mês» and the service occupancy rate', () => {
  const context = {VIEWS: {}, fmtDT: () => '09/11/2026 13:00', nowStr: () => ''};
  runInNewContext(statistics + '\nglobalThis.csv = csvEstatisticas;', context);
  const csv = context.csv({
    base: 'registo', lbl: '2026-10',
    kpis: [['PEDIDOS', 126, ''], ['SERVIÇO NOUTRO MÊS', 69, '62% dos agendados (serviço num mês diferente do registo)']],
    ocupacao: ['TAXA DE OCUPAÇÃO', '82%', '103 de 126 horários (dias já decorridos)'],
    estado: {total: 126, ag: 111, can: 15, agDet: [], canDet: []},
    freg: [{f: 'Sé', ag: 13, can: 5, t: 18}],
    dims: [['Por horário', [['10:00 - 11:00', 22]]]],
  });
  const sections = csv.replace(/^\ufeff/, '').trim().split('\r\n\r\n').map(section => section.split('\r\n'));
  assert.deepEqual(sections.map(section => section[0].split(';')[0]), ['Estatísticas · Remoções a Pedido', 'Serviço noutro mês', 'Taxa de ocupação (data do serviço)', 'Estado dos pedidos', 'Pedidos por freguesia', 'Por horário']);
  assert.ok(sections[1].includes('Pedidos;69'));
  assert.ok(sections[2].includes('Taxa;82%') && sections[2].includes('Detalhe;103 de 126 horários (dias já decorridos)'));
});

test('the day calendar can close a whole day with tolerance only when the day is empty', () => {
  const fn = blade.slice(blade.indexOf('async function toleranciaNoCalendario('), blade.indexOf('/* confirma quando o dia já tem o limite'));
  assert.ok(blade.includes('data-tol="${s}"') && blade.includes("toleranciaNoCalendario(b.dataset.tol)"));
  assert.ok(fn.indexOf('Reagende primeiro') > 0 && fn.indexOf('Reagende primeiro') < fn.indexOf('confirmDlg('), 'existing bookings must block before asking to confirm');
  assert.ok(fn.includes("codigo: 'TOLERÂNCIA'") && fn.includes('DB.persist()'));
  assert.equal(blade.includes('data-sc="tol"'), false, 'tolerance is applied from the calendar lock, not from the form');
});

test('campaigns show below the reservations and warn on the form for the chosen parish', () => {
  assert.ok(blade.includes('${reservasPainel()}${camp}'));
  assert.ok(blade.includes('@media (min-width:1101px) and (max-height:820px)'), 'short screens get a compact layout instead of scrolling the page');
  const hint = blade.slice(blade.indexOf('function campanhaFreguesiaHint('), blade.indexOf('function cartaoGestaoCampanhas('));
  assert.ok(hint.includes('e.data >= hoje()') && hint.includes('norm(e.freguesia) === f') && hint.includes('Junta de Freguesia'));
  assert.ok(blade.includes('VIEWS.campanhas = function') && blade.includes("pageUrl('campanhas')") && blade.includes("'/app/campaigns'"));
  assert.equal(/isAdministrator[^\n]*pageUrl\('campanhas'\)/.test(blade), false, 'the campaigns page is open to every user');
});

test('step 1 of a new request follows the card layout: calendar, «O seu pedido» and support cards', () => {
  assert.ok(blade.includes('<div class="pgrid pcards ${passo === 1 ? \'p1\' : \'\'}">'), 'both steps share the two-column card layout');
  assert.ok(blade.includes('.pgrid.p1 .hcal .hs button:disabled:not(.mine):not(.cur){text-decoration:line-through') && !blade.includes('.pgrid.p1 .hcal .hs button:disabled:not(.mine):not(.cur){display:none}'), 'occupied slots stay visible, crossed out and blocked, so the hours keep their order');
  assert.ok(blade.includes("if ($('.pgrid.p1')) return renderApoio(box);"));
  const apoio = blade.slice(blade.indexOf('const CONDICOES_RESUMO'), blade.indexOf('function naoRecolhe('));
  assert.ok(['Antes de agendar', 'É obrigatória a presença de uma pessoa no local', 'Ver condições completas', 'Tabela de preços', 'Regras e ajuda', 'txtNotas', 'txtNaoRecolhe', 'txtEspecificidades', 'linkOperadores'].every(x => apoio.includes(x)));
  assert.ok(blade.includes('<div class="nrow ${camp ? \'c2\' : \'\'}">${reservasPainel()}${camp}</div>'), 'reservations and campaign are two independent cards, side by side');
  assert.ok(blade.includes('.pgrid.p1 .hcal{grid-template-rows:auto;grid-auto-rows:1fr}'), 'every week of the calendar keeps the same height, past days included');
  assert.ok(blade.includes('<div class="card ncard res"><div class="npt">Reservas ativas') && blade.includes('<div class="card ncard camp" id="nCamp">'));
  assert.ok(blade.includes('.pgrid.pcards>#nMain>.card:last-child,.pgrid.pcards>#nSide>.card:last-child{flex:1 1 auto}'), 'the last card of each column fills the page height');
  const side = blade.slice(blade.indexOf('function renderNovoSide()'), blade.indexOf('/* passo 1: coluna de apoio em cartões'));
  assert.ok(side.includes('const apoio = cartoesApoio();') && side.includes('${apoio.cond}${apoio.precos}${apoio.regras}'), 'step 2 (form) uses the same support cards');
  assert.ok(blade.includes('<img alt="Cartaz: ${esc(c.nome)}" data-campsrc="${c.id}">'), 'the poster thumbnail stays visible');
});

test('the Agenda day view uses the card layout: day card and support cards', () => {
  const dia = blade.slice(blade.indexOf('async function agendaDia()'), blade.indexOf('const nomeFolha = s => '));
  assert.ok(['<div class="agd">', 'Folha de serviço · ${fmtY(s)}', 'Resumo do dia', 'miniCalAgenda(s)', 'Serviços por validar', 'data-novo', 'data-vs'].every(x => dia.includes(x)));
  assert.ok(blade.includes('.agcol>.card:last-child{flex:1 1 auto}'), 'the last card of each column fills the page height');
  assert.ok(blade.includes('function ajustarAgenda()'), 'the two columns fit the window height');
});

test('the prices and rules page uses cards with the conditions, prices, tabbed texts and operators', () => {
  const info = blade.slice(blade.indexOf('VIEWS.info = function'), blade.indexOf('EDITOR DE TEXTO FORMATADO'));
  assert.ok(['<div class="infg">', 'Condições do serviço', 'CONDICOES_RESUMO', 'Tabela de preços', 'O que não se recolhe', 'Especificidades do serviço', 'Operadores de gestão de resíduos', 'data-inf=', 'ajustarInfo()'].every(x => info.includes(x)));
  assert.ok(info.includes("const editar = k => admin ?"), 'only administrators see the edit buttons (the server only accepts their changes)');
  assert.ok(blade.includes('@media print{.infg{display:block;height:auto!important}'), 'printing shows every text');
});

test('reservations ask for a name and contact, last until 22h and can be handled by any user', () => {
  const res = blade.slice(blade.indexOf('async function reservarHorario()'), blade.indexOf('async function cancelarNovo()'));
  assert.ok(['rvNome', 'rvTel', 'Informe o munícipe', '22h00 de hoje', 'reservaNome: nome', 'reservaContacto: contacto'].every(x => res.includes(x)));
  assert.ok(res.indexOf('if (!nome || !contacto)') < res.indexOf('confirmarHold()'), 'name and contact are required before the slot is reserved');
  const painel = blade.slice(blade.indexOf('function reservasPainel()'), blade.indexOf('function bindCampanhas('));
  assert.equal(painel.includes('const meu'), false, 'every user sees Continuar / eliminar');
  assert.ok(blade.includes("if (cod === 'Reserva') { if (r.ate) return r.ate;") && blade.includes('const RESERVA_ATE = 22;'));
});

test('the Agenda month and list views fill the page with cards, and the campaigns page has its back button on the left', () => {
  assert.ok(blade.includes('<div class="card agmes">') && blade.includes('Resumo · ${cap(MESES[AG.m])}') && blade.includes('Legenda'), 'month view: calendar card plus summary cards');
  assert.ok(blade.includes('<div class="agl"><div class="card aglc">'), 'list view: one card with the table scrolling inside');
  assert.ok(blade.includes('<span>Folha de serviço · ${fmtY(s)}</span><span class="sp"></span><button class="btn pri sm" id="agPrint2">'), 'the print button is small, on the right of the card title');
  assert.ok(blade.includes('<div class="phead"><button class="btn ghost" id="campVoltar">'), 'back button above the content, on the left');
});

test('the team notes and alerts button shows only the bell icon', () => {
  assert.ok(blade.includes('<button class="btn ghost" id="btnNotas" title="Notificações / Alertas" aria-label="Notificações / Alertas"><svg class="i"><use href="#i-bell"/></svg><span class="cnt hide" id="notasDot"></span></button>'));
  assert.ok(blade.indexOf('id="btnNotas"') < blade.indexOf('id="btnCfg"') && blade.indexOf('id="btnCfg"') < blade.indexOf('id="userChip"'), 'the settings gear sits right after the bell');
  assert.ok(blade.includes('&nbsp; Notificações / Alertas<span class="sp">'));
  assert.ok(blade.includes('<symbol id="i-bell"'));
});

test('the colours follow the ATEND.connect platform where the application opens', () => {
  assert.ok(blade.includes('/* ---------- Tema ATEND.connect'));
  assert.ok(blade.includes('--navy:#142952') && blade.includes('--accent:#b3197f') && blade.includes('h1.h{color:var(--accent)}'));
  assert.ok(blade.includes('.top{background:repeating-linear-gradient(120deg,rgba(255,255,255,.035) 0 1.5px,transparent 1.5px 13px),linear-gradient(100deg,#15233f 0%,#173c6f 55%,#255e9c 100%);border-bottom:2px solid var(--accent)'), 'platform gradient with the diagonal stripes');
});

test('the header shows the logo, and the user menu offers the light/dark theme and logging out', () => {
  assert.ok(blade.includes('<svg class="tlogo"') && blade.includes('<span class="tnome">Remoções a Pedido</span>'));
  assert.ok(blade.includes("$('#userChip').onclick = e => { e.stopPropagation(); menuUtilizador(); };"), 'clicking the user opens a menu instead of logging out');
  const menu = blade.slice(blade.indexOf('function temaAtual()'), blade.indexOf('async function startApp()'));
  assert.ok(['data-tema="claro"', 'data-tema="escuro"', 'Terminar sessão', 'terminarSessao()', "localStorage.setItem('remocoes.tema', t)"].every(x => menu.includes(x)));
  assert.ok(blade.includes("localStorage.getItem('remocoes.tema')==='escuro'") && blade.includes('html[data-tema="escuro"]{color-scheme:dark;'), 'the chosen theme is applied before the page is drawn');
});

test('the login page follows the municipal layout: photo, Funchal logo on the left and the CMF card on the right', () => {
  const login = readFileSync(new URL('../../resources/views/auth/login.blade.php', import.meta.url), 'utf8');
  assert.ok(!login.includes('fundo.jpg') && !login.includes('@keyframes troca'), 'a single fixed background, no loop');
  assert.ok(!login.includes('monstros.webp') && login.includes("asset('assets/media/login/marina.jpg')") && login.includes('funchal_pt_municipio_branco.png'), 'the bulky-waste picture and the Funchal photo take turns, with a dark logo over the light picture');
  assert.ok(login.includes('placeholder="Insira o seu utilizador"') && login.includes('placeholder="Insira a sua palavra-passe"') && login.includes('id="verPasse"') && login.includes("p.type = mostrar ? 'text' : 'password'"), 'icons, placeholders and the show-password eye');
  assert.ok(!login.includes('Esqueceu-se da palavra-passe'), 'no forgot-password link');
  assert.ok(login.includes("<img class=\"cmfrp\" src=\"{{ asset('assets/media/logos/cmf_remocoes_a_pedido.png') }}\"") && !login.includes('<svg class="cmf"'));
  assert.ok(login.includes("action=\"{{ route('login.store') }}\"") && login.includes('@csrf') && login.includes('name="username"') && login.includes('name="password"'), 'the form still posts the same fields');
  assert.ok(login.includes('<button type="submit" class="entrar">') && login.includes('Iniciar sessão</button>') && !login.includes('Desenvolvido por'), 'no "developed by" footer');
});

test('a request without email can be completed, but the user is told the confirmation must go by SMS', () => {
  assert.ok(blade.includes("if (!String(f.email || '').trim() && !await semEmailDlg(f.telefone)) return;"), 'asks before scheduling without email');
  const dlg = blade.slice(blade.indexOf('function semEmailDlg('), blade.indexOf('function semEmailDlg(') + 1400);
  assert.ok(dlg.includes('Indicar o email') && dlg.includes('Concluir sem email') && dlg.includes('confirmação deve seguir por SMS'));
  assert.ok(blade.includes("if (DB.d.config.smsAtivo) return CigmaNotifications.offer(id, event, true);"), 'offers SMS only when there is no email');
  assert.ok(blade.includes('Munícipe sem email') && blade.includes("$('#cSms').onclick = () => CigmaNotifications.offer(r.id, 'confirmed', true);"), 'the confirmation screen keeps the SMS reminder');
  assert.ok(blade.includes('Necessário para enviar a confirmação por email.'), 'hint under the email field');
});

test('the request form has a reception channel; the Funchal Alerta code only shows for that channel and the search button is gone', () => {
  assert.ok(!blade.includes('id="nProcurar"'), 'the NIF already looks the entity up automatically');
  assert.ok(blade.includes("${N.tol ? '' : campo('canal', 'Canal', selCanal('f_canal', f.canal), {req: true})}"));
  assert.ok(blade.includes("const ver = !!N.tol || N.f.canal === CANAL_FA; box.hidden = !ver;"), 'new request: code only with the Funchal Alerta channel');
  assert.ok(blade.includes("if (f.canal !== CANAL_FA) f.codigo = '';"), 'no code is saved for other channels');
  assert.ok(blade.includes("const oculto = (k === 'codigo' && !codigoFA(r) && !(R.editing && r.canal === CANAL_FA)) || (k === 'obs' && !String(r.obs || '').trim()) ? 'hidden' : '';"), 'existing records show the code (and old notes) only when there is one');
  assert.ok(blade.includes('id="f_obs"') && blade.includes("campo('obs', 'Outros detalhes do pedido (opcional)'"), 'the general request details are a separate field, outside the objects box');
  assert.ok(blade.includes('Canais de receção do pedido') && blade.includes("DB.d.config.canais = lista;"), 'administrators define the list');
  assert.ok(blade.includes("canais: ['Telefone', 'Presencial', 'Email', 'Funchal Alerta'],"));
});

test('the reception channels are saved to the server and can be reordered', () => {
  const api = readFileSync(new URL('../../public/js/application-api.js', import.meta.url), 'utf8');
  assert.ok(api.includes("'pastaFolhasTxt', 'apiAuto', 'canais', 'residuos', 'residuosRever', 'smsAtivo'];"), 'the channel list is one of the shared settings sent to the server');
  assert.ok(blade.includes('data-cmv="-1"') && blade.includes('data-cmv="1"') && blade.includes('data-cdel=') && blade.includes('id="cfCanAdd"'), 'move up, move down, remove and add');
});

test('the statistics page uses the same width as the other pages', () => {
  assert.ok(blade.includes('.view:has([data-sb]){max-width:2200px}'));
});

test('the collection address is never filled automatically and known addresses are offered for confirmation', () => {
  const entity = blade.slice(blade.indexOf('async function consultarEntidade('), blade.indexOf('function validarCampos('));
  assert.doesNotMatch(entity.slice(0, entity.indexOf('function origemMorada(')), /#f_morada'\)\.value\s*=|input\.value = address/);
  assert.match(blade, /<div class="msug" id="moradaSug" hidden><\/div>/);
  assert.match(blade, /N\.moradaEnt\.lista\.forEach\(a => \{ juntar\(a\.morada, a\.freguesia, 'Base de Entidades'\)/);
  assert.match(blade, /\(N\.previous \|\| \[\]\)\.filter\(r => r\.morada/);
  assert.match(blade, /\['nome', 'telefone', 'email'\]\.forEach\(k => \{ if \(a\[k\]\) N\.f\[k\] = a\[k\]; \}\)/);
});

test('the parish is identified from the street and addresses outside Funchal cannot be scheduled', () => {
  const context = {};
  runInNewContext(blade.slice(blade.indexOf('const CONCELHOS_FORA'), blade.indexOf('async function freguesiaPelaMorada')) + ';globalThis.rua = normRua; globalThis.fora = foraDoFunchal;', context);
  assert.equal(context.rua('R. da Carreira n.º 112 2º Esq', false), 'rua carreira');
  assert.equal(context.rua('Rua da Carreira 112, 9000-042 Funchal', false), 'rua carreira');
  assert.equal(context.rua('Cam. de S. Martinho 12', false), 'caminho sao martinho');
  assert.equal(context.rua('Travessa do Ribeiro dos Alecrins, 9', false), context.rua('TRAVESSA RIBEIRO ALECRINS 9 BLC-C 3-BX - EDF QUITERIA PARK IV', false));
  assert.equal(context.fora('Rua da Carreira 112, 9000-042 Funchal'), false);
  assert.equal(context.fora('Caminho do Palheiro, 45, 9125-001 Caniço'), true);
  assert.equal(context.fora('Estrada Monumental 300 - Câmara de Lobos'), true);
  assert.equal(context.fora('Rua de Santa Cruz 3'), false);
  assert.match(blade, /if \(!N\.bdp && \(foraDoFunchal\(f\.morada\) \|\| entFora\)\)/);
  assert.match(blade, /Freguesia identificada pela base de Entidades/);
  const key = new Function(blade.slice(blade.indexOf('const CONCELHOS_FORA'), blade.indexOf('async function freguesiaPelaMorada')) + '; return chaveMorada;')();
  assert.equal(key('TRAVESSA RIBEIRO ALECRINS 9 BLC-C 3-BX - EDF QUITERIA PARK IV'), key('TRV RIBEIRO ALECRINS 9 BLC-C 3-BX, EDF QUITERIA PARK IV'));
  assert.notEqual(key('Rua da Carreira 112'), key('Rua da Carreira 114'));
  assert.match(blade, /if \(!\$\('#f_morada'\)\.value\.trim\(\) && \$\('#f_freguesia'\)\.value\) \{ \$\('#f_freguesia'\)\.value = '';/);
});

test('the waste list composes the items with quantities and keeps old free text as details', () => {
  const src = blade.slice(blade.indexOf('const normObj'), blade.indexOf('function objPickHtml('));
  const ctx = {DB: {d: {config: {}}}, DEFAULT_CONFIG: {residuos: []}, TXT_NAO_RECOLHE: ' - Entulho (Informar)\n - Latas de Tinta'};
  runInNewContext(src + ';globalThis.parse = objParse; globalThis.text = objTexto; globalThis.nao = naoRecolhido;', ctx);
  assert.equal(ctx.text([{nome: 'Sofá', qtd: 2}, {nome: 'Cadeira', qtd: 0}, {nome: 'Madeiras / paletes (máx. 1,1 m³)', qtd: 1}], ' 3 lugares '), '2 × Sofá, 1 × Madeiras / paletes (máx. 1,1 m³), 3 lugares');
  const parsed = JSON.parse(JSON.stringify(ctx.parse('2 × Sofá, 1 × Madeiras / paletes (máx. 1,1 m³), 1 x Colchão de casal, 2 televisores e 1 micro-ondas, em bom estado')));
  assert.deepEqual(parsed, {itens: [{nome: 'Sofá', qtd: 2}, {nome: 'Madeiras / paletes (máx. 1,1 m³)', qtd: 1}, {nome: 'Colchão de casal', qtd: 1}], det: '2 televisores e 1 micro-ondas, em bom estado'});
  assert.ok(blade.includes('await DB.addResiduo(v.nome)'));
  assert.equal(ctx.nao('entulho de obras'), 'Entulho');
  assert.equal(ctx.nao('Sofá'), '');
  assert.match(blade, /\$\{campo\('objetos', 'Objetos para recolha', objPickHtml\(f\)/);
});

test('typed objects are split into separate items with their own quantities, matched to the list and the list can be cleaned', () => {
  const src = blade.slice(blade.indexOf('const normObj'), blade.indexOf('function objPickHtml(')) + blade.slice(blade.indexOf('function residuosLimpeza('), blade.indexOf('/* chave para juntar moradas'));
  const ctx = {DB: {d: {config: {residuos: ['Pneu', 'Cadeira', 'Aspirador', '1 mala, 1 televisão, 1 mesa, 1 cadeira e uma porta', '3 televisões', 'Cadeiras', 'Madeiras / paletes (máx. 1,1 m³)']}, agend: []}}, DEFAULT_CONFIG: {residuos: []}, TXT_NAO_RECOLHE: ' - Entulho (Informar)'};
  runInNewContext(src + ';globalThis.sep = objSeparar; globalThis.limpa = residuosLimpeza;', ctx);
  const r = JSON.parse(JSON.stringify(ctx.sep('2 pneus, madeiras; 1 aspirador e uma cadeira de plástico, 3 cadeiras, entulho')));
  assert.deepEqual(r.map(o => [o.qtd, o.nome, o.existe]), [[2, 'Pneu', true], [1, 'Madeira', false], [1, 'Aspirador', true], [1, 'Cadeira de plástico', false], [3, 'Cadeira', true], [1, 'Entulho', false]]);
  assert.equal(r[5].nr, 'Entulho');
  const l = JSON.parse(JSON.stringify(ctx.limpa()));
  assert.deepEqual(l.nova, ['Aspirador', 'Cadeira', 'Madeira / palete (máx. 1,1 m³)', 'Mala', 'Mesa', 'Pneu', 'Porta', 'Televisão']);
  const sg = new Function(src + ';return objSingular')();
  assert.deepEqual(['Cadeiras de praia', 'Televisões', 'Colchões de casal', 'Móveis', 'Lápis', 'Luzes'].map(sg), ['Cadeira de praia', 'Televisão', 'Colchão de casal', 'Móvel', 'Lápis', 'Luz']);
  assert.ok(blade.includes("id=\"cfResLimpar\""), 'administrators review and clean the list in the settings');
  assert.ok(blade.includes('function objNovoDlg(') && blade.includes('Adicionar novo objeto'), 'objects missing from the list are added in a separate dialog');
  assert.ok(blade.includes("Procurar na lista (ex.: sofá, colchão)…") && !blade.includes('id="objAdd"'), 'the search only filters the list');
});

test('administrators see a warning when database changes are still to be applied on the server', () => {
  assert.ok(blade.includes('window.CIGMA_MAINT = @json($appMaintenance ?? null);'));
  assert.ok(blade.includes('id="maintBar"') && blade.includes('function renderMaint()') && blade.includes('renderMaint();'));
  assert.ok(blade.includes("Session.user && Session.user.isAdministrator && window.CIGMA_MAINT"), 'only administrators');
  assert.ok(blade.includes("if (!pend.length || UI.view !== 'dados' ||"), 'only on the settings page');
  assert.ok(blade.includes('docker exec int_remocao_pedido php artisan migrate --force'));
});

test('only object names are accepted: sentences are refused, similar items are suggested and new items stay for review', () => {
  const src = blade.slice(blade.indexOf('const normObj'), blade.indexOf('function objPickHtml('));
  const ctx = {DB: {d: {config: {residuos: ['Sofá-cama', 'Colchão de casal', 'Cadeira']}, agend: []}}, DEFAULT_CONFIG: {residuos: []}, TXT_NAO_RECOLHE: ''};
  runInNewContext(src + ';globalThis.inv = objInvalido; globalThis.par = objParecidos; globalThis.sep = objSeparar;', ctx);
  for (const ok of ['Cadeira de escritório', 'Sofá-cama', 'Madeira / palete (máx. 1,1 m³)', 'Máquina de lavar roupa']) assert.equal(ctx.inv(ok), '', ok);
  for (const bad of ['pedido de recolha de lixo para municip', 'Frigorífico avariado na cozinha do rés do chão', 'Colchão. Tem urgência', 'Mesa 2', 'Vários móveis']) assert.ok(ctx.inv(bad), bad);
  assert.equal(ctx.sep('sofa cama')[0].nome, 'Sofá-cama');
  assert.ok(ctx.sep('sofa cama')[0].existe);
  assert.deepEqual([...ctx.par('colchao casal')].slice(0, 1), ['Colchão de casal']);
  assert.ok(ctx.sep('lixo da obra')[0].erro);
  assert.ok(blade.includes('btnOk.disabled = !v.nome || !!v.erro'), 'cannot add while the name is a sentence');
  assert.ok(blade.includes('novo · por rever') && blade.includes('id="cfResAceitarTodos"'), 'administrators review the new items');
  assert.ok(readFileSync(new URL('../../public/js/application-api.js', import.meta.url), 'utf8').includes("'residuos', 'residuosRever', 'smsAtivo'"));
});

test('the SMS confirmation for requests without email is off by default and switched on by administrators in the settings', () => {
  assert.ok(blade.includes('smsAtivo: false'), 'disabled by default');
  assert.ok(blade.includes("notificarMunicipe(r.id, 'confirmed');") && blade.includes("if (DB.d.config.smsAtivo) return CigmaNotifications.offer(id, event, true);"), 'no SMS prompt after booking while disabled');
  assert.ok(blade.includes('id="cfSmsAg"') && blade.includes('data-settings-group="integracoes"'), 'switch in the administrators-only settings page');
});

test('after booking, rescheduling or cancelling, a request with email opens the email editor directly with the matching template', () => {
  const fn = blade.slice(blade.indexOf('function notificarMunicipe('), blade.indexOf('function notificarMunicipe(') + 500);
  assert.ok(fn.includes('CigmaEmails.offer(id, event)'), 'email editor opened directly, with review and confirmation before sending');
  for (const event of ['confirmed', 'rescheduled', 'cancelled']) assert.ok(blade.includes(`notificarMunicipe(r.id, '${event}');`), event);
  assert.ok(!blade.includes("CigmaNotifications.offer(r.id, 'rescheduled');") && !blade.includes("CigmaNotifications.offer(r.id, 'cancelled');"));
});
