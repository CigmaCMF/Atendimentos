/* =====================================================================
   Página Estatísticas · carregada só em /estatisticas (resources/views/gestion/estatisticas.blade.php)
   e incluída no index.html autónomo por client:build. Usa as funções partilhadas de gestion.blade.php.
   ===================================================================== */
/* =====================================================================
   ESTATÍSTICAS (substitui RemoçãoPedido.Estatisticas.xlsm)
   ===================================================================== */
const ST = {ano: String(new Date().getFullYear()), mes: '', base: 'servico'};
const baseTxt = base => base === 'registo' ? 'data de registo (marcação do serviço)' : 'data do serviço';
ST.periodo = ST.ano;
function bars(list, max) {
  if (!list.length) return '<div class="muted">Sem dados.</div>';
  max = max || Math.max(...list.map(x => x[1]), 1);
  return `<div class="bars">${list.map(([l, v]) => `<div class="bar"><span class="bl" title="${esc(l)}">${esc(l)}</span><span class="bt"><i style="width:${(v / max * 100).toFixed(1)}%"></i></span><span class="bv">${v}</span></div>`).join('')}</div>`;
}
function countBy(rows, fn) { const m = {}; rows.forEach(r => { const k = fn(r) || '(sem valor)'; m[k] = (m[k] || 0) + 1; }); return Object.entries(m).sort((a, b) => b[1] - a[1]); }

