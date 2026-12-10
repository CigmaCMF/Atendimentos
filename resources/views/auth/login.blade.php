<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($aud = ($variante ?? '') === 'audiencias')
    @php($ag = ($variante ?? '') === 'atend-guia')
    <title>Iniciar sessão · {{ $aud ? 'Audiências e Reunião Pública' : ($ag ? 'ATEND.guia' : 'Remoções a Pedido') }}</title>
    @if ($aud || $ag)
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Michroma&display=swap">
    @endif
    <style>
        *{box-sizing:border-box}
        html,body{height:100%}
        body{margin:0;min-height:100vh;color:#252f4a;font:15px "Inter","Segoe UI",system-ui,-apple-system,sans-serif;background:#eef0e4}
        /* fundo: marina e baía do Funchal */
        .fundo{position:fixed;inset:0;z-index:0;overflow:hidden}
        .quadro{position:absolute;inset:0}
        .q-monstros{background:#eef3f8 url('{{ asset('assets/media/login/marina.jpg') }}') center/cover no-repeat}
        .pagina{position:relative;z-index:1}
        .pagina{min-height:100vh;display:grid;grid-template-columns:minmax(0,1fr) minmax(400px,560px);align-items:center;gap:40px;padding:40px clamp(24px,9vw,180px) 40px clamp(24px,6vw,120px)}
        .marca{align-self:start;justify-self:start;margin:12vh 0 0 clamp(0px,9vw,190px)}
        .marca img{width:clamp(240px,20vw,400px);height:auto;display:block;filter:drop-shadow(0 2px 8px rgba(0,25,60,.45))}
        .card{width:100%;padding:44px clamp(28px,3vw,48px) 56px;background:rgba(255,255,255,.95);border-radius:24px;box-shadow:0 20px 60px rgba(40,20,60,.18);backdrop-filter:blur(3px)}
        .logo{display:flex;align-items:center;justify-content:center;gap:12px;flex-wrap:wrap}
        .logo .cmfrp{width:min(100%,300px);height:auto;display:block}
        /* logótipo Audiências e Reunião Pública: caixa CMF + nome no mesmo estilo */
        .logo.aud{display:flex;align-items:center;gap:12px}.logo.aud img{height:56px;width:auto;display:block}
        .logo.aud .nome{display:flex;flex-direction:column;gap:5px;color:#7d1474;font-family:Michroma,"Eurostile","Bank Gothic","Segoe UI",sans-serif;text-transform:uppercase;line-height:1;white-space:nowrap}
        .logo.aud .nome small{font-size:17px;letter-spacing:.06em}.logo.aud .nome b{font-size:21px;font-weight:400;letter-spacing:.03em}
        .camiao{display:block;width:62px;height:auto;margin:22px auto 0;color:#7d1d86}
        h1{margin:14px 0 12px;text-align:center;font-size:clamp(21px,1.7vw,27px);font-weight:700;line-height:1.3;color:#1d2440}
        .sub{margin:0;text-align:center;color:#2a3048;font-size:14px}
        .sub span{margin:0 10px;color:#b7b4c4}
        .aviso{display:flex;align-items:center;gap:14px;margin:26px 0 18px;padding:16px 20px;background:#f6e6f6;border-radius:12px;color:#2a3048;font-size:14.5px;line-height:1.5}
        .aviso .ii{flex:none;width:28px;height:28px;border-radius:50%;background:#7d1d86;color:#fff;display:grid;place-items:center;font:700 16px/1 Georgia,serif}
        .aviso b{font-weight:700}
        label{display:block;margin:16px 0 8px;font-weight:700;font-size:15px;color:#1d2440}
        .campo{position:relative}
        .campo>svg{position:absolute;left:16px;top:50%;width:18px;height:18px;transform:translateY(-50%);color:#3a3f55;pointer-events:none}
        input{width:100%;padding:13px 46px 13px 48px;border:1px solid #d9d4e0;border-radius:10px;background:#fff;font:inherit;color:#1c2532}
        input::placeholder{color:#8a8ea0}
        input:focus{outline:none;border-color:#a81b9c;box-shadow:0 0 0 3px rgba(168,27,156,.15)}
        .ver{position:absolute;right:8px;top:50%;transform:translateY(-50%);width:34px;height:34px;border:0;background:none;border-radius:8px;color:#3a3f55;cursor:pointer;display:grid;place-items:center;padding:0;margin:0}
        .ver:hover{background:#f3eef5}.ver.on .risco{display:none}.ver svg{width:20px;height:20px}
        .entrar{display:flex;align-items:center;justify-content:center;gap:12px;width:100%;margin-top:26px;padding:15px;border:0;border-radius:12px;background:linear-gradient(90deg,#76197f,#9b1c95);color:#fff;font:inherit;font-size:16px;font-weight:700;cursor:pointer;box-shadow:0 6px 16px rgba(125,29,134,.25);transition:filter .15s}
        .entrar:hover{filter:brightness(1.08)}.entrar svg{width:22px;height:22px}
        .error{color:#a1251e;margin-top:14px;font-size:14px}
        @media (min-width:981px) and (max-height:860px){
            .pagina{padding-top:16px;padding-bottom:16px}
            .card{padding-top:26px;padding-bottom:38px}
            .logo .cmfrp{width:min(100%,250px)}
            .camiao{width:50px;margin-top:12px}
            h1{margin:8px 0 8px;font-size:21px}.aviso{margin:16px 0 8px;padding:12px 16px}
            label{margin:10px 0 6px}input{padding-top:10px;padding-bottom:10px}.entrar{margin-top:18px;padding:12px}
        }
        @media (max-width:980px){
            .pagina{grid-template-columns:1fr;justify-items:center;padding:28px 16px}
            .marca{margin:0;justify-self:center}.marca img{width:240px}
            .card{max-width:560px;padding:36px 24px 26px}
            .logo .cmfrp{width:min(100%,240px)}
        }
    </style>
</head>
<body>
<div class="fundo" aria-hidden="true">
    <div class="quadro q-monstros"></div>
</div>
<div class="pagina">
    <div class="marca"><img src="{{ asset('assets/media/logos/funchal_pt_municipio_branco.png') }}" alt="Município do Funchal"></div>
    <main class="card">
        @if ($ag)
        <div class="logo aud"><img src="{{ asset('assets/media/logos/cmf_caixa.png') }}" alt="CMF"><span class="nome"><small>Guia de apoio</small><b>ao atendimento</b></span></div>
        <svg class="camiao" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 14c3.5-1.4 7-1.2 10.5.9v12.6c-3.5-2.1-7-2.3-10.5-.9z"/><path d="M23.5 14c-3.5-1.4-7-1.2-10.5.9v12.6c3.5-2.1 7-2.3 10.5-.9z"/><path d="M19.6 2.5h8.6a1.8 1.8 0 0 1 1.8 1.8v5.2a1.8 1.8 0 0 1-1.8 1.8h-4.6l-2.9 2.4v-2.4h-1.1a1.8 1.8 0 0 1-1.8-1.8V4.3a1.8 1.8 0 0 1 1.8-1.8z"/><path d="M21.4 5.9h5M21.4 8h3.2"/></svg>
        <h1>Seja bem-vindo ao<br>ATEND.guia!</h1>
        <p class="sub">Assuntos<span>|</span>Informações<span>|</span>Lista Telefónica</p>
        @elseif ($aud)
        <div class="logo aud"><img src="{{ asset('assets/media/logos/cmf_caixa.png') }}" alt="CMF"><span class="nome"><small>Audiências</small><b>Reunião Pública</b></span></div>
        <svg class="camiao" viewBox="-12 0 64 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="20" cy="10.5" r="4"/><path d="M12 26a8 8 0 0 1 16 0"/><circle cx="8.5" cy="14" r="3"/><path d="M3 26a6 6 0 0 1 9.5-4.8"/><circle cx="31.5" cy="14" r="3"/><path d="M37 26a6 6 0 0 0-9.5-4.8"/><path d="M6 33c8 5 20 5 28 0"/></svg>
        <h1>Seja bem-vindo à área de gestão<br>Audiências e Reunião Pública!</h1>
        <p class="sub">Pedidos<span>|</span>Audiências<span>|</span>Reunião Pública<span>|</span>Estatísticas</p>
        @else
        <div class="logo"><img class="cmfrp" src="{{ asset('assets/media/logos/cmf_remocoes_a_pedido.png') }}" alt="CMF · Remoções a Pedido"></div>
        <svg class="camiao" viewBox="0 0 64 40" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12h12M5 19h11M2 26h10"/><path d="M20 6h23v24H20zM43 14h9l8 8v8H43"/><circle cx="28" cy="32" r="4" fill="#fff"/><circle cx="52" cy="32" r="4" fill="#fff"/><path d="M47 14v8h13"/></svg>
        <h1>Seja bem-vindo à área de gestão<br>Remoções a Pedido!</h1>
        <p class="sub">Agendamento<span>|</span>Agenda<span>|</span>Estatísticas</p>
        @endif
        <div class="aviso"><span class="ii" aria-hidden="true">i</span><span>Inicie sessão com as suas credenciais municipais:<br>o <b>mesmo utilizador</b> e palavra-passe do computador.</span></div>
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            @if ($aud)
                <input type="hidden" name="destino" value="audiencias">
            @elseif ($ag)
                <input type="hidden" name="destino" value="atend-guia">
            @endif
            <label for="username">Utilizador</label>
            <div class="campo">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="7.5" r="4.5"/><path d="M3 21a9 9 0 0 1 18 0z"/></svg>
                <input id="username" name="username" autocomplete="username" value="{{ old('username') }}" placeholder="Insira o seu utilizador" required autofocus>
            </div>
            <label for="password">Palavra-passe</label>
            <div class="campo">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 10V7a5 5 0 0 1 10 0v3h1a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2zm2 0h6V7a3 3 0 0 0-6 0z"/></svg>
                <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Insira a sua palavra-passe" required>
                <button type="button" class="ver" id="verPasse" aria-label="Mostrar a palavra-passe" title="Mostrar a palavra-passe"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path class="risco" d="M3 3l18 18"/></svg></button>
            </div>
            @if ($errors->any()) <div class="error" role="alert">{{ $errors->first() }}</div> @endif
            <button type="submit" class="entrar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>Iniciar sessão</button>
        </form>
    </main>
</div>
<script>
    (() => {
        const p = document.getElementById('password'), v = document.getElementById('verPasse');
        v.addEventListener('click', () => {
            const mostrar = p.type === 'password';
            p.type = mostrar ? 'text' : 'password';
            v.classList.toggle('on', mostrar);
            v.setAttribute('aria-label', mostrar ? 'Esconder a palavra-passe' : 'Mostrar a palavra-passe');
            v.title = v.getAttribute('aria-label');
        });
    })();
</script>
</body>
</html>
