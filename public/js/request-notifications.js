'use strict';

const CigmaNotifications = {
  async offer(key, event = 'information', smsOnly = false) {
    try {
      /* SMS desativado em Dados e configuração › Integrações: não é possível enviar SMS em nenhuma situação */
      const smsAtivo = !!(typeof DB !== 'undefined' && DB.d?.config?.smsAtivo);
      if (smsOnly && !smsAtivo) { toast('O envio de SMS está desativado.', 'warn'); return; }
      const preview = (await Api.get('/agenda/' + encodeURIComponent(key) + '/notifications/preview', {event})).data;
      if (!smsAtivo) preview.types = preview.types.filter(type => type.code !== 'sms');
      if (smsOnly && !preview.types.some(type => type.code === 'sms')) { toast('O envio de SMS não está disponível.', 'warn'); return; }
      const idempotencyKey = crypto.randomUUID();
      const templates = preview.sms_templates || [];
      let selectedTemplate = templates.find(t => t.id === preview.sms_template_id) || null;
      const m = modal({title: (smsOnly ? 'Enviar SMS · ' : 'Notificar entidade · ') + esc(preview.request_code), body: `
        ${smsOnly ? '' : `<p>O pedido está guardado. A notificação é opcional e está desativada por defeito.</p>
        <label class="chk"><input type="checkbox" id="notifyEnabled">Notificar a entidade</label>`}
        <div id="notifyFields" ${smsOnly ? '' : 'hidden'}>
          ${smsOnly ? '' : `<div class="f mt12"><label for="notifyType">Canal</label><select class="in" id="notifyType">${preview.types.map(type => `<option value="${esc(type.code)}" ${type.code === 'telefone' ? 'selected' : ''}>${esc(type.name)}</option>`).join('')}</select></div>`}
          <div class="f mt12" id="notifyTemplateField"><label for="notifyTemplate">Modelo SMS</label><select class="in" id="notifyTemplate"><option value="">Texto livre</option>${templates.map(t => `<option value="${t.id}" ${selectedTemplate?.id === t.id ? 'selected' : ''}>${esc(t.name)}</option>`).join('')}</select></div>
          <div class="f mt12"><label for="notifyRecipient">Número de telefone</label><input class="in" id="notifyRecipient" type="tel" inputmode="tel" maxlength="40" value="${esc(preview.recipient || '')}"></div>
          ${smsOnly ? '' : '<p class="hint" id="notifyExplanation"></p>'}
          <div class="f"><label for="notifyBody">${smsOnly ? 'Mensagem' : 'Mensagem / registo do contacto'}</label><textarea class="in" id="notifyBody" rows="5" maxlength="${smsOnly ? 335 : 765}">${esc(preview.body)}</textarea><span class="hint" id="notifyLength"></span></div>
          ${smsOnly ? '' : '<div class="al warn">Confirme o contacto e o texto antes de continuar. A informação ficará no histórico deste pedido.</div>'}
        </div>`, actions: [
          {label: smsOnly ? 'Cancelar' : 'Fechar sem notificar'},
          {label: 'Concluir', cls: 'pri', onClick: async close => {
            if (!smsOnly && !$('#notifyEnabled', m.ov).checked) { close(); return; }
            const type = smsOnly ? 'sms' : $('#notifyType', m.ov).value;
            if (type === 'email') { close(); await CigmaEmails.offer(key, event); return; }
            const body = $('#notifyBody', m.ov).value.trim();
            const recipient = $('#notifyRecipient', m.ov).value.trim();
            if (type === 'sms' && !recipient) { toast('Indique o número de telefone do destinatário.', 'warn'); return; }
            if (!body) { toast('Escreva o texto da notificação.', 'warn'); return; }
            if (type === 'sms' && body.length > 335) { toast('O SMS não pode exceder 335 unidades de texto Unicode (cinco segmentos).', 'warn'); return; }
            const result = await Api.post('/agenda/' + encodeURIComponent(key) + '/notifications', {
              enabled: true, idempotency_key: idempotencyKey, type, event: type === 'sms' && selectedTemplate ? selectedTemplate.event_type : event, body,
              ...(type === 'sms' && selectedTemplate ? {sms_template_id: selectedTemplate.id, sms_template_version: selectedTemplate.row_version} : {}),
              ...(type === 'sms' || recipient ? {recipient} : {}),
              appointment_version: preview.appointment_version, request_version: preview.request_version,
            });
            close();
            toast(type === 'sms' ? 'SMS registado: ' + result.data.status_label + '.' : 'Notificação manual registada como Notificado.');
            const box = document.getElementById('requestNotifications');
            if (box) this.history(key, box);
          }},
        ]});
      const update = () => {
        const enabled = smsOnly || $('#notifyEnabled', m.ov).checked;
        const sms = smsOnly || $('#notifyType', m.ov).value === 'sms';
        const email = !smsOnly && $('#notifyType', m.ov).value === 'email';
        $('#notifyRecipient', m.ov).parentElement.hidden = email;
        $('#notifyBody', m.ov).parentElement.hidden = email;
        $('#notifyFields', m.ov).hidden = !enabled;
        $('#notifyTemplateField', m.ov).hidden = !sms;
        if (!smsOnly) $('#notifyExplanation', m.ov).textContent = email ? 'Será aberto o editor de email para confirmar o destinatário e preparar a mensagem.' : sms
          ? 'Será enviado um SMS para o contacto apresentado. A entrega será acompanhada na API SMS.'
          : 'O utilizador é responsável por efetuar o contacto. Ao confirmar, a notificação manual fica concluída.';
        $('#notifyLength', m.ov).textContent = sms
          ? `${$('#notifyBody', m.ov).value.length} / 335${smsOnly ? '' : ' unidades de texto Unicode (máximo de cinco SMS)'}`
          : `${$('#notifyBody', m.ov).value.length} / 765 caracteres`;
        const submit = $('.mf', m.ov).lastElementChild;
        submit.textContent = !enabled ? 'Concluir sem notificar' : email ? 'Preparar email' : sms ? 'Enviar SMS' : 'Registar notificação manual';
      };
      if (!smsOnly) {
        $('#notifyEnabled', m.ov).onchange = update;
        $('#notifyType', m.ov).onchange = update;
      }
      $('#notifyTemplate', m.ov).onchange = () => {
        selectedTemplate = templates.find(t => t.id === Number($('#notifyTemplate', m.ov).value)) || null;
        if (selectedTemplate) $('#notifyBody', m.ov).value = selectedTemplate.body;
        update();
      };
      $('#notifyBody', m.ov).oninput = update;
      update();
    } catch (error) {
      toast('O pedido permanece guardado. Não foi possível preparar a notificação: ' + esc(error.message), 'err', 10000);
    }
  },

  async history(key, box, page = 1) {
    box._notificationRequest = (box._notificationRequest || 0) + 1;
    const request = box._notificationRequest;
    clearTimeout(box._notificationTimer);
    try {
      const result = await Api.get('/agenda/' + encodeURIComponent(key) + '/notifications', {page});
      if (!box.isConnected || box._notificationRequest !== request) return;
      box.innerHTML = result.data.length ? result.data.map(n => `
        <div style="border-bottom:1px solid var(--line,#ddd);padding:12px 0">
          <div><b>${esc(n.type.name)}</b> · <strong>${esc(n.status_label)}</strong></div>
          <div class="hint">${esc(n.recipient || 'Contacto manual')}${n.identification_number ? ' · NIF: ' + esc(n.identification_number) : ''} · ${esc(n.creator?.name || '')} · ${esc(fmtDTs(n.created_at))}</div>
          ${n.type.code === 'email' ? `<p><strong>${esc(n.subject || '')}</strong></p><details><summary>Ver email enviado</summary><iframe title="Email enviado" sandbox="" referrerpolicy="no-referrer" srcdoc="${esc(n.body)}" style="width:100%;height:360px;border:1px solid var(--line,#ddd)"></iframe></details><p class="hint">Notificado: mensagem aceite pelo servidor de email. A entrega e leitura não são confirmadas.</p>` : `<p style="white-space:pre-wrap">${esc(n.body)}</p>`}
          ${n.type.code === 'email' && n.mail_recipient && n.mail_recipient !== n.recipient ? `<div class="al warn">Envio de teste para ${esc(n.mail_recipient)}. Destinatário original: ${esc(n.recipient)}.</div>` : ''}
          ${n.last_error ? `<div class="al warn">${esc(n.last_error)}</div>` : ''}
          ${n.sms_state_id ? `<small class="muted">Estado original SMS: ${esc(n.sms_state_id)} · Mensagem ${esc(n.sms_message_id)}</small>` : ''}
          ${n.delivery_events?.length ? `<details><summary>Histórico de estados</summary>${n.delivery_events.map(e => `<div class="hint">${esc(fmtDTs(e.received_at))} · Estado SMS ${esc(e.sms_state_id)}</div>`).join('')}</details>` : ''}
        </div>`).join('') : '<p class="muted">Sem notificações. Guardar alterações não notifica automaticamente.</p>';
      if (result.last_page > 1) {
        box.insertAdjacentHTML('beforeend', `<div class="row mt12"><button class="btn sm" data-notification-page="${page - 1}" ${page <= 1 ? 'disabled' : ''}>Anterior</button><span>${page} / ${result.last_page}</span><button class="btn sm" data-notification-page="${page + 1}" ${page >= result.last_page ? 'disabled' : ''}>Seguinte</button></div>`);
        $$('[data-notification-page]', box).forEach(button => button.onclick = () => this.history(key, box, Number(button.dataset.notificationPage)));
      }
      if (result.data.some(n => ['waiting', 'pending'].includes(n.status))) {
        box._notificationTimer = setTimeout(() => { if (box.isConnected) this.history(key, box, page); }, 10000);
      }
    } catch (error) {
      if (box.isConnected && box._notificationRequest === request) box.textContent = 'Não foi possível carregar as notificações: ' + error.message;
    }
  },
};

