<!doctype html>
<html lang="pt-PT">
<head>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#0c5268">
  <title>Remoção a pedido · Câmara Municipal do Funchal</title>
  <style>
    :root{font-family:Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif;color:#18303b;background:#f2f6f7;font-synthesis:none}*{box-sizing:border-box}body{margin:0}.top{background:#0c5268;color:white;padding:24px max(24px,calc((100% - 1080px)/2));box-shadow:0 3px 12px #1234}.brand{font-size:13px;letter-spacing:.08em;text-transform:uppercase;opacity:.82}.top h1{font-size:clamp(24px,4vw,34px);margin:8px 0 0}.wrap{max-width:1080px;margin:32px auto;padding:0 20px 50px}.intro{color:#506570;line-height:1.6;margin:0 0 22px}.layout{display:grid;grid-template-columns:minmax(300px,.9fr) minmax(360px,1.1fr);gap:20px;align-items:start}.card{background:#fff;border:1px solid #dce6e9;border-radius:14px;padding:22px;box-shadow:0 8px 24px #14343c0a}.card h2{font-size:18px;margin:0 0 16px}.muted{color:#667b83;font-size:13px}.month{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px}.month strong{text-transform:capitalize}.iconbtn,.day,.slot{font:inherit;cursor:pointer}.iconbtn{width:38px;height:38px;border:1px solid #d8e3e6;border-radius:9px;background:#fff;color:#174e60;font-size:20px}.week,.days{display:grid;grid-template-columns:repeat(7,1fr);gap:7px;text-align:center}.week{color:#697b81;font-size:12px;margin-bottom:7px}.day{aspect-ratio:1;border:1px solid transparent;background:#f3f7f8;border-radius:9px;color:#24414a}.day:hover:not(:disabled),.day.selected{border-color:#0c7188;background:#dff3f6;color:#075269}.day:disabled{cursor:default;background:transparent;color:#bec9cc}.day.open{font-weight:650}.slots{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.slot{border:1px solid #d4e0e3;border-radius:8px;padding:9px 12px;background:#fff;color:#24414a}.slot:hover,.slot.selected{background:#0c7188;color:#fff;border-color:#0c7188}.empty{padding:16px;background:#f3f7f8;border-radius:9px;color:#62767d;font-size:14px}.fields{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:flex;flex-direction:column;gap:6px}.field.full{grid-column:1/-1}label{font-size:13px;font-weight:650;color:#304d57}input,select,textarea{width:100%;font:inherit;border:1px solid #cfdbdf;border-radius:8px;padding:10px 11px;background:white;color:#18303b}textarea{resize:vertical}input:focus,select:focus,textarea:focus{outline:3px solid #0c718825;border-color:#0c7188}.hint{font-size:12px;color:#6b7d83}.submit{width:100%;margin-top:16px;border:0;border-radius:9px;padding:13px;background:#0c7188;color:white;font:inherit;font-weight:700;cursor:pointer}.submit:hover{background:#095c70}.submit:disabled{opacity:.58;cursor:wait}.notice{display:none;padding:12px 14px;border-radius:9px;margin:0 0 15px;line-height:1.5}.notice.show{display:block}.notice.error{background:#fff0ef;color:#922c22}.notice.success{background:#e8f7ed;color:#1e6736}.required{color:#a23c32}.foot{font-size:12px;color:#6b7d83;text-align:center;margin-top:22px}@media(max-width:760px){.layout{grid-template-columns:1fr}.wrap{margin-top:20px}.card{padding:18px}}@media(max-width:420px){.fields{grid-template-columns:1fr}.field.full{grid-column:auto}.card{padding:15px}.day{border-radius:7px}}
  </style>
</head>
<body>
  <header class="top"><div class="brand">Câmara Municipal do Funchal · Ambiente</div><h1>Pedido de remoção de objetos volumosos</h1></header>
  <main class="wrap">
    <p class="intro">Escolha uma data e horário disponíveis e preencha os seus dados para submeter o pedido de recolha.</p>
    <div id="notice" class="notice" role="status" aria-live="polite"></div>
    <div class="layout">
      <section class="card" aria-labelledby="calendarTitle">
        <h2 id="calendarTitle">1. Escolha a data</h2>
        <div class="month"><button id="prevMonth" class="iconbtn" type="button" aria-label="Mês anterior">‹</button><strong id="monthLabel"></strong><button id="nextMonth" class="iconbtn" type="button" aria-label="Mês seguinte">›</button></div>
        <div class="week" aria-hidden="true"><span>Seg</span><span>Ter</span><span>Qua</span><span>Qui</span><span>Sex</span><span>Sáb</span><span>Dom</span></div>
        <div id="days" class="days" aria-label="Dias do mês"></div>
        <h2 style="margin-top:20px">2. Escolha o horário</h2>
        <div id="slots" class="empty">Selecione um dia disponível no calendário.</div>
      </section>
      <section class="card" aria-labelledby="formTitle">
        <h2 id="formTitle">3. Dados do pedido</h2>
        <form id="requestForm">
          <div class="fields">
            <div class="field"><label for="nif">NIF <span class="required">*</span></label><input id="nif" name="nif" required maxlength="32" autocomplete="off"></div>
            <div class="field"><label for="request_code">Código Funchal Alerta <span class="required">*</span></label><input id="request_code" name="request_code" required maxlength="80" placeholder="FNC-0000000-26"></div>
            <div class="field full"><label for="applicant_name">Nome <span class="required">*</span></label><input id="applicant_name" name="applicant_name" required maxlength="255" autocomplete="name"></div>
            <div class="field"><label for="phone">Telefone <span class="required">*</span></label><input id="phone" name="phone" required maxlength="40" autocomplete="tel"></div>
            <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" maxlength="255" autocomplete="email"></div>
            <div class="field full"><label for="address">Morada <span class="required">*</span></label><input id="address" name="address" required maxlength="2000" autocomplete="street-address"></div>
            <div class="field full"><label for="parish">Freguesia <span class="required">*</span></label><select id="parish" name="parish" required><option value="">Selecione a freguesia</option><option>Imaculado Coração de Maria</option><option>Monte</option><option>Santa Luzia</option><option>Santa Maria Maior</option><option>Santo António</option><option>São Gonçalo</option><option>São Martinho</option><option>São Pedro</option><option>São Roque</option><option>Sé</option></select></div>
            <div class="field full"><label for="requested_items">Objetos para recolha <span class="required">*</span></label><textarea id="requested_items" name="requested_items" rows="3" required maxlength="5000" placeholder="Indique os objetos e as quantidades"></textarea></div>
            <div class="field full"><label for="notes">Observações</label><textarea id="notes" name="notes" rows="2" maxlength="5000"></textarea></div>
          </div>
          <button id="submitButton" class="submit" type="submit">Submeter pedido</button>
          <p class="hint">Os campos assinalados com <span class="required">*</span> são obrigatórios. A submissão fica registada no sistema municipal.</p>
        </form>
      </section>
    </div>
    <p class="foot">Câmara Municipal do Funchal</p>
  </main>
<script>
(() => {
  const $ = (selector) => document.querySelector(selector);
  const today = new Date(); today.setHours(0,0,0,0);
  const state = {month: new Date(today.getFullYear(), today.getMonth(), 1), days: [], date: null, time: null, loading: false};
  const monthLabel = new Intl.DateTimeFormat('pt-PT', {month:'long', year:'numeric'});
  const dateLabel = new Intl.DateTimeFormat('pt-PT', {dateStyle:'full'});
  const api = async (url, options = {}) => {
    const response = await fetch(url, {...options, credentials:'same-origin', headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content,...(options.headers||{})}});
    const data = await response.json().catch(() => ({}));
    if (!response.ok) { const errors = Object.values(data.errors || {}).flat(); throw new Error(errors[0] || data.message || `Erro ${response.status} na API.`); }
    return data;
  };
  function notice(message, type) { const el = $('#notice'); el.textContent = message; el.className = `notice show ${type}`; el.scrollIntoView({behavior:'smooth',block:'nearest'}); }
  function monthKey(date) { return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}`; }
  function isoLocal(date) { return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`; }
  function renderDays() {
    const y=state.month.getFullYear(), m=state.month.getMonth(), first=new Date(y,m,1), total=new Date(y,m+1,0).getDate();
    $('#monthLabel').textContent=monthLabel.format(first); const offset=(first.getDay()+6)%7; const open=new Map(state.days.map(d=>[d.date,d])); const host=$('#days'); host.replaceChildren();
    for(let i=0;i<offset;i++){const blank=document.createElement('span');blank.setAttribute('aria-hidden','true');host.append(blank);}
    for(let day=1;day<=total;day++){
      const date=new Date(y,m,day); const key=isoLocal(date); const availability=open.get(key); const button=document.createElement('button');
      button.type='button';button.className='day'+(availability?' open':'')+(state.date===key?' selected':'');button.textContent=String(day);button.disabled=!availability;button.setAttribute('aria-label',availability?`${dateLabel.format(date)}, disponível`:`${dateLabel.format(date)}, indisponível`);
      if(availability)button.addEventListener('click',()=>selectDay(availability));host.append(button);
    }
    $('#prevMonth').disabled=monthKey(state.month)<=monthKey(new Date(today.getFullYear(),today.getMonth(),1));
  }
  function renderSlots(day) {
    const host=$('#slots');host.replaceChildren();
    if(!day?.slots?.length){host.className='empty';host.textContent='Não há horários disponíveis nesta data.';return;}
    host.className='slots';
    day.slots.forEach(slot=>{const button=document.createElement('button');button.type='button';button.className='slot'+(state.time===slot.start?' selected':'');button.textContent=`${slot.start} – ${slot.end}`;button.addEventListener('click',()=>{state.time=slot.start;renderSlots(day);});host.append(button);});
  }
  function selectDay(day){state.date=day.date;state.time=null;renderDays();renderSlots(day);}
  async function loadMonth(){
    const requestedMonth=monthKey(state.month);
    state.loading=true;$('#days').setAttribute('aria-busy','true');
    try{const data=await api(`/api/public/availability?month=${encodeURIComponent(requestedMonth)}`);if(requestedMonth!==monthKey(state.month))return;state.days=data.days||[];if(!state.days.some(d=>d.date===state.date)){state.date=null;state.time=null;}renderDays();renderSlots(state.days.find(d=>d.date===state.date));}
    catch(error){if(requestedMonth!==monthKey(state.month))return;notice(error.message,'error');state.days=[];renderDays();renderSlots(null);}
    finally{if(requestedMonth===monthKey(state.month)){state.loading=false;$('#days').removeAttribute('aria-busy');}}
  }
  $('#prevMonth').addEventListener('click',()=>{state.month=new Date(state.month.getFullYear(),state.month.getMonth()-1,1);loadMonth();});
  $('#nextMonth').addEventListener('click',()=>{state.month=new Date(state.month.getFullYear(),state.month.getMonth()+1,1);loadMonth();});
  $('#requestForm').addEventListener('submit',async event=>{
    event.preventDefault();const form=event.currentTarget;$('#notice').className='notice';
    if(!state.date||!state.time)return notice('Selecione a data e o horário pretendidos.','error');
    const button=$('#submitButton');button.disabled=true;button.textContent='A submeter…';
    const payload=Object.fromEntries(new FormData(form).entries());payload.service_date=state.date;payload.starts_at=state.time;
    try{const result=await api('/api/public/requests',{method:'POST',body:JSON.stringify(payload)});form.reset();state.date=null;state.time=null;await loadMonth();notice(`${result.message} Referência do pedido: ${result.request_id}. Data: ${dateLabel.format(new Date(`${result.service_date}T12:00:00`))}, às ${result.starts_at}.`,'success');}
    catch(error){notice(error.message,'error');await loadMonth();}
    finally{button.disabled=false;button.textContent='Submeter pedido';}
  });
  loadMonth();
})();
</script>
</body>
</html>
