<!DOCTYPE html>
<html lang="pt-PT">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Manutenção</title>
<style>
*{box-sizing:border-box}
body{margin:0;font:15px/1.5 system-ui,sans-serif;background:#f3f4f6;color:#111827}
header{background:#111827;color:#fff;padding:16px 20px}
header h1{margin:0 0 4px;font-size:20px}
header p{margin:0;color:#9ca3af;font-size:13px}
main{max-width:1000px;margin:0 auto;padding:20px;display:grid;gap:16px}
.grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}
section{background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:16px}
section h2{margin:0 0 12px;font-size:16px}
form{margin:0 0 8px}
button{width:100%;padding:10px 12px;border:1px solid #2563eb;border-radius:6px;background:#2563eb;color:#fff;font:inherit;cursor:pointer;text-align:left}
button:hover{filter:brightness(1.1)}
button.danger{background:#dc2626;border-color:#dc2626}
button small{display:block;font:12px ui-monospace,monospace;opacity:.8}
.status{margin:0 0 8px;padding:10px 12px;border-radius:6px;font-weight:600}
.ok{background:#dcfce7;color:#166534}
.fail{background:#fee2e2;color:#991b1b}
pre{margin:0;padding:14px;background:#0b1220;color:#d1fae5;border-radius:6px;overflow:auto;max-height:480px;font:13px/1.45 ui-monospace,monospace;white-space:pre-wrap;word-break:break-word}
.err{color:#fca5a5}
</style>
</head>
<body>
<header>
    <h1>Painel de manutenção</h1>
    <p>{{ config('app.name') }} · ambiente: {{ app()->environment() }} · Laravel {{ app()->version() }}</p>
    <form method="post" action="{{ route('logout') }}" style="margin-top:8px">@csrf<button type="submit" style="width:auto;padding:4px 10px;font-size:13px;background:#374151;border-color:#374151">Terminar sessão ({{ auth()->user()->username }})</button></form>
</header>
<main>
    <div class="grid">
        @foreach (['database' => 'Base de dados', 'application' => 'Aplicação'] as $group => $title)
            <section>
                <h2>{{ $title }}</h2>
                @foreach ($actions as $key => $action)
                    @if ($action['group'] === $group)
                        <form method="post" action="{{ route('maintenance') }}" @if ($action['confirm']) onsubmit="return confirm(@js($action['confirm']))" @endif>
                            @csrf
                            <input type="hidden" name="action" value="{{ $key }}">
                            <button type="submit" @class(['danger' => in_array($key, ['rollback'])])>{{ $action['label'] }}<small>{{ $action['command'] }}</small></button>
                        </form>
                    @endif
                @endforeach
            </section>
        @endforeach
    </div>

    <section>
        <h2>Consola</h2>
        @if ($errors->any())
            <p class="status fail">{{ $errors->first() }}</p>
        @endif
        @if ($result)
            <p class="status {{ $result['success'] ? 'ok' : 'fail' }}">{{ $result['label'] }}: {{ $result['success'] ? 'sucesso' : 'falhou' }} · código de saída {{ $result['exit_code'] ?? 'n/d' }}</p>
            <pre>{{ $result['output'] !== '' ? $result['output'] : '(sem saída)' }}</pre>
        @else
            <pre>Escolha uma ação. A saída aparece aqui.</pre>
        @endif
    </section>
</main>
</body>
</html>
