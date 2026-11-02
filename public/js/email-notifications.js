'use strict';

const CigmaEmails = {
  editor(subject, body, markers) {
    return `<div class="email-editor"><div class="f mt12"><label for="emailSubject">Assunto</label><input class="in" id="emailSubject" maxlength="200" value="${esc(subject)}"></div>
      <div class="f mt12"><label for="emailBody">Mensagem · HTML editável</label>
        <div class="row email-formatting" aria-label="Formatação da mensagem"><button class="btn sm" type="button" data-email-tag="strong">Negrito</button><button class="btn sm" type="button" data-email-tag="em">Itálico</button><button class="btn sm" type="button" data-email-tag="p">Parágrafo</button><button class="btn sm" type="button" data-email-tag="br">Quebra de linha</button></div>
        <textarea class="in" id="emailBody" rows="13" maxlength="40000" spellcheck="true" style="font-family:monospace">${esc(body)}</textarea>
        <div class="row email-variable"><label for="emailMarker">Inserir variável dinâmica</label><select class="in" id="emailMarker" style="width:auto"><option value="">Escolher…</option>${markers.map(marker => `<option value="${esc(marker)}">{{ ${esc(marker)} }}</option>`).join('')}</select></div>
        <p class="hint">Use as variáveis dinâmicas para preencher os dados do pedido. A variável de preços utiliza a tabela atual da aplicação. A assinatura e as imagens são adicionadas automaticamente.</p></div>
      <button class="btn sm" type="button" id="emailPreviewButton">Atualizar pré-visualização</button>
      <p class="hint" id="emailPreviewStatus" role="status"></p><iframe title="Pré-visualização do email" id="emailPreview" sandbox="" referrerpolicy="no-referrer" style="display:block;width:100%;height:520px;border:1px solid var(--line,#ddd);border-radius:8px"></iframe></div>`;
  },

  bindEditor(box, render) {
    const body = $('#emailBody', box);
    $$('[data-email-tag]', box).forEach(button => button.onclick = () => {
      const tag = button.dataset.emailTag;
      const text = body.value.slice(body.selectionStart, body.selectionEnd);
      body.setRangeText(tag === 'br' ? '<br>' : `<${tag}>${text}</${tag}>`, body.selectionStart, body.selectionEnd, 'end');
      body.dispatchEvent(new Event('input')); body.focus();
      $('#emailPreviewStatus', box).textContent = 'Mensagem alterada. Atualize a pré-visualização.';
    });
    $('#emailMarker', box).onchange = event => {
      if (!event.target.value) return;
      body.setRangeText(`{{ ${event.target.value} }}`, body.selectionStart, body.selectionEnd, 'end');
      event.target.value = ''; body.dispatchEvent(new Event('input')); body.focus();
      $('#emailPreviewStatus', box).textContent = 'Mensagem alterada. Atualize a pré-visualização.';
    };
    body.oninput = $('#emailSubject', box).oninput = () => { $('#emailPreviewStatus', box).textContent = 'Mensagem alterada. Atualize a pré-visualização.'; };
    let generation = 0;
    const preview = async () => {
      const current = ++generation;
      $('#emailPreviewStatus', box).textContent = 'A preparar pré-visualização…';
      try {
        const result = await render({subject: $('#emailSubject', box).value, body: body.value});
        if (box.isConnected && current === generation) {
          $('#emailPreview', box).srcdoc = result.data.html;
          $('#emailPreviewStatus', box).textContent = 'Pré-visualização atualizada. Confirme o destinatário e o texto antes de enviar.';
        }
      } catch (error) {
        if (box.isConnected && current === generation) {
          $('#emailPreview', box).srcdoc = '';
          $('#emailPreviewStatus', box).textContent = 'Não foi possível preparar a pré-visualização: ' + error.message;
        }
      }
    };
    $('#emailPreviewButton', box).onclick = preview;
    preview();
  },

  async offer(key, event = 'confirmed') {
    try {
      let preview = (await Api.get('/agenda/' + encodeURIComponent(key) + '/notifications/preview', {event})).data;
      if (!preview.email) { toast('Não tem permissão para enviar emails.', 'warn'); return; }
      const templates = preview.email.templates || [];
      if (!templates.length) { toast('Crie primeiro um modelo de email em Dados e configuração.', 'warn'); return; }
      let selected = templates.find(t => t.id === preview.email.template_id) || templates[0];
      const selectTemplate = template => {
        selected = template; event = template.event_type;
        Object.assign(preview.email, {template_id: template.id, template_version: template.row_version, subject: template.subject, body: template.body});
      };
      selectTemplate(selected);
      const idempotencyKey = crypto.randomUUID();
      let loading = false;
      const m = modal({title: 'Enviar email · ' + esc(preview.request_code), wide: true, body: `
        <div class="email-notification-form">${['log', 'array'].includes(preview.email.mailer) ? '<div class="al warn">Modo local: os emails são registados pela aplicação e não são entregues ao destinatário. Configure o SMTP no servidor para envio real.</div>' : ''}
        <div class="f"><label for="emailRecipient">Destinatário</label><input class="in" id="emailRecipient" type="email" maxlength="255" value="${esc(preview.email.recipient || '')}" required></div>
        <div class="f mt12"><label for="emailTemplateSelect">Modelo de email</label><select class="in" id="emailTemplateSelect">${templates.map(t => `<option value="${t.id}" ${t.id === selected.id ? 'selected' : ''}>${esc(t.name)}</option>`).join('')}</select></div>
        <div id="emailEditor">${this.editor(preview.email.subject, preview.email.body, preview.email.markers)}</div>
        <label class="chk mt12"><input type="checkbox" id="emailEnabled">Confirmo o destinatário e pretendo enviar este email</label>
        <p class="hint">O envio será processado em segundo plano. “Notificado” significa que o servidor de email aceitou a mensagem; não confirma a leitura ou entrega na caixa de correio.</p></div>`, actions: [
          {label: 'Fechar sem enviar'},
          {label: 'Enviar email', cls: 'pri', onClick: async close => {
            if (loading) return;
            if (!$('#emailEnabled', m.ov).checked) { toast('Confirme que pretende enviar este email.', 'warn'); return; }
            const recipient = $('#emailRecipient', m.ov);
            if (!recipient.reportValidity()) return;
            const subject = $('#emailSubject', m.ov).value.trim(), body = $('#emailBody', m.ov).value;
            if (!subject || !body.trim()) { toast('Preencha o assunto e a mensagem.', 'warn'); return; }
            const result = await Api.post('/agenda/' + encodeURIComponent(key) + '/notifications', {
              enabled: true, type: 'email', event, subject, body, recipient: recipient.value.trim(),
              idempotency_key: idempotencyKey, email_template_id: preview.email.template_id, email_template_version: preview.email.template_version,
              appointment_version: preview.appointment_version, request_version: preview.request_version,
            });
            close(); toast('Email registado: ' + result.data.status_label + '.');
            const history = document.getElementById('requestNotifications');
            if (history) CigmaNotifications.history(key, history);
          }},
        ]});
      const bind = () => this.bindEditor($('#emailEditor', m.ov), data => Api.post('/agenda/' + encodeURIComponent(key) + '/notifications/email-preview', {...data, email_signature_id: selected.email_signature_id}));
      bind();
      $('#emailTemplateSelect', m.ov).onchange = async change => {
        if (loading) return;
        loading = true;
        try {
          if (!await confirmDlg('Carregar outro modelo? As alterações desta mensagem serão substituídas.', {ok: 'Carregar modelo'})) { change.target.value = String(selected.id); return; }
          selectTemplate(templates.find(t => t.id === Number(change.target.value)));
          $('#emailEnabled', m.ov).checked = false;
          $('#emailEditor', m.ov).innerHTML = this.editor(selected.subject, selected.body, preview.email.markers);
          bind();
        } finally { loading = false; }
      };
    } catch (error) { toast('Não foi possível preparar o email: ' + esc(error.message), 'err'); }
  },

  async settings(box) {
    return CigmaTemplateManager.settings(box, 'email');
  },
};