VIEWS.estatisticas = async function () {
  const requestedPeriod = `${ST.ano}|${ST.mes}|${ST.base}`; const D = await Api.get('/app/statistics', {year: ST.ano, ...(ST.mes ? {month: ST.mes} : {}), base: ST.base}); if (UI.view !== 'estatisticas' || requestedPeriod !== `${ST.ano}|${ST.mes}|${ST.base}`) return;
  if (!D.base || !D.estado || !D.freg || !D.csv) {
    /* the server still runs the previous version: say so instead of failing with an empty page */
    $('#view').innerHTML = `<div class="head"><div><h1 class="h">Estatísticas</h1></div></div><div class="card"><div class="cb" style="padding:20px"><b>O servidor ainda não tem a versão nova das Estatísticas.</b><p style="margin:8px 0 0">Esta página precisa dos ficheiros novos no servidor (<code>ApplicationController.php</code> e restantes ficheiros do zip), seguidos de <code>php artisan migrate</code> e <code>php artisan optimize:clear</code>. Depois de atualizado, recarregue a página.</p></div></div>`;
    return;
  } ST.periodo = D.periodo; ST.ano = D.year; ST.mes = D.month; syncPageUrl(); const emax = Math.max(...D.evol.map(e => e[1]), 1);
  const freguesias = new Map(D.freg.map(f => [norm(f.f), f]));
  D.freg = [...FREGUESIAS.map(f => freguesias.get(norm(f)) || {f, ag: 0, can: 0, t: 0}), ...D.freg.filter(f => !FREGUESIAS.some(nome => norm(nome) === norm(f.f)))].sort((a, b) => b.t - a.t || sortPT(a.f, b.f));
  $('#view').innerHTML = `
  <div class="fixo"><div class="head"><div><h1 class="h">Estatísticas</h1><div class="sub">${esc(D.lbl)} · com base na ${baseTxt(D.base)}.</div>
      <div class="chips" style="margin-top:10px"><button class="chipb ${D.base === 'registo' ? 'on' : ''}" data-sb="registo">${ic('cal')}Data de registo</button><button class="chipb ${D.base !== 'registo' ? 'on' : ''}" data-sb="servico">${ic('truck')}Data do serviço</button></div></div>
    <div class="row">
      <select class="in" id="stAno" style="width:auto" title="Ano"><option value="all">Todo o período</option>${D.anos.map(a => `<option value="${a}" ${ST.ano === a ? 'selected' : ''}>${a}</option>`).join('')}</select>
      <select class="in" id="stMes" style="width:auto" title="Mês" ${ST.ano === 'all' ? 'disabled' : ''}><option value="">${ST.ano === 'all' ? 'Escolha um ano' : 'Todos os meses'}</option>${ST.ano === 'all' ? '' : MESES.map((m, i) => { const k = pad(i + 1); return `<option value="${k}" ${ST.mes === k ? 'selected' : ''} ${D.mesesAno.includes(k) ? '' : 'disabled'}>${cap(m)}</option>`; }).join('')}</select>
      <button class="btn" id="stExp">${ic('down')}Exportar CSV</button><button class="btn" id="stPdf">${ic('pdf')}Exportar PDF</button></div></div>
  <div class="kpis">${D.kpis.map(([l, v, sub]) => `<div class="kpi"><div class="l">${l}</div><div class="v">${v}</div><div class="s">${esc(sub)}</div></div>`).join('')}</div></div>
  <div class="card" style="margin-bottom:16px"><div class="ch">${ic('chart')}${esc(D.evolTit)}</div><div class="cb"><div class="cols">${D.evol.map(([l, v, on]) => `<div class="c"><b>${v || ''}</b><i class="${on ? 'on' : ''}" style="height:${(v / emax * 140).toFixed(0)}px"></i><span style="${on ? 'font-weight:700;color:var(--navy)' : ''}">${l}</span></div>`).join('')}</div></div></div>
  ${htmlEstadoFreg(D)}
  <div class="sgrid">${D.dims.map(([t, l]) => `<div class="card"><div class="ch">${ic(/hor[aá]rio/i.test(t) ? 'clock' : /utilizador/i.test(t) ? 'user' : 'chart')}${t}</div><div class="cb">${bars(l)}</div></div>`).join('')}</div>`;
  $$('[data-sb]').forEach(b => b.onclick = () => { if (ST.base === b.dataset.sb) return; ST.base = b.dataset.sb; VIEWS.estatisticas(); });
  $('#stAno').onchange = e => { ST.ano = e.target.value; ST.mes = ''; VIEWS.estatisticas(); };
  $('#stMes').onchange = e => { ST.mes = e.target.value; VIEWS.estatisticas(); };
  const E = r => estadoDe(r);
  $('#stExp').onclick = () => download(`remocoes_estatisticas_${ST.periodo}${D.base === 'registo' ? '_registo' : ''}.csv`, csvEstatisticas(D), 'text/csv;charset=utf-8');
  $('#stPdf').onclick = () => download(`remocoes_estatisticas_${ST.periodo}${D.base === 'registo' ? '_registo' : ''}.pdf`, new Blob([pdfEstatisticas(D)], {type: 'application/pdf'}));
};
/* CSV das estatísticas: uma secção por tabela da página (serviço noutro mês na data de registo, taxa de ocupação, estado, freguesias, horários),
   separadas por uma linha em branco; «;» como separador para abrir diretamente no Excel */
