<?php

use App\Http\Controllers\AtendGuiaController;
use App\Http\Controllers\AudienciasController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\GuiaoCidadaoController;
use App\Http\Controllers\ManagementPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/* Entrada do portal https://atendimento.funchal.pt/ : acesso às áreas Remoções a Pedido, Audiências, ATEND.guia e Guião (página pública, só com ligações) */
Route::view('/', 'portal')->name('portal');

Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::get('/audiencias/login', [LoginController::class, 'createAudiencias'])->name('audiencias.login');
Route::get('/atend-guia/login', [LoginController::class, 'createAtendGuia'])->name('atend.guia.login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    /* Remoções a Pedido: https://atendimento.funchal.pt/remocao-pedido */
    Route::prefix('remocao-pedido')->group(function () {
        Route::get('/', ManagementPageController::class)->name('management.create');
        Route::get('/pedidos', ManagementPageController::class)->name('management.requests');
        Route::get('/agenda', ManagementPageController::class)->name('management.agenda');
        Route::get('/estatisticas', ManagementPageController::class)->name('management.statistics');
        Route::get('/precos-regras', ManagementPageController::class)->name('management.information');
        Route::get('/configuracao', ManagementPageController::class)->name('management.settings');
        Route::get('/campanhas', ManagementPageController::class)->name('management.campaigns');
        Route::get('/registos/{key}', ManagementPageController::class)->where('key', '[A-Za-z0-9_-]+')->name('management.record');
    });

    /* Gestão de Audiências / Reunião Pública: página e pasta de dados da equipa no servidor (substitui a pasta partilhada da rede) */
    Route::get('/audiencias', [AudienciasController::class, 'show'])->name('audiencias');
    Route::get('/audiencias/fs', [AudienciasController::class, 'index']);
    Route::get('/audiencias/fs/stat', [AudienciasController::class, 'stat']);
    Route::get('/audiencias/fs/file', [AudienciasController::class, 'read']);
    Route::put('/audiencias/fs/file', [AudienciasController::class, 'write'])->middleware('throttle:600,1');
    Route::post('/audiencias/fs/dir', [AudienciasController::class, 'makeDirectory']);
    Route::delete('/audiencias/fs', [AudienciasController::class, 'destroy'])->middleware('throttle:300,1');
    Route::post('/audiencias/email', [AudienciasController::class, 'sendEmail'])->middleware('throttle:20,1');

    /* ATEND.guia (guia de apoio ao atendimento): página e dados no servidor (substitui a pasta partilhada da rede) */
    Route::get('/atend-guia', [AtendGuiaController::class, 'show'])->name('atend.guia');
    Route::get('/atend-guia/fs', [AtendGuiaController::class, 'index']);
    Route::get('/atend-guia/fs/stat', [AtendGuiaController::class, 'stat']);
    Route::get('/atend-guia/fs/file', [AtendGuiaController::class, 'read']);
    Route::put('/atend-guia/fs/file', [AtendGuiaController::class, 'write'])->middleware('throttle:600,1');
    Route::post('/atend-guia/fs/dir', [AtendGuiaController::class, 'makeDirectory']);
    Route::delete('/atend-guia/fs', [AtendGuiaController::class, 'destroy'])->middleware('throttle:300,1');
    Route::get('/atend-guia/perfis', [AtendGuiaController::class, 'profiles']);
    Route::put('/atend-guia/perfis', [AtendGuiaController::class, 'updateProfiles'])->middleware('throttle:30,1');
});

/* Painel de manutenção: Basic Auth + HTTPS + whitelist de ações; executa scripts/maintenance.sh sem shell */
Route::match(['get', 'post'], '/maintenance', function (Request $request) {
    $config = config('maintenance');
    $log = Log::channel('maintenance');

    abort_unless($config['enabled'] && $config['password'] !== '', 404);
    abort_unless(app()->environment(['local', 'testing']) || $request->isSecure() || strtolower((string) $request->header('X-Forwarded-Proto')) === 'https', 403, 'HTTPS obrigatório.');

    $userOk = hash_equals($config['username'], (string) $request->getUser());
    $passOk = hash_equals($config['password'], (string) $request->getPassword());
    if (! ($userOk && $passOk)) {
        $log->warning('maintenance.auth_failed', ['ip' => $request->ip()]);

        return response('Autenticação necessária.', 401, ['WWW-Authenticate' => 'Basic realm="Manutenção", charset="UTF-8"']);
    }

    if ($request->isMethod('post')) {
        $action = $request->validate(['action' => ['required', 'string', Rule::in(array_keys($config['actions']))]])['action'];
        $command = 'bash scripts/maintenance.sh '.$action;
        $lock = Cache::store('file')->lock('maintenance-run', 600 + 30);
        $result = ['action' => $action, 'label' => $config['actions'][$action]['label'], 'success' => false, 'exit_code' => null, 'output' => ''];

        if (! $lock->get()) {
            $result['output'] = 'Já existe uma operação de manutenção em curso. Tente novamente em instantes.';
            $log->warning('maintenance.locked', ['ip' => $request->ip(), 'action' => $action]);
        } else {
            $start = microtime(true);
            try {
                $process = new Process(['bash', 'scripts/maintenance.sh', $action], base_path(), null, null, $config['actions'][$action]['timeout'] ?? $config['timeout']);
                $process->run();
                $result['exit_code'] = $process->getExitCode();
                $result['success'] = $process->isSuccessful();
                $result['output'] = trim($process->getOutput()."\n".($process->getErrorOutput() !== '' ? "[stderr]\n".$process->getErrorOutput() : ''));
            } catch (ProcessTimedOutException) {
                $result['output'] = 'Tempo limite excedido.';
            } finally {
                $lock->release();
            }
            $log->info('maintenance.run', [
                'ip' => $request->ip(),
                'user' => $request->getUser(),
                'command' => $command,
                'exit_code' => $result['exit_code'],
                'duration_s' => round(microtime(true) - $start, 2),
                'output' => mb_substr($result['output'], 0, 20000),
            ]);
        }

        return redirect()->route('maintenance')->with('result', $result);
    }

    return view('maintenance', ['actions' => $config['actions'], 'result' => session('result')]);
})->middleware('throttle:20,1')->name('maintenance');

/* endereços antigos das Remoções a Pedido (favoritos e ligações já guardadas) passam para /remocao-pedido */
Route::get('/{pagina}', function (Request $request, string $pagina) {
    $query = $request->getQueryString();

    return redirect('/remocao-pedido/'.$pagina.($query ? '?'.$query : ''), 301);
})->where('pagina', 'pedidos|agenda|estatisticas|precos-regras|configuracao|campanhas|registos/[A-Za-z0-9_-]+');

Route::get('/pedido', function () {
    return view('public-request');
})->name('public.request.form');

/* Guião de Apoio ao Cidadão (espaço digital da Loja do Munícipe): página HTML autónoma, aberta sem sessão iniciada.
   As alterações feitas no próprio guião (botão Editar) são gravadas no servidor e ficam para todos. */
Route::get('/guiao-cidadao', [GuiaoCidadaoController::class, 'show'])->name('guiao.cidadao');
