'use strict';

const CigmaTemplateManager = {
  events: {confirmed: 'Confirmação', rescheduled: 'Reagendamento', cancelled: 'Cancelamento', not_completed: 'Não realizado', information: 'Informação'},

  async settings(box, channel) {
    if (!box) return;
    const email = channel === 'email';
    const endpoint = '/app/' + channel + '-templates';
    try {
      const result = await Api.get(endpoint);
      if (!box.isConnected) return;
      const templates = result.data;
      let active = templates[0] || null, dirty = false, busy = false;
      const discard = async () => !dirty || await confirmDlg('Descartar as alterações por guardar?', {ok: 'Descartar alterações'});
      const blank = () => ({id: null, name: '', event_type: 'information', subject: '', body: '', row_version: 1});
      const render = () => {
        box.innerHTML = `<p>Crie modelos por tipo de notificação. Eliminar um modelo não altera mensagens já enviadas.</p>
          <div class="row"><button class="btn" id="templateNew">Novo modelo</button>${email ? '<a class="btn" href="' + Api.webUrl('/horizon') + '" target="_blank" rel="noopener">Fila de emails · Horizon</a>' : ''}</div>
          ${templates.length ? `<div class="f mt12"><label for="templateSelect">Modelos guardados</label><select class="in" id="templateSelect">${!active?.id ? '<option value="">Novo modelo</option>' : ''}${templates.map(t => `<option value="${t.id}" ${active?.id === t.id ? 'selected' : ''}>${esc(t.name)} · ${esc(this.events[t.event_type] || t.event_type)}</option>`).join('')}</select></div>` : '<p class="hint">Sem modelos. Utilize “Novo modelo” para criar um.</p>'}
          ${active ? `<div class="fg mt12"><div class="f"><label for="templateName">Nome do modelo</label><input class="in" id="templateName" maxlength="100" value="${esc(active.name)}"></div><div class="f"><label for="templateEvent">Tipo de notificação</label><select class="in" id="templateEvent">${Object.entries(this.events).map(([code, name]) => `<option value="${code}" ${active.event_type === code ? 'selected' : ''}>${name}</option>`).join('')}</select></div></div>
          ${email ? `<div class="f mt12"><label for="templateSignature">Assinatura</label><select class="in" id="templateSignature"><option value="">Usar assinatura predefinida</option>${(result.signatures || []).map(signature => `<option value="${signature.id}" ${Number(active.email_signature_id) === signature.id ? 'selected' : ''}>${esc(signature.name)}</option>`).join('')}</select></div>` : ''}
          ${email ? CigmaEmails.editor(active.subject, active.body, result.markers) : `<div class="f mt12"><label for="smsTemplateBody">Mensagem SMS</label><textarea class="in" id="smsTemplateBody" rows="6" maxlength="335">${esc(active.body)}</textarea><p class="hint" id="smsTemplateCount"></p><div class="row"><label for="smsTemplateMarker">Inserir variável dinâmica</label><select class="in" id="smsTemplateMarker" style="width:auto"><option value="">Escolher…</option>${result.markers.map(m => `<option value="${m}">{{ ${m} }}</option>`).join('')}</select></div><p class="hint">Texto simples, sem HTML. As variáveis dinâmicas são preenchidas ao preparar a mensagem. O SMS final não pode exceder 335 unidades UTF-16.</p></div>`}
          <div class="row mt12"><button class="btn pri" id="templateSave">Guardar modelo</button>${email && active.id ? '<button class="btn" id="templateTest">Testar envio</button>' : ''}${active.id ? '<button class="btn dan" id="templateDelete">Eliminar modelo</button>' : ''}</div><p class="hint" id="templateSaved" role="status"></p>` : ''}`;
        $('#templateNew', box).onclick = async () => { if (busy || !await discard()) return; active = blank(); dirty = false; render(); };
        const select = $('#templateSelect', box);
        if (select) select.onchange = async () => {
          if (busy) { select.value = String(active?.id || ''); return; }
          if (!await discard()) { select.value = String(active?.id || ''); return; }
          active = templates.find(t => t.id === Number(select.value)) || active; dirty = false; render();
        };
        if (!active) return;
        if (email) CigmaEmails.bindEditor(box, data => Api.post('/app/email-templates/preview', {...data, email_signature_id: Number($('#templateSignature', box).value) || null}));
        else {
          const body = $('#smsTemplateBody', box);
          const count = () => { $('#smsTemplateCount', box).textContent = `${body.value.length} / 335 unidades UTF-16 · máximo de cinco SMS Unicode`; };
          body.addEventListener('input', count); count();
          $('#smsTemplateMarker', box).onchange = change => {
            if (!change.target.value) return;
            body.setRangeText(`{{ ${change.target.value} }}`, body.selectionStart, body.selectionEnd, 'end');
            change.target.value = ''; body.dispatchEvent(new Event('input')); body.focus();
          };
        }
        $$('input, textarea, select', box).forEach(input => { if (input.id !== 'templateSelect') input.addEventListener('input', () => { dirty = true; }); });
        const save = $('#templateSave', box);
        save.onclick = async () => {
          if (busy) return;
          busy = true; save.disabled = true;
          try {
            const data = {name: $('#templateName', box).value.trim(), event_type: $('#templateEvent', box).value,
              body: $(email ? '#emailBody' : '#smsTemplateBody', box).value, ...(email ? {subject: $('#emailSubject', box).value, email_signature_id: Number($('#templateSignature', box).value) || null} : {})};
            if (!data.name || !data.body.trim() || (email && !data.subject.trim())) { toast('Preencha o nome e o conteúdo do modelo.', 'warn'); return; }
            if (!email && data.body.length > 335) { toast('O SMS não pode exceder 335 unidades UTF-16.', 'warn'); return; }
            const saved = active.id
              ? await Api.request(endpoint + '/' + active.id, {method: 'PATCH', body: {...data, row_version: active.row_version}})
              : await Api.post(endpoint, data);
            if (active.id) Object.assign(active, saved.data); else { active = saved.data; templates.push(active); }
            dirty = false; render(); $('#templateSaved', box).textContent = 'Modelo guardado · versão ' + active.row_version;
          } catch (error) { toast(esc(error.message), 'err'); } finally { busy = false; save.disabled = false; }
        };
        const test = $('#templateTest', box);
        if (test) test.onclick = () => {
          if (busy) return;
          if (dirty) { toast('Guarde as alterações do modelo antes de testar o envio.', 'warn'); return; }
          const template = {...active};
          const m = modal({title: 'Testar envio de email', body: `
            <p>Modelo: <strong>${esc(template.name)}</strong></p>
            <p class="hint">As variáveis serão preenchidas com dados de exemplo. O email será enviado para o endereço indicado, com o assunto “[TESTE CIGMA]”, através da fila de emails.</p>
            <div class="f mt12"><label for="templateTestRecipient">Email de destino</label><input class="in" id="templateTestRecipient" type="email" maxlength="255" value="" placeholder="nome@exemplo.pt" autocomplete="off" required></div>`, actions: [
              {label: 'Cancelar'},
              {label: 'Enviar teste', cls: 'pri', onClick: async close => {
                const recipient = $('#templateTestRecipient', m.ov);
                if (!recipient.reportValidity()) return;
                const sent = await Api.post(endpoint + '/' + template.id + '/test', {recipient: recipient.value.trim(), row_version: template.row_version});
                close();
                $('#templateSaved', box).textContent = 'Teste colocado na fila para ' + sent.data.recipient + '. Identificador: ' + sent.data.job_id + '. Consulte o processamento no Horizon.';
                toast('Email de teste colocado na fila.');
              }},
            ]});
        };
        const remove = $('#templateDelete', box);
        if (remove) remove.onclick = async () => {
          if (busy) return;
          if (!await confirmDlg('Eliminar este modelo? Deixará de estar disponível para novas mensagens. O histórico será preservado.', {ok: 'Eliminar modelo', danger: true})) return;
          busy = true; remove.disabled = true;
          try {
            await Api.request(endpoint + '/' + active.id, {method: 'DELETE', body: {row_version: active.row_version}});
            templates.splice(templates.findIndex(t => t.id === active.id), 1);
            active = templates[0] || null; dirty = false; render(); toast('Modelo eliminado.');
          } catch (error) { toast(esc(error.message), 'err'); } finally { busy = false; remove.disabled = false; }
        };
      };
      render();
    } catch (error) { if (box.isConnected) box.textContent = 'Não foi possível carregar os modelos: ' + error.message; }
  },
};