const CigmaSmsSynchronization = {
  async load(box, activate = false) {
    if (!box || !box.isConnected) return;
    box.innerHTML = '<p class="hint" role="status">A verificar a sincronização SMS…</p>';
    try {
      const result = activate ? await Api.post('/app/sms/subscription', {}) : await Api.get('/app/sms/subscription');
      if (!box.isConnected) return;
      const state = result.data;
      box.innerHTML = `<p><b>Sincronização: ${state.active ? 'Ativa' : 'Inativa'}</b></p>
        <dl><dt>Aplicação SMS</dt><dd>${esc(state.expected.app_id)}</dd>
        <dt>Webhook esperado</dt><dd style="overflow-wrap:anywhere">${esc(state.expected.endpoint)}</dd>
        <dt>Webhook registado</dt><dd style="overflow-wrap:anywhere">${esc(state.subscription?.endpoint || 'Não registado')}</dd>
        <dt>Subscrição</dt><dd>${state.subscription ? `${esc(state.subscription.id)} · ${esc(state.subscription.name)} · ${state.subscription.state_id === 1 ? 'Ativa' : 'Inativa'}` : 'Não existe'}</dd>
        <dt>Eventos</dt><dd>${esc(state.expected.type)}</dd></dl>
        ${state.issues.length ? `<div class="al warn">${state.issues.map(esc).join('<br>')}</div>` : '<p class="hint">Endereço, autenticação e estado da subscrição confirmados na API SMS.</p>'}
        <p class="hint">O endereço e a autenticação esperados são definidos no servidor (SMS_WEBHOOK_URL e SMS_WEBHOOK_TOKEN). Os segredos não são apresentados nesta página. Esta verificação confirma o registo; a receção dos estados depende da ligação entre os servidores.</p>
        <div class="row"><button class="btn" data-sms-check>Verificar</button>${state.active ? '' : `<button class="btn pri" data-sms-activate>${state.subscription ? 'Corrigir e ativar' : 'Ativar'}</button>`}</div>`;
      const button = $('[data-sms-activate]', box);
      if (button) button.onclick = () => this.load(box, true);
    } catch (error) {
      if (!box.isConnected) return;
      box.innerHTML = `<p role="status"><b>Sincronização: Indisponível</b></p><p class="al warn">${esc(error.message)}</p><button class="btn" data-sms-check>Tentar novamente</button>`;
    }
    $('[data-sms-check]', box).onclick = () => this.load(box);
  },
};

