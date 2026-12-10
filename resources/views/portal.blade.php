<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atendimento · Câmara Municipal do Funchal</title>
    <link rel="icon" href="{{ asset('assets/media/logos/favicon.ico') }}">
    <style>
        *{box-sizing:border-box}
        html,body{height:100%}
        body{margin:0;min-height:100vh;color:#252f4a;font:15px "Inter","Segoe UI",system-ui,-apple-system,sans-serif;background:#eef3f8}
        /* fundo igual ao da página de autenticação: marina e baía do Funchal */
        .fundo{position:fixed;inset:0;z-index:0;background:#eef3f8 url('{{ asset('assets/media/login/marina.jpg') }}') center/cover no-repeat}
        .pagina{position:relative;z-index:1;min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr) minmax(420px,640px);align-items:center;gap:40px;padding:40px clamp(24px,9vw,180px) 40px clamp(24px,6vw,120px)}
        .marca{align-self:start;justify-self:start;margin:12vh 0 0 clamp(0px,9vw,190px)}
        .marca img{width:clamp(240px,20vw,400px);height:auto;display:block;filter:drop-shadow(0 2px 8px rgba(0,25,60,.45))}
        .card{width:100%;padding:40px clamp(24px,3vw,44px) 34px;background:rgba(255,255,255,.95);border-radius:24px;box-shadow:0 20px 60px rgba(40,20,60,.18);backdrop-filter:blur(3px)}
        .topo{display:flex;align-items:center;gap:14px}
        .topo img{height:54px;width:auto;display:block}
        .topo .t small{display:block;font-size:12.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#7d1d86}
        .topo .t b{display:block;margin-top:2px;font-size:clamp(22px,1.8vw,28px);line-height:1.2;color:#1d2440}
        .intro{margin:16px 0 22px;color:#4a5068;font-size:14.5px;line-height:1.5}
        .areas{display:grid;gap:12px;margin:0;padding:0;list-style:none}
        .area{display:flex;align-items:center;gap:16px;padding:16px 18px;border:1px solid #e3dfe8;border-radius:14px;background:#fff;color:inherit;text-decoration:none;transition:border-color .15s,box-shadow .15s,transform .15s}
        .area:hover,.area:focus-visible{border-color:#a81b9c;box-shadow:0 8px 22px rgba(125,29,134,.14);transform:translateY(-1px);outline:none}
        .area .ic{flex:none;width:52px;height:52px;border-radius:12px;background:#f6e6f6;color:#7d1d86;display:grid;place-items:center}
        .area .ic svg{width:34px;height:auto}
        .area .tx{flex:1;min-width:0}
        .area .tx b{display:block;font-size:16.5px;color:#1d2440}
        .area .tx span{display:block;margin-top:3px;font-size:13.5px;color:#5b6178;line-height:1.4}
        .area .ac{flex:none;display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#7a7f94;white-space:nowrap}
        .area .ac svg{width:14px;height:14px}
        .area .seta{flex:none;width:20px;height:20px;color:#7d1d86}
        .rodape{margin:22px 0 0;text-align:center;font-size:12.5px;color:#7a7f94}
        @media (max-width:980px){
            .pagina{grid-template-columns:1fr;justify-items:center;padding:28px 16px}
            .marca{margin:0;justify-self:center}.marca img{width:240px}
            .card{max-width:640px;padding:30px 20px 24px}
            .area .ac{display:none}
        }
    </style>
</head>
<body>
<div class="fundo" aria-hidden="true"></div>
<div class="pagina">
    <div class="marca"><img src="{{ asset('assets/media/logos/funchal_pt_municipio_branco.png') }}" alt="Município do Funchal"></div>
    <main class="card">
        <div class="topo">
            <img src="{{ asset('assets/media/logos/cmf_caixa.png') }}" alt="CMF">
            <div class="t"><small>Câmara Municipal do Funchal</small><b>Atendimento</b></div>
        </div>
        <p class="intro">Escolha a área a que pretende aceder.</p>
        <ul class="areas">
            <li><a class="area" href="{{ route('management.create') }}">
                <span class="ic"><svg viewBox="0 0 64 40" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12h12M5 19h11M2 26h10"/><path d="M20 6h23v24H20zM43 14h9l8 8v8H43"/><circle cx="28" cy="32" r="4" fill="#f6e6f6"/><circle cx="52" cy="32" r="4" fill="#f6e6f6"/><path d="M47 14v8h13"/></svg></span>
                <span class="tx"><b>Remoções a Pedido</b><span>Agendamento de recolhas, agenda e estatísticas</span></span>
                <span class="ac"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2zm2 0h6V7a3 3 0 0 0-6 0z"/></svg>Com sessão</span>
                <svg class="seta" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a></li>
            <li><a class="area" href="{{ route('audiencias') }}">
                <span class="ic"><svg style="width:44px" viewBox="-12 0 64 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="20" cy="10.5" r="4"/><path d="M12 26a8 8 0 0 1 16 0"/><circle cx="8.5" cy="14" r="3"/><path d="M3 26a6 6 0 0 1 9.5-4.8"/><circle cx="31.5" cy="14" r="3"/><path d="M37 26a6 6 0 0 0-9.5-4.8"/><path d="M6 33c8 5 20 5 28 0"/></svg></span>
                <span class="tx"><b>Audiências e Reunião Pública</b><span>Pedidos, marcação de audiências e inscrições na Reunião Pública</span></span>
                <span class="ac"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2zm2 0h6V7a3 3 0 0 0-6 0z"/></svg>Com sessão</span>
                <svg class="seta" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a></li>
            <li><a class="area" href="{{ route('atend.guia') }}">
                <span class="ic"><svg style="width:34px" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 14c3.5-1.4 7-1.2 10.5.9v12.6c-3.5-2.1-7-2.3-10.5-.9z"/><path d="M23.5 14c-3.5-1.4-7-1.2-10.5.9v12.6c3.5-2.1 7-2.3 10.5-.9z"/><path d="M19.6 2.5h8.6a1.8 1.8 0 0 1 1.8 1.8v5.2a1.8 1.8 0 0 1-1.8 1.8h-4.6l-2.9 2.4v-2.4h-1.1a1.8 1.8 0 0 1-1.8-1.8V4.3a1.8 1.8 0 0 1 1.8-1.8z"/><path d="M21.4 5.9h5M21.4 8h3.2"/></svg></span>
                <span class="tx"><b>ATEND.guia</b><span>Guia de apoio ao atendimento: assuntos, informações e lista telefónica</span></span>
                <span class="ac"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2zm2 0h6V7a3 3 0 0 0-6 0z"/></svg>Com sessão</span>
                <svg class="seta" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a></li>
            <li><a class="area" href="{{ route('guiao.cidadao') }}">
                <span class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:28px"><path d="M2 4.5h6.5A3.5 3.5 0 0 1 12 8v12a2.5 2.5 0 0 0-2.5-2.5H2z"/><path d="M22 4.5h-6.5A3.5 3.5 0 0 0 12 8v12a2.5 2.5 0 0 1 2.5-2.5H22z"/></svg></span>
                <span class="tx"><b>Guião de Apoio ao Cidadão</b><span>Espaço digital da Loja do Munícipe</span></span>
                <span class="ac">Acesso livre</span>
                <svg class="seta" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </a></li>
        </ul>
        <p class="rodape">{{ date('Y') }} © Município do Funchal</p>
    </main>
</div>
</body>
</html>