function csvEstatisticas(D) {
  const q = v => { const t = String(v ?? ''); return /[;"\n\r]/.test(t) ? '"' + t.replace(/"/g, '""') + '"' : t; };
  const pc = (v, t) => t ? Math.round(v / t * 100) + '%' : '';
  const e = D.estado || {}, freg = D.freg || [], tot = freg.reduce((a, x) => a + x.t, 0);
  /* taxa de ocupação: sempre pela data do serviço do período; na base «data de registo» junta-se «Serviço noutro mês» */
  const taxa = D.ocupacao || (D.kpis || []).find(([l]) => /OCUPA/i.test(l));
  const noutro = D.base === 'registo' ? (D.kpis || []).find(([l]) => /NOUTRO/i.test(l)) : null;
  const horarios = (D.dims || []).find(([t]) => /hor[aá]rio/i.test(t))?.[1] || [];
  const secoes = [
    [['Estatísticas · Remoções a Pedido'], ['Período', D.lbl || ''], ['Com base na', baseTxt(D.base)], ['Gerado em', fmtDT(nowStr())]],
    ...(noutro ? [[['Serviço noutro mês'], ['Pedidos', noutro[1]], ['Detalhe', noutro[2]]]] : []),
    ...(taxa ? [[[D.base === 'registo' ? 'Taxa de ocupação (data do serviço)' : 'Taxa de ocupação'], ['Taxa', taxa[1]], ['Detalhe', taxa[2]]]] : []),
    [['Estado dos pedidos', 'Pedidos', '%'],
      ['Pedidos submetidos', e.total ?? '', e.total ? '100%' : ''],
      ['Agendados', e.ag ?? '', pc(e.ag, e.total)], ...(e.agDet || []).map(([l, v]) => ['  ' + l, v, pc(v, e.total)]),
      ['Cancelados', e.can ?? '', pc(e.can, e.total)], ...(e.canDet || []).map(([l, v]) => ['  ' + l, v, pc(v, e.total)])],
    [['Pedidos por freguesia', 'Agendados', 'Cancelados', 'Total', '%'],
      ...freg.map(x => [x.f, x.ag, x.can, x.t, pc(x.t, tot)]),
      ['Total de pedidos', freg.reduce((a, x) => a + x.ag, 0), freg.reduce((a, x) => a + x.can, 0), tot, tot ? '100%' : '']],
    [['Por horário', 'Pedidos'], ...horarios.map(([h, v]) => [h, v])],
  ];
  return '\ufeff' + secoes.map(linhas => linhas.map(l => l.map(q).join(';')).join('\r\n')).join('\r\n\r\n') + '\r\n';
}
/* cartões «Estado dos pedidos» e «Pedidos por freguesia» */
function htmlEstadoFreg(D) {
  const e = D.estado, pc = (v, t) => t ? Math.round(v / t * 100) + '%' : '—';
  const seg = (v, cls, tip = '') => v ? `<i class="${cls}" style="flex:${v}"${tip ? ` title="${esc(tip)}"` : ''}></i>` : '';
  const fmax = Math.max(...D.freg.map(x => x.t), 1), tot = D.freg.reduce((a, x) => a + x.t, 0);
  const tAg = D.freg.reduce((a, x) => a + x.ag, 0), tCan = D.freg.reduce((a, x) => a + x.can, 0);
  const num = v => v ? v : '<span class="zero">0</span>';
  return `<div class="stgrid">
    <div class="card"><div class="ch">${ic('chart')}Estado dos pedidos</div><div class="cb">
      <div class="sthero"><span class="l">PEDIDOS SUBMETIDOS</span><span class="v">${e.total}</span></div>
      ${e.total ? `<div class="st100">${seg(e.ag, 's-ag', `Agendados: ${e.ag} (${pc(e.ag, e.total)})`)}${seg(e.can, 's-can', `Cancelados: ${e.can} (${pc(e.can, e.total)})`)}</div>` : ''}
      <div class="leg"><span><i class="sw s-ag"></i>Agendados <b>${pc(e.ag, e.total)}</b></span><span><i class="sw s-can"></i>Cancelados <b>${pc(e.can, e.total)}</b></span></div>
      <table class="stl">
        <tr class="m"><td><i class="sw s-ag"></i>Agendados</td><td class="n">${e.ag}</td><td class="p">${pc(e.ag, e.total)}</td></tr>
        ${e.agDet.map(([l, v]) => `<tr class="sub"><td>${esc(l)}</td><td class="n">${v}</td><td class="p">${pc(v, e.total)}</td></tr>`).join('')}
        <tr class="m"><td><i class="sw s-can"></i>Cancelados</td><td class="n">${e.can}</td><td class="p">${pc(e.can, e.total)}</td></tr>
        ${e.canDet.map(([l, v]) => `<tr class="sub"><td>${esc(l)}</td><td class="n">${v}</td><td class="p">${pc(v, e.total)}</td></tr>`).join('')}
      </table>
      <div class="hint mt8">«Agendados» inclui todos os pedidos não cancelados (realizados, não realizados e por realizar).</div>
    </div></div>
    <div class="card"><div class="ch">${ic('map')}Pedidos por freguesia<span class="sp"></span><span class="leg"><span><i class="sw s-ag"></i>Agendados</span><span><i class="sw s-can"></i>Cancelados</span></span></div><div class="cb">
      <div class="tw"><table class="ftab"><thead><tr><th>Freguesia</th><th>Agendados</th><th>Cancelados</th><th>Total</th><th>%</th><th class="bh">Distribuição</th></tr></thead>
      <tbody>${D.freg.map(x => `<tr><td>${esc(x.f)}</td><td>${num(x.ag)}</td><td>${num(x.can)}</td><td class="tot">${num(x.t)}</td><td class="pc">${pc(x.t, tot)}</td>
        <td><div class="fbar" style="width:${(x.t / fmax * 100).toFixed(1)}%" title="${esc(`${x.f}: ${x.ag} agendado(s), ${x.can} cancelado(s) · total ${x.t}`)}">${seg(x.ag, 's-ag')}${seg(x.can, 's-can')}</div></td></tr>`).join('')}</tbody>
      <tfoot><tr><td>Total de pedidos</td><td>${tAg}</td><td>${tCan}</td><td>${tot}</td><td>${tot ? '100%' : '—'}</td><td></td></tr></tfoot></table></div>
    </div></div></div>`;
}
/* relatório de estatísticas em PDF (A4 vertical) */
function pdfEstatisticas(D) {
  const W = 595, H = 842, M = 36; const navy = '0.086 0.141 0.239', teal = '0.169 0.424 0.69', tealOn = '0.114 0.31 0.525', grey = '0.4 0.45 0.52', line = '0.87 0.89 0.92';
  const paginas = []; let c = '', y = 0;
  const novaPag = () => { if (c) paginas.push(c); c = ''; y = H - M;
    const lw = 96, lh = lw * LOGO_JPG.h / LOGO_JPG.w; c += `q ${pf(lw)} 0 0 ${pf(lh)} ${M} ${pf(y - lh)} cm /Im1 Do Q\n`;
    const t = 'Remoções a Pedido · Estatísticas'; c += pdfT(W - M - pdfLarg(t, 14, true), y - 14, t, 14, true, navy);
    const sb = `${D.lbl} · com base na ${baseTxt(D.base)}`; c += pdfT(W - M - pdfLarg(sb, 9), y - 28, sb, 9, false, grey);
    y -= lh + 14; c += `${line} RG 0.6 w ${M} ${pf(y)} m ${W - M} ${pf(y)} l S\n`; y -= 18; };
  novaPag();
  /* indicadores */
  const kw = (W - 2 * M - 4 * 8) / 5;
  D.kpis.forEach(([l, v, sub], i) => {
    const x = M + i * (kw + 8);
    c += `0.973 0.976 0.984 rg ${line} RG 0.6 w ${pf(x)} ${pf(y - 62)} ${pf(kw)} 62 re B\n`;
    c += pdfT(x + 8, y - 14, pdfCorta(l, kw - 16, 6.5, true), 6.5, true, grey);
    c += pdfT(x + 8, y - 36, String(v), 18, true, navy);
    pdfWrap(sub, kw - 16, 6.5, false).slice(0, 2).forEach((t, j) => { c += pdfT(x + 8, y - 48 - j * 8, t, 6.5, false, grey); });
  });
  y -= 82;
  /* evolução mensal */
  c += pdfT(M, y, D.evolTit, 10, true, navy); y -= 14;
  const ch = 110, cw = (W - 2 * M) / D.evol.length, emax = Math.max(...D.evol.map(e => e[1]), 1);
  D.evol.forEach(([l, v, on], i) => {
    const x = M + i * cw, bh = v / emax * (ch - 24), bw = Math.min(26, cw - 8), bx = x + (cw - bw) / 2;
    c += `${on ? tealOn : teal} rg ${pf(bx)} ${pf(y - ch + 14)} ${pf(bw)} ${pf(Math.max(bh, 1))} re f\n`;
    if (v) c += pdfT(x + (cw - pdfLarg(String(v), 7, true)) / 2, y - ch + 18 + bh, String(v), 7, true, navy);
    c += pdfT(x + (cw - pdfLarg(l, 6.5)) / 2, y - ch + 4, l, 6.5, false, grey);
  });
  y -= ch + 16;
  /* estado dos pedidos (esquerda) e pedidos por freguesia (direita) */
  {
    const AG = '0.169 0.424 0.69', CAN = '0.784 0.439 0.165', txt = '0.11 0.15 0.2';
    const e = D.estado, pcs = (v, t) => t ? Math.round(v / t * 100) + '%' : '—';
    const cw2 = (W - 2 * M - 18) / 2, xL = M, xR = M + cw2 + 18, lh = 13;
    const hEst = 16 + 22 + 16 + (2 + e.agDet.length + e.canDet.length) * lh, hFr = 16 + 14 + (D.freg.length + 1) * lh + 4;
    if (y - Math.max(hEst, hFr) < M + 20) novaPag();
    let yy = y;
    c += pdfT(xL, yy, 'Estado dos pedidos', 10, true, navy); yy -= 18;
    c += pdfT(xL, yy - 4, 'Pedidos submetidos', 8, true, grey); c += pdfT(xL + cw2 - pdfLarg(String(e.total), 16, true), yy - 6, String(e.total), 16, true, navy); yy -= 16;
    if (e.total) { const wA = (cw2 - (e.can && e.ag ? 2 : 0)) * e.ag / e.total; if (e.ag) c += `${AG} rg ${pf(xL)} ${pf(yy - 8)} ${pf(wA)} 7 re f\n`; if (e.can) c += `${CAN} rg ${pf(xL + wA + (e.ag ? 2 : 0))} ${pf(yy - 8)} ${pf(cw2 - wA - (e.ag ? 2 : 0))} 7 re f\n`; }
    yy -= 18;
    const linha = (l, v, forte, cor) => {
      const x0 = forte ? xL : xL + 12;
      if (cor) c += `${cor} rg ${pf(x0)} ${pf(yy - 8)} 6 6 re f\n`;
      c += pdfT(x0 + (cor ? 10 : 0), yy - 8, l, 7.5, forte, forte ? txt : grey);
      c += pdfT(xL + cw2 - 30 - pdfLarg(String(v), 7.5, true), yy - 8, String(v), 7.5, true, navy);
      c += pdfT(xL + cw2 - pdfLarg(pcs(v, e.total), 7.5), yy - 8, pcs(v, e.total), 7.5, false, grey);
      c += `${line} RG 0.4 w ${pf(xL)} ${pf(yy - 11.5)} m ${pf(xL + cw2)} ${pf(yy - 11.5)} l S\n`; yy -= lh;
    };
    linha('Agendados', e.ag, true, AG); e.agDet.forEach(([l, v]) => linha(l, v, false));
    linha('Cancelados', e.can, true, CAN); e.canDet.forEach(([l, v]) => linha(l, v, false));
    /* freguesias */
    yy = y; c += pdfT(xR, yy, 'Pedidos por freguesia', 10, true, navy);
    c += `${AG} rg ${pf(xR + cw2 - 108)} ${pf(yy)} 6 6 re f\n` + pdfT(xR + cw2 - 99, yy, 'Agendados', 7, false, grey) + `${CAN} rg ${pf(xR + cw2 - 50)} ${pf(yy)} 6 6 re f\n` + pdfT(xR + cw2 - 41, yy, 'Cancelados', 7, false, grey);
    yy -= 16;
    const cNome = 92, cNum = 24, xb = xR + cNome + 4 * cNum + 6, bw = xR + cw2 - xb;
    const cab = ['Freguesia', 'Ag.', 'Canc.', 'Total', '%'];
    cab.forEach((t, i) => { const x = i ? xR + cNome + i * cNum - pdfLarg(t, 6.5, true) : xR; c += pdfT(x, yy, t, 6.5, true, grey); });
    yy -= 4; c += `${line} RG 0.6 w ${pf(xR)} ${pf(yy)} m ${pf(xR + cw2)} ${pf(yy)} l S\n`; yy -= 2;
    const fmax = Math.max(...D.freg.map(x => x.t), 1), tot = D.freg.reduce((a, x) => a + x.t, 0);
    const lin = (nome, vals, bold, fx) => {
      if (fx) c += `0.996 0.953 0.812 rg ${pf(xR)} ${pf(yy - lh + 2)} ${pf(cw2)} ${lh} re f\n`;
      c += pdfT(xR, yy - 8.5, pdfCorta(nome, cNome - 4, 7.2, bold), 7.2, bold, txt);
      vals.forEach((v, i) => { const t = String(v); c += pdfT(xR + cNome + (i + 1) * cNum - pdfLarg(t, 7.2, bold || i === 2), yy - 8.5, t, 7.2, bold || i === 2, i === 3 ? grey : navy); });
    };
    D.freg.forEach(x => {
      lin(x.f, [x.ag, x.can, x.t, pcs(x.t, tot)], false);
      const w = x.t / fmax * bw, wa = x.t ? w * x.ag / x.t : 0, gap = x.ag && x.can ? 1.5 : 0;
      if (x.ag) c += `${AG} rg ${pf(xb)} ${pf(yy - 9)} ${pf(Math.max(wa - gap / 2, 1))} 6 re f\n`;
      if (x.can) c += `${CAN} rg ${pf(xb + wa + gap / 2)} ${pf(yy - 9)} ${pf(Math.max(w - wa - gap / 2, 1))} 6 re f\n`;
      c += `${line} RG 0.4 w ${pf(xR)} ${pf(yy - lh + 2)} m ${pf(xR + cw2)} ${pf(yy - lh + 2)} l S\n`; yy -= lh;
    });
    lin('Total de pedidos', [D.freg.reduce((a, x) => a + x.ag, 0), D.freg.reduce((a, x) => a + x.can, 0), tot, tot ? '100%' : '—'], true, true);
    y -= Math.max(hEst, hFr) + 16;
  }
  /* dimensões em duas colunas */
  const colW = (W - 2 * M - 18) / 2; const lh = 13;
  const altura = l => 20 + Math.max(1, l.length) * lh + 10;
  for (let i = 0; i < D.dims.length; i += 2) {
    const par = D.dims.slice(i, i + 2); const hh = Math.max(...par.map(([, l]) => altura(l)));
    if (y - hh < M + 20) novaPag();
    par.forEach(([t, l], j) => {
      const x = M + j * (colW + 18); let yy = y;
      c += pdfT(x, yy, t, 10, true, navy); yy -= 16;
      if (!l.length) { c += pdfT(x, yy - 4, 'Sem dados.', 8, false, grey); return; }
      const mx = Math.max(...l.map(e => e[1]), 1); const lblW = colW * 0.42, barW = colW - lblW - 34;
      l.forEach(([k, v]) => {
        c += pdfT(x, yy - 8, pdfCorta(k, lblW - 6, 7.5, false), 7.5, false, '0.11 0.15 0.2');
        c += `0.925 0.937 0.953 rg ${pf(x + lblW)} ${pf(yy - 9)} ${pf(barW)} 7 re f\n${teal} rg ${pf(x + lblW)} ${pf(yy - 9)} ${pf(Math.max(1, v / mx * barW))} 7 re f\n`;
        c += pdfT(x + colW - pdfLarg(String(v), 7.5, true), yy - 8, String(v), 7.5, true, navy);
        yy -= lh;
      });
    });
    y -= hh;
  }
  paginas.push(c);
  return pdfMontar(paginas.map((p, i) => p + pdfT(M, M - 14, `CIGMA · Câmara Municipal do Funchal · Gerado em ${fmtDT(nowStr())} por ${Session.login || '—'}`, 7, false, grey) + pdfT(W - M - pdfLarg(`Página ${i + 1} de ${paginas.length}`, 7), M - 14, `Página ${i + 1} de ${paginas.length}`, 7, false, grey)), W, H, LOGO_JPG);
}
