<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationDataService
{
    public const RESOURCES = [
        'feriados' => ['table' => 'holidays', 'fields' => ['data' => 'holiday_date', 'desc' => 'description'], 'admin' => true],
        'utilizadores' => ['table' => 'operators', 'fields' => ['utilizador' => 'username', 'nome' => 'name', 'email' => 'email'], 'admin' => true],
        'impressoes' => ['table' => 'print_logs', 'fields' => ['data' => 'printed_date', 'em' => 'printed_at', 'ficheiro' => 'file_name', 'onde' => 'location', 'por' => 'operator_name'], 'admin' => false],
        'alertas' => ['table' => 'announcements', 'fields' => ['texto' => 'message', 'inicio' => 'starts_on', 'fim' => 'ends_on', 'importante' => 'important', 'autor' => 'author_login', 'autorNome' => 'author_name', 'criado' => 'created_at'], 'admin' => false],
    ];

    public const CONFIG_KEYS = ['agendaDesde', 'agendaAte', 'limiteDia', 'precoAno', 'precoPart', 'precoEmp', 'txtNotas', 'txtNaoRecolhe', 'txtEspecificidades', 'linkOperadores', 'pastaFolhasTxt', 'apiAuto'];

    public const CONFIG_RULES = [
        'agendaDesde' => ['sometimes', 'date_format:Y-m-d'], 'agendaAte' => ['sometimes', 'date_format:Y-m-d'],
        'limiteDia' => ['sometimes', 'integer', 'min:1', 'max:6'], 'apiAuto' => ['sometimes', 'boolean'],
        'precoPart' => ['sometimes', 'numeric', 'min:0', 'max:100000'], 'precoEmp' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
        'precoAno' => ['sometimes', 'string', 'max:20'], 'linkOperadores' => ['sometimes', 'nullable', 'url:http,https', 'max:2000'],
        'pastaFolhasTxt' => ['sometimes', 'nullable', 'string', 'max:2000'],
        'txtNotas' => ['sometimes', 'nullable', 'string', 'max:4000000'], 'txtNaoRecolhe' => ['sometimes', 'nullable', 'string', 'max:4000000'], 'txtEspecificidades' => ['sometimes', 'nullable', 'string', 'max:4000000'],
    ];

    public function __construct(private AgendaService $agenda) {}

    public function resource(string $resource, ?string $date = null, ?int $limit = null, ?array $keys = null): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        $definition = self::RESOURCES[$resource];

        $query = DB::table($definition['table'])->whereNotNull('record_key');
        if ($keys !== null) {
            $query->whereIn('record_key', $keys);
        }
        if ($resource === 'impressoes') {
            $query->when($date, fn ($q) => $q->where('printed_date', $date))->orderByDesc('printed_at')->orderByDesc('id');
        } else {
            $query->orderBy('id');
        }
        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(function (object $row) use ($definition): array {
            $result = ['id' => $row->record_key ?? (string) $row->id, '_version' => (int) $row->row_version];
            foreach ($definition['fields'] as $name => $column) {
                $result[$name] = $row->$column ?? '';
            }

            return $result;
        })->all();
    }

    public function mutate(string $resource, array $operations, User $actor): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        $definition = self::RESOURCES[$resource];
        abort_if($definition['admin'] && ! $actor->isAdministrator(), 403, 'Acesso reservado a Administradores.');

        return DB::transaction(function () use ($resource, $definition, $operations, $actor): array {
            $lock = DB::table('application_settings')->where('key', 'system.data_lock');
            ($definition['admin'] ? $lock->lockForUpdate() : $lock->sharedLock())->first();
            $table = $definition['table'];
            foreach ($operations as $operation) {
                $row = DB::table($table)->where('record_key', $operation['id'])->lockForUpdate()->first();
                if ($operation['type'] === 'create') {
                    abort_if($row !== null, 409, 'Este registo já existe.');
                } else {
                    abort_if(! $row || (int) $row->row_version !== (int) ($operation['version'] ?? 0), 409, 'O registo foi alterado noutra sessão. Recarregue os dados.');
                }
                if ($operation['type'] === 'delete') {
                    DB::table($table)->where('id', $row->id)->delete();
                } else {
                    $input = $operation['data'] ?? [];
                    $values = [];
                    foreach ($definition['fields'] as $name => $column) {
                        if (array_key_exists($name, $input)) {
                            $values[$column] = $input[$name] === '' ? null : $input[$name];
                        }
                    }
                    if ($resource === 'alertas') {
                        unset($values['created_at'], $values['author_login'], $values['author_name']);
                        if (! $row) {
                            $values += ['author_login' => $actor->username, 'author_name' => $actor->name, 'created_by_user_id' => $actor->id];
                        }
                    }
                    if ($resource === 'impressoes') {
                        $values['printed_at'] = now();
                        $values['operator_name'] = $actor->username;
                        $values['user_id'] = $actor->id;
                    }
                    $next = array_merge($row ? (array) $row : [], $values);
                    if ($resource === 'feriados' && (empty($next['holiday_date']) || empty($next['description']))) {
                        throw ValidationException::withMessages(['data' => 'Indique a data e a descrição do feriado.']);
                    }
                    if ($resource === 'feriados' && DB::table($table)->where('holiday_date', $next['holiday_date'])->when($row, fn ($query) => $query->where('id', '!=', $row->id))->exists()) {
                        throw ValidationException::withMessages(['data' => 'Este feriado já existe.']);
                    }
                    if ($resource === 'utilizadores' && empty($next['username'])) {
                        throw ValidationException::withMessages(['utilizador' => 'Indique o login.']);
                    }
                    if ($resource === 'alertas' && empty(trim((string) ($next['message'] ?? '')))) {
                        throw ValidationException::withMessages(['texto' => 'Escreva a mensagem do alerta.']);
                    }
                    if ($resource === 'alertas' && ! empty($next['starts_on']) && ! empty($next['ends_on']) && $next['ends_on'] < $next['starts_on']) {
                        throw ValidationException::withMessages(['fim' => 'A data final deve ser posterior à data inicial.']);
                    }
                    $values += ['record_key' => $operation['id'], 'row_version' => ($row?->row_version ?? 0) + 1, 'updated_at' => now()];
                    if ($row) {
                        DB::table($table)->where('id', $row->id)->update($values);
                    } else {
                        DB::table($table)->insert($values + ['created_at' => now()]);
                    }
                }
                $this->agenda->changed($resource, $operation['id']);
            }
            $this->audit($actor, $resource.'.updated', ['count' => count($operations)]);

            return ['data' => $this->resource($resource, keys: array_column($operations, 'id')), 'revision' => $this->agenda->revision()];
        }, attempts: 3);
    }

    public function configure(array $changes, array $versions, User $actor): array
    {
        abort_unless($actor->isAdministrator(), 403, 'Acesso reservado a Administradores.');
        abort_if(array_diff(array_keys($changes), self::CONFIG_KEYS) !== [], 422, 'Parâmetro de configuração inválido.');

        return DB::transaction(function () use ($changes, $versions, $actor): array {
            DB::table('application_settings')->where('key', 'system.data_lock')->lockForUpdate()->first();
            foreach ($changes as $key => $value) {
                $current = DB::table('application_settings')->where('key', $key)->lockForUpdate()->first();
                abort_if($current && (int) $current->row_version !== (int) ($versions[$key] ?? 0), 409, 'A configuração foi alterada noutra sessão. Recarregue os dados.');
                DB::table('application_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => ($current?->row_version ?? 0) + 1, 'updated_by_user_id' => $actor->id, 'created_at' => $current?->created_at ?? now(), 'updated_at' => now()]);
            }
            $config = $this->agenda->settings();
            if (($config['agendaDesde'] ?? '') > ($config['agendaAte'] ?? '9999')) {
                throw ValidationException::withMessages(['agendaAte' => 'A data final deve ser posterior à data inicial.']);
            }
            $this->agenda->changed('settings');
            $this->audit($actor, 'settings.updated', ['keys' => array_keys($changes)]);

            return ['config' => array_intersect_key($this->agenda->settings(), array_flip(self::CONFIG_KEYS)), 'versions' => $this->settingVersions(), 'revision' => $this->agenda->revision()];
        });
    }

    public function settingVersions(): array
    {
        return DB::table('application_settings')->whereIn('key', self::CONFIG_KEYS)->pluck('row_version', 'key')->all();
    }

    public function audit(User $actor, string $action, array $metadata = []): void
    {
        DB::table('audit_logs')->insert(['actor_user_id' => $actor->id, 'action' => $action, 'ip_address' => request()->ip(), 'metadata' => json_encode($metadata, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}
