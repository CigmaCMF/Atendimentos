<?php

namespace App\Http\Controllers;

use App\Services\SystemStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ManagementPageController extends Controller
{
    /**
     * Pages already separated into their own Blade view. The others still render the shared gestion view.
     *
     * @var array<string, string>
     */
    private const PAGE_VIEWS = [
        'estatisticas' => 'gestion.estatisticas',
    ];

    public function __invoke(Request $request, ?string $key = null): View
    {
        $user = $request->user();
        $view = match ($request->route()->getName()) {
            'management.requests' => 'pedidos',
            'management.agenda' => 'agenda',
            'management.statistics' => 'estatisticas',
            'management.information' => 'info',
            'management.settings' => 'dados',
            'management.campaigns' => 'campanhas',
            'management.record' => 'reg',
            default => 'novo',
        };
        abort_if($view === 'dados' && ! $user->isAdministrator(), 403);
        $rules = match ($view) {
            'dados' => ['secao' => ['sometimes', 'in:base-dados,utilizadores,integracoes,modelos'], 'modelo' => ['sometimes', 'in:email,sms,assinaturas,precos']],
            'pedidos' => ['q' => ['sometimes', 'nullable', 'string', 'max:200'], 'estado' => ['sometimes', 'nullable', 'in:confirmed,completed,not_completed,cancelled'], 'notificacao' => ['sometimes', 'nullable', 'in:waiting,pending,notified,failed,none'], 'canal' => ['sometimes', 'nullable', 'in:1,2,3'], 'desde' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'ate' => ['sometimes', 'nullable', 'date_format:Y-m-d'], 'page' => ['sometimes', 'integer', 'min:1']],
            'agenda' => ['modo' => ['sometimes', 'in:dia,mes,lista'], 'data' => ['sometimes', 'date_format:Y-m-d'], 'mes' => ['sometimes', 'date_format:Y-m'], 'q' => ['sometimes', 'nullable', 'string', 'max:200'], 'estado' => ['sometimes', 'nullable', 'string', 'max:40'], 'periodo' => ['sometimes', 'in:todos,futuros,passados'], 'page' => ['sometimes', 'integer', 'min:1']],
            'estatisticas' => ['ano' => ['sometimes', 'regex:/^(all|\d{4})$/'], 'mes' => ['sometimes', 'regex:/^(0[1-9]|1[0-2])$/'], 'base' => ['sometimes', 'in:servico,registo']],
            'novo' => ['dia' => ['sometimes', 'date_format:Y-m-d'], 'horario' => ['sometimes', 'regex:/^(0[89]|1[0-3]):00 - (09|1[0-4]):00$/'], 'mes' => ['sometimes', 'date_format:Y-m']],
            default => [],
        };
        $validator = Validator::make($request->query(), $rules);
        abort_if($validator->fails(), 400, 'Os parâmetros da página são inválidos.');
        $params = $validator->validated();
        if ($view === 'reg') {
            $params['id'] = $key;
        }
        $returnUrl = $request->query('voltar');
        $returnUrl = is_string($returnUrl) ? $returnUrl : route('management.agenda', [], false);
        $parts = parse_url($returnUrl);
        $allowedPaths = array_map(fn (string $name) => route($name, [], false), ['management.create', 'management.requests', 'management.agenda', 'management.statistics', 'management.information', 'management.settings', 'management.campaigns']);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || ! in_array($parts['path'] ?? '', $allowedPaths, true) || str_starts_with($returnUrl, '//') || strlen($returnUrl) > 2000) {
            $returnUrl = route('management.agenda', [], false);
        }

        return view(self::PAGE_VIEWS[$view] ?? 'gestion', [
            'appUser' => $user->applicationProfile(),
            /* aviso aos administradores, na página das configurações, quando há alterações à base de dados por aplicar no servidor (php artisan migrate) */
            'appMaintenance' => $view === 'dados' && $user->isAdministrator() ? ['migracoesPendentes' => app(SystemStatusService::class)->pendingMigrations()] : null,
            'appPage' => ['view' => $view, 'params' => $params, 'returnUrl' => $returnUrl],
            'appRoutes' => [
                'novo' => route('management.create', [], false),
                'pedidos' => route('management.requests', [], false),
                'agenda' => route('management.agenda', [], false),
                'estatisticas' => route('management.statistics', [], false),
                'info' => route('management.information', [], false),
                'dados' => route('management.settings', [], false),
                'campanhas' => route('management.campaigns', [], false),
                'reg' => route('management.record', ['key' => '__KEY__'], false),
            ],
        ]);
    }
}
