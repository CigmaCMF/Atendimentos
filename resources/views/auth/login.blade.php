<!doctype html>
<html lang="pt-PT">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Iniciar sessão · Remoções a Pedido</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f2f4f7;color:#1c2532;font:15px system-ui,-apple-system,"Segoe UI",sans-serif}.card{width:min(420px,calc(100% - 32px));padding:32px;background:#fff;border:1px solid #dfe4ea;border-radius:12px;box-shadow:0 8px 32px #16243d12}h1{margin:0;color:#16243d;font-size:22px}.muted{margin:8px 0 24px;color:#667385}.field{display:block;margin:16px 0 6px;font-weight:600}input{width:100%;padding:12px;border:1px solid #c9d1dc;border-radius:6px;font:inherit}button{width:100%;margin-top:22px;padding:12px;border:0;border-radius:6px;background:#2a7090;color:white;font:inherit;font-weight:700;cursor:pointer}.error{color:#a1251e;margin-top:14px;font-size:14px}
    </style>
</head>
<body>
<main class="card">
    <h1>Remoções a Pedido</h1>
    <p class="muted">Inicie sessão com as suas credenciais municipais.</p>
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label class="field" for="username">Utilizador</label>
        <input id="username" name="username" autocomplete="username" value="{{ old('username') }}" required autofocus>
        <label class="field" for="password">Palavra-passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        @if ($errors->any()) <div class="error" role="alert">{{ $errors->first() }}</div> @endif
        <button type="submit">Entrar</button>
    </form>
</main>
</body>
</html>
