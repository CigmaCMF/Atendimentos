'use strict';

const CigmaEmailPresentation = {
  async settings(box, section) {
    if (!box) return;
    const endpoint = '/app/email-presentation';
    try {
      let state = await Api.get(endpoint), selected = state.signatures[0] || null, dirty = false, busy = false;
      const signatures = section === 'assinaturas';
      const blank = () => ({id: null, name: '', body: state.default_body, image_width: 480});
      const draftLayout = () => ({...state.layout, ...Object.fromEntries(['table_width', 'font_size', 'cell_padding'].map(key => [key, Number($('#layout_' + key, box).value)])), ...Object.fromEntries(['title', 'duration_heading', 'individual_heading', 'company_heading'].map(key => [key, $('#layout_' + key, box).value.trim()]))});
      const payload = () => signatures
        ? {section: 'signature', signature_id: selected?.id || null, body: $('#signatureBody', box).value, image_width: Number($('#signatureWidth', box).value)}
        : {section: 'prices', layout: draftLayout()};
      const run = async action => {
        if (busy) return;
        busy = true;
        $$('button', box).forEach(button => { button.disabled = true; });
        try { await action(); } catch (error) { toast(esc(error.message), 'err'); }
        finally { busy = false; $$('button', box).forEach(button => { button.disabled = false; }); }
      };
      const preview = async () => {
        const status = $('#presentationStatus', box);
        status.textContent = 'A validar e preparar pré-visualização…';
        try {
          const result = await Api.post(endpoint + '/preview', payload());
          if (!box.isConnected) return;
          $('#presentationPreview', box).srcdoc = result.data.html;
          status.textContent = signatures ? 'Pré-visualização atualizada. Guarde a assinatura para aplicar alterações aos modelos.' : 'Tabela de preços válida. Pré-visualização calculada com os valores guardados em Preços e regras.';
        } catch (error) {
          if (box.isConnected) { $('#presentationPreview', box).srcdoc = ''; status.textContent = error.message; }
        }
      };
      const discard = async () => !dirty || await confirmDlg('Descartar as alterações por guardar?', {ok: 'Descartar alterações'});
      const render = () => {
        if (!box.isConnected) return;
        if (signatures && !selected) selected = blank();
        box.innerHTML = signatures ? `
          <p>Crie assinaturas reutilizáveis e escolha a assinatura em cada modelo de email. A imagem aparece imediatamente abaixo do texto da assinatura.</p>
          <div class="row"><button class="btn" id="signatureNew">Nova assinatura</button></div>
          <div class="f mt12"><label for="signatureSelect">Assinaturas guardadas</label><select class="in" id="signatureSelect">${!selected.id ? '<option value="">Nova assinatura</option>' : ''}${state.signatures.map(item => `<option value="${item.id}" ${selected.id === item.id ? 'selected' : ''}>${esc(item.name)}${state.layout.default_signature_id === item.id ? ' · predefinida' : ''}</option>`).join('')}</select></div>
          <div class="f mt12"><label for="signatureName">Nome</label><input class="in" id="signatureName" maxlength="100" value="${esc(selected.name)}"></div>
          <div class="f mt12"><label for="signatureBody">Conteúdo · HTML editável</label><textarea class="in" id="signatureBody" rows="8" maxlength="20000">${esc(selected.body)}</textarea><p class="hint">Pode utilizar parágrafos, negrito, quebras de linha e ligações HTTPS. A imagem é adicionada abaixo deste conteúdo.</p></div>
          <div class="fg mt12"><div class="f"><label for="signatureImage">Substituir imagem da assinatura</label><input class="in" id="signatureImage" type="file" accept="image/png,image/jpeg"><p class="hint">PNG ou JPEG, até 2 MB e 4000 × 4000 píxeis. Guarde para aplicar a imagem à pré-visualização e ao teste.</p></div><div class="f"><label for="signatureWidth">Largura da imagem (px)</label><input class="in" id="signatureWidth" type="number" min="100" max="640" value="${selected.image_width}"></div></div>
          <div class="row mt16"><button class="btn pri" id="presentationSave">Guardar assinatura</button>${selected.id ? '<button class="btn dan" id="signatureDelete">Eliminar assinatura</button>' : ''}</div>
          <div class="f mt16"><label for="defaultSignature">Assinatura predefinida para os modelos</label><select class="in" id="defaultSignature"><option value="">Assinatura municipal original</option>${state.signatures.map(item => `<option value="${item.id}" ${Number(state.layout.default_signature_id) === item.id ? 'selected' : ''}>${esc(item.name)}</option>`).join('')}</select></div><button class="btn mt12" id="signatureDefault">Guardar predefinição</button>` : `
          <p>Configure a apresentação da variável <code>{{ precos }}</code>. Os montantes e o ano são os guardados em <a href="${esc(pageUrl('info'))}">Preços e regras</a>.</p>
          <p class="hint">O título é opcional. Deixe-o vazio para apresentar apenas a tabela, sem o título e o ano automáticos.</p>
          <div class="fg">${[['title','Título (opcional)'],['duration_heading','Coluna · duração'],['individual_heading','Coluna · particulares'],['company_heading','Coluna · empresas']].map(([key,label]) => `<div class="f"><label for="layout_${key}">${label}</label><input class="in" id="layout_${key}" maxlength="100" value="${esc(state.layout[key] ?? '')}"></div>`).join('')}
          ${[['table_width','Largura da tabela (px)',240,640],['font_size','Tamanho do texto (px)',10,18],['cell_padding','Espaçamento das células (px)',2,12]].map(([key,label,min,max]) => `<div class="f"><label for="layout_${key}">${label}</label><input class="in" type="number" id="layout_${key}" min="${min}" max="${max}" value="${state.layout[key]}"></div>`).join('')}</div>
          <button class="btn pri mt16" id="presentationSave">Guardar apresentação</button>`;
        box.insertAdjacentHTML('beforeend', `<div class="row mt16"><button class="btn" id="presentationValidate">${signatures ? 'Atualizar pré-visualização' : 'Validar tabela e pré-visualizar'}</button><button class="btn" id="presentationTest">Testar envio</button><a class="btn" href="${Api.webUrl('/horizon')}" target="_blank" rel="noopener">Fila de emails · Horizon</a></div><p class="hint" role="status" id="presentationStatus"></p><iframe id="presentationPreview" title="Pré-visualização ${signatures ? 'da assinatura' : 'da tabela de preços'}" sandbox="" referrerpolicy="no-referrer" style="display:block;width:100%;height:560px;border:1px solid var(--line);border-radius:8px"></iframe>`);
        $$('input,textarea,select', box).forEach(input => input.addEventListener('input', () => { dirty = true; $('#presentationStatus', box).textContent = 'Existem alterações por guardar. Atualize a pré-visualização.'; }));
        $('#presentationValidate', box).onclick = () => run(preview);
        $('#presentationSave', box).onclick = () => run(async () => {
          if (signatures) {
            const form = new FormData();
            form.set('name', $('#signatureName', box).value.trim()); form.set('body', $('#signatureBody', box).value); form.set('image_width', $('#signatureWidth', box).value);
            const image = $('#signatureImage', box).files[0]; if (image) form.set('image', image);
            if (selected.id) { form.set('_method', 'PATCH'); form.set('row_version', selected.row_version); }
            const result = await Api.request('/app/email-signatures' + (selected.id ? '/' + selected.id : ''), {method: 'POST', body: form});
            state = await Api.get(endpoint); selected = state.signatures.find(item => item.id === result.data.id);
          } else {
            const result = await Api.request(endpoint, {method: 'PATCH', body: {layout: draftLayout(), row_version: state.row_version}});
            Object.assign(state, result);
          }
          dirty = false; render(); toast('Configuração guardada.');
        });
        $('#presentationTest', box).onclick = () => {
          if (signatures && $('#signatureImage', box).files.length) { toast('Guarde a imagem antes de testar o envio.', 'warn'); return; }
          const data = payload();
          const m = modal({title: 'Enviar email de teste', body: `<div class="f"><label for="presentationRecipient">Email de destino</label><input class="in" type="email" id="presentationRecipient" required maxlength="255" value="" placeholder="nome@exemplo.pt" autocomplete="off"></div><p class="hint">Será usada a configuração apresentada neste formulário. O envio é processado pelo Horizon.</p>`, actions: [{label: 'Cancelar'}, {label: 'Enviar teste', cls: 'pri', onClick: async close => {
            const recipient = $('#presentationRecipient', m.ov); if (!recipient.reportValidity()) return;
            const result = await Api.post(endpoint + '/test', {...data, recipient: recipient.value.trim()});
            close(); $('#presentationStatus', box).textContent = 'Teste colocado na fila para ' + result.data.recipient + '. Identificador: ' + result.data.job_id;
          }}]});
        };
        if (signatures) {
          $('#signatureNew', box).onclick = async () => { if (busy || !await discard()) return; selected = blank(); dirty = false; render(); };
          $('#signatureSelect', box).onchange = async event => {
            if (busy || !await discard()) { event.target.value = selected.id || ''; return; }
            selected = state.signatures.find(item => item.id === Number(event.target.value)) || blank(); dirty = false; render();
          };
          $('#signatureDefault', box).onclick = () => run(async () => {
            const layout = {...state.layout, default_signature_id: Number($('#defaultSignature', box).value) || null};
            const result = await Api.request(endpoint, {method: 'PATCH', body: {layout, row_version: state.row_version}}); Object.assign(state, result);
            toast('Assinatura predefinida guardada.');
          });
          const remove = $('#signatureDelete', box);
          if (remove) remove.onclick = async () => {
            if (busy || !await confirmDlg('Eliminar esta assinatura? As notificações já preparadas mantêm a assinatura original.', {ok: 'Eliminar', danger: true})) return;
            await run(async () => {
              await Api.request('/app/email-signatures/' + selected.id, {method: 'DELETE', body: {row_version: selected.row_version}});
              state = await Api.get(endpoint); selected = state.signatures[0] || blank(); dirty = false; render(); toast('Assinatura eliminada.');
            });
          };
        }
        preview();
      };
      render();
    } catch (error) { if (box.isConnected) box.textContent = 'Não foi possível carregar a configuração: ' + error.message; }
  },
};