VIEWS.pedidos = async function () {
  const params = UI.params || {};
  const page = Number(params.page || 1);
  const statuses = {waiting: 'Aguarda envio', pending: 'Pendente', notified: 'Notificado', failed: 'Falhou', none: 'Sem notificações'};
  const appointmentStatuses = {confirmed: 'Agendado', completed: 'Realizado', not_completed: 'Não realizado', cancelled: 'Cancelado'};
  const options = (values, selected) => Object.entries(values).map(([value, label]) => `<option value="${esc(value)}" ${value === selected ? 'selected' : ''}>${esc(label)}</option>`).join('');
  $('#view').innerHTML = `<div class="phead"><h1>Pedidos</h1></div>
    <div class="card"><div class="cb"><form id="requestsFilters" class="fg">
      <div class="f full"><label>Pesquisar por código, nome, NIF ou telefone</label><input class="in" name="q" value="${esc(params.q || '')}"></div>
      <div class="f"><label>Estado do pedido</label><select class="in" name="estado"><option value="">Todos</option>${options(appointmentStatuses, params.estado)}</select></div>
      <div class="f"><label>Última notificação</label><select class="in" name="notificacao"><option value="">Todas</option>${options(statuses, params.notificacao)}</select></div>
      <div class="f"><label>Canal da última notificação</label><select class="in" name="canal"><option value="">Todos</option><option value="1" ${params.canal === '1' ? 'selected' : ''}>Manual / telefone</option><option value="2" ${params.canal === '2' ? 'selected' : ''}>Email</option><option value="3" ${params.canal === '3' ? 'selected' : ''}>SMS</option></select></div>
      <div class="f"><label>Recolha desde</label><input class="in" type="date" name="desde" value="${esc(params.desde || '')}"></div>
      <div class="f"><label>Recolha até</label><input class="in" type="date" name="ate" value="${esc(params.ate || '')}"></div>
      <div class="row full requests-actions"><button class="btn" type="button" id="requestsClear">Limpar filtros</button><button class="btn pri" type="submit">Pesquisar</button></div>
    </form></div></div><div class="card mt12"><div class="cb" id="requestsResults">A carregar pedidos…</div></div>`;
  $('#requestsFilters').onsubmit = event => { event.preventDefault(); go('pedidos', Object.fromEntries(new FormData(event.currentTarget))); };
  $('#requestsClear').onclick = () => go('pedidos');
  const box = $('#requestsResults');
  const filters = [];
  if (params.estado) filters.push({field: 'appointments.status', operator: '=', value: params.estado});
  if (params.notificacao && params.notificacao !== 'none') filters.push({field: 'latestNotification.status', operator: '=', value: params.notificacao});
  if (params.canal) filters.push({field: 'latestNotification.notification_type_id', operator: '=', value: Number(params.canal)});
  if (params.desde) filters.push({field: 'appointments.service_date', operator: '>=', value: params.desde});
  if (params.ate) filters.push({field: 'appointments.service_date', operator: '<=', value: params.ate});
  try {
    const result = await Api.post('/pedidos/search?page=' + page + '&limit=15', {
      search: {value: params.q || ''}, filters, sort: [{field: 'id', direction: 'desc'}],
      ...(params.notificacao === 'none' ? {scopes: [{name: 'withoutNotifications'}]} : {}),
    });
    if (!box.isConnected) return;
    box.innerHTML = `<p class="hint" role="status">${Number(result.meta.total)} pedido(s) · ${result.data.length ? `${Number(result.meta.from)}–${Number(result.meta.to)}` : '0'} apresentados</p>
      <div class="request-cards">${result.data.map(r => {
      const appointment = r.appointments?.[0];
      const n = r.latest_notification;
      return `<article class="card request-card" aria-label="Pedido ${esc(r.request_code)}">
        <div class="ch">${ic('notepad')} ${esc(r.request_code)}</div>
        <div class="cb"><h2 class="request-applicant">${esc(r.applicant_name)}</h2>
          <div class="hint">NIF: ${esc(r.nif || '—')} · Telefone: ${esc(r.phone || '—')}</div>
          <div class="request-section"><b>Agendamento(s)</b><div>${(r.appointments || []).map(a => `${esc(fmtY(a.service_date))} ${esc(String(a.starts_at || '').slice(0, 5))} · ${esc(appointmentStatuses[a.status] || a.status)}`).join('<br>') || 'Sem agendamento ativo'}</div></div>
          <div class="request-section"><b>Última notificação</b><div>${n ? `${esc(n.status_label)}<div class="hint">${esc(n.type?.name || '')} · ${esc(fmtDTs(n.created_at))}</div>` : 'Sem notificações'}</div></div>
          ${appointment ? `<a class="btn sm" href="${esc(pageUrl('reg', {id: appointment.public_id}))}">Abrir pedido</a>` : ''}
        </div></article>`;
    }).join('') || '<p>Nenhum pedido encontrado.</p>'}</div>
      <nav class="row mt12 requests-pagination" aria-label="Paginação dos pedidos"><button class="btn" id="requestsPrevious" ${page <= 1 ? 'disabled' : ''}>Anterior</button><span>Página ${page} de ${Number(result.meta.last_page)}</span><button class="btn" id="requestsNext" ${page >= result.meta.last_page ? 'disabled' : ''}>Seguinte</button></nav>`;
    $('#requestsPrevious', box).onclick = () => go('pedidos', {...params, page: page - 1});
    $('#requestsNext', box).onclick = () => go('pedidos', {...params, page: page + 1});
  } catch (error) {
    if (box.isConnected) box.textContent = 'Não foi possível carregar os pedidos: ' + error.message;
  }
};
