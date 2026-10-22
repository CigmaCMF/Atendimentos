<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ManagementPageController extends Controller
{
    public function __invoke(Request $request, ?string $key = null): View
    {
        $user = $request->user();
        $view = match ($request->route()->getName()) {
            'management.agenda' => 'agenda',
            'management.statistics' => 'estatisticas',
            'management.information' => 'info',
            'management.settings' => 'dados',
            'management.record' => 'reg',
            default => 'novo',
        };
        abort_if($view === 'dados' && ! $user->isAdministrator(), 403);
        $rules = match ($view) {
            'agenda' => ['modo' => ['sometimes', 'in:dia,mes,lista'], 'data' => ['sometimes', 'date_format:Y-m-d'], 'mes' => ['sometimes', 'date_format:Y-m'], 'q' => ['sometimes', 'nullable', 'string', 'max:200'], 'estado' => ['sometimes', 'nullable', 'string', 'max:40'], 'periodo' => ['sometimes', 'in:todos,futuros,passados'], 'page' => ['sometimes', 'integer', 'min:1']],
            'estatisticas' => ['ano' => ['sometimes', 'regex:/^(all|\d{4})$/'], 'mes' => ['sometimes', 'regex:/^(0[1-9]|1[0-2])$/']],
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
        $allowedPaths = ['/', '/agenda', '/estatisticas', '/precos-regras', '/configuracao'];
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || ! in_array($parts['path'] ?? '', $allowedPaths, true) || str_starts_with($returnUrl, '//') || strlen($returnUrl) > 2000) {
            $returnUrl = route('management.agenda', [], false);
        }

        return view('gestion', [
            'appUser' => ['utilizador' => $user->username ?: $user->email ?: (string) $user->id, 'nome' => $user->name, 'email' => $user->email, 'isAdministrator' => $user->isAdministrator()],
            'appPage' => ['view' => $view, 'params' => $params, 'returnUrl' => $returnUrl],
            'appRoutes' => [
                'novo' => route('management.create', [], false),
                'agenda' => route('management.agenda', [], false),
                'estatisticas' => route('management.statistics', [], false),
                'info' => route('management.information', [], false),
                'dados' => route('management.settings', [], false),
                'reg' => route('management.record', ['key' => '__KEY__'], false),
            ],
        ]);
    }
}
