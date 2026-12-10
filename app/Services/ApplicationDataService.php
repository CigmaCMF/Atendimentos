<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplicationDataService
{
    public const RESOURCES = [
        'feriados' => ['table' => 'holidays', 'fields' => ['data' => 'holiday_date', 'desc' => 'description'], 'admin' => true],
        'utilizadores' => ['table' => 'users', 'fields' => ['utilizador' => 'username', 'nome' => 'name', 'email' => 'email'], 'admin' => true],
        'impressoes' => ['table' => 'print_logs', 'fields' => ['data' => 'printed_date', 'em' => 'printed_at', 'ficheiro' => 'file_name', 'onde' => 'location', 'por' => 'actor_username', 'documento' => 'document_id'], 'admin' => false],
        'alertas' => ['table' => 'announcements', 'fields' => ['texto' => 'message', 'inicio' => 'starts_on', 'fim' => 'ends_on', 'importante' => 'important', 'autor' => 'actor_username', 'autorNome' => 'actor_name', 'criado' => 'created_at'], 'admin' => false],
    ];

    public const CONFIG_KEYS = ['agendaDesde', 'agendaAte', 'limiteDia', 'precoAno', 'precoPart', 'precoEmp', 'txtNotas', 'txtNaoRecolhe', 'txtEspecificidades', 'linkOperadores', 'pastaFolhasTxt', 'apiAuto', 'canais', 'residuos', 'residuosRever', 'smsAtivo'];

    public const CONFIG_RULES = [
        'agendaDesde' => ['sometimes', 'date_format:Y-m-d'], 'agendaAte' => ['sometimes', 'date_format:Y-m-d'],
        'limiteDia' => ['sometimes', 'integer', 'min:1', 'max:6'], 'apiAuto' => ['sometimes', 'boolean'], 'smsAtivo' => ['sometimes', 'boolean'],
        'precoPart' => ['sometimes', 'numeric', 'min:0', 'max:100000'], 'precoEmp' => ['sometimes', 'numeric', 'min:0', 'max:100000'],
        'precoAno' => ['sometimes', 'string', 'max:20'], 'linkOperadores' => ['sometimes', 'nullable', 'url:http,https', 'max:2000'],
        'pastaFolhasTxt' => ['sometimes', 'nullable', 'string', 'max:2000'],
        'canais' => ['sometimes', 'array', 'min:1', 'max:40'], 'canais.*' => ['required', 'string', 'max:60', 'distinct'], 'residuos' => ['sometimes', 'array', 'max:400'], 'residuos.*' => ['required', 'string', 'max:120', 'distinct'], 'residuosRever' => ['sometimes', 'array', 'max:400'], 'residuosRever.*' => ['required', 'string', 'max:120'],
        'txtNotas' => ['sometimes', 'nullable', 'string', 'max:4000000'], 'txtNaoRecolhe' => ['sometimes', 'nullable', 'string', 'max:4000000'], 'txtEspecificidades' => ['sometimes', 'nullable', 'string', 'max:4000000'],
    ];

    public function __construct(private AgendaService $agenda) {}

    public function resource(string $resource, ?string $date = null, ?int $limit = null, ?array $keys = null): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        $definition = self::RESOURCES[$resource];

        $query = DB::table($definition['table'].' as resource')->select('resource.*');
        if ($resource === 'utilizadores') {
            $query->where('is_operator', true);
        }
        if (in_array($resource, ['impressoes', 'alertas'], true)) {
            $foreignKey = $resource === 'impressoes' ? 'user_id' : 'created_by_user_id';
            $query->leftJoin('users as actor', 'actor.id', '=', 'resource.'.$foreignKey)
                ->addSelect('actor.username as actor_username', 'actor.name as actor_name');
        }
        if ($keys !== null) {
            $query->whereIn('resource.public_id', $keys);
        }
        if ($resource === 'impressoes') {
            $query->when($date, fn ($q) => $q->where('printed_date', $date))->orderByDesc('printed_at')->orderByDesc('resource.id');
        } else {
            $query->orderBy('resource.id');
        }
        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query->get()->map(function (object $row) use ($definition): array {
            $result = ['id' => $row->public_id ?? (string) $row->id, '_version' => (int) $row->row_version];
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
            $lock = DB::table('application_locks')->where('name', 'data');
            ($definition['admin'] ? $lock->lockForUpdate() : $lock->sharedLock())->first();
            $table = $definition['table'];
            foreach ($operations as $operation) {
                $row = DB::table($table)->where('public_id', $operation['id'])->lockForUpdate()->first();
                abort_if($resource === 'utilizadores' && $operation['type'] !== 'create' && $row && ! $row->is_operator, 409, 'O operador já foi removido do diretório.');
                if ($operation['type'] === 'create') {
                    abort_if($row !== null && ($resource !== 'utilizadores' || $row->is_operator), 409, 'Este registo já existe.');
                } else {
                    abort_if(! $row || (int) $row->row_version !== (int) ($operation['version'] ?? 0), 409, 'O registo foi alterado noutra sessão. Recarregue os dados.');
                }
                if ($operation['type'] === 'delete') {
                    if ($resource === 'utilizadores') {
                        DB::table($table)->where('id', $row->id)->update(['is_operator' => false, 'row_version' => $row->row_version + 1, 'updated_at' => now()]);
                    } else {
                        DB::table($table)->where('id', $row->id)->delete();
                    }
                } else {
                    $input = $operation['data'] ?? [];
                    $values = [];
                    foreach ($definition['fields'] as $name => $column) {
                        if (array_key_exists($name, $input)) {
                            $values[$column] = $input[$name] === '' ? null : $input[$name];
                        }
                    }
                    if ($resource === 'alertas') {
                        unset($values['created_at'], $values['actor_username'], $values['actor_name']);
                        if (! $row) {
                            $values['created_by_user_id'] = $actor->id;
                        }
                    }
                    if ($resource === 'impressoes') {
                        $values['printed_at'] = now();
                        unset($values['actor_username']);
                        $values['user_id'] = $actor->id;
                        $date = $values['printed_date'] ?? $row?->printed_date;
                        if ($date) {
                            DB::table('service_days')->insertOrIgnore(['date' => $date]);
                        }
                        $documentId = array_key_exists('document_id', $values) ? $values['document_id'] : $row?->document_id;
                        if ($documentId) {
                            abort_unless(DB::table('documents')->where('id', $documentId)->where('kind', 'service_sheet')->where('service_date', $date)->exists(), 422, 'Documento de impressão inválido.');
                        }
                    }
                    $next = array_merge($row ? (array) $row : [], $values);
                    if ($resource === 'feriados' && (empty($next['holiday_date']) || empty($next['description']))) {
                        throw ValidationException::withMessages(['data' => 'Indique a data e a descrição do feriado.']);
                    }
                    if ($resource === 'feriados' && DB::table($table)->where('holiday_date', $next['holiday_date'])->when($row, fn ($query) => $query->where('id', '!=', $row->id))->exists()) {
                        throw ValidationException::withMessages(['data' => 'Este feriado já existe.']);
                    }
                    if ($resource === 'utilizadores') {
                        $values['username'] = mb_strtolower(trim((string) ($next['username'] ?? '')));
                        if ($values['username'] === '') {
                            throw ValidationException::withMessages(['utilizador' => 'Indique o login.']);
                        }
                        abort_if($row && $values['username'] !== $row->username, 422, 'O login identifica a conta LDAP e não pode ser alterado.');
                        $account = User::query()->where('username', $values['username'])->lockForUpdate()->first();
                        abort_if($account && ($row ? $account->id !== $row->id : $account->is_operator), 409, 'Este login já existe no diretório.');
                        $row ??= $account;
                        $values['name'] = $next['name'] ?? $row?->name ?? $values['username'];
                        $values['is_operator'] = true;
                        $email = $values['email'] ?? $row?->email;
                        abort_if($email && User::query()->where('email', $email)->when($row, fn ($q) => $q->where('id', '!=', $row->id))->exists(), 422, 'Este email já pertence a outro utilizador.');
                    }
                    if ($resource === 'alertas' && empty(trim((string) ($next['message'] ?? '')))) {
                        throw ValidationException::withMessages(['texto' => 'Escreva a mensagem do alerta.']);
                    }
                    if ($resource === 'alertas' && ! empty($next['starts_on']) && ! empty($next['ends_on']) && $next['ends_on'] < $next['starts_on']) {
                        throw ValidationException::withMessages(['fim' => 'A data final deve ser posterior à data inicial.']);
                    }
                    $values += ['public_id' => $operation['id'], 'row_version' => ($row?->row_version ?? 0) + 1, 'updated_at' => now()];
                    if ($row) {
                        DB::table($table)->where('id', $row->id)->update($values);
                    } else {
                        DB::table($table)->insert($values + ['created_at' => now()]);
                    }
                }
                $this->agenda->changed();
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
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            foreach ($changes as $key => $value) {
                $current = DB::table('application_settings')->where('key', $key)->lockForUpdate()->first();
                abort_if($current && (int) $current->row_version !== (int) ($versions[$key] ?? 0), 409, 'A configuração foi alterada noutra sessão. Recarregue os dados.');
                DB::table('application_settings')->updateOrInsert(['key' => $key], ['value' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => ($current?->row_version ?? 0) + 1, 'updated_by_user_id' => $actor->id, 'created_at' => $current?->created_at ?? now(), 'updated_at' => now()]);
            }
            $config = $this->agenda->settings();
            if (($config['agendaDesde'] ?? '') > ($config['agendaAte'] ?? '9999')) {
                throw ValidationException::withMessages(['agendaAte' => 'A data final deve ser posterior à data inicial.']);
            }
            $this->agenda->changed();
            $this->audit($actor, 'settings.updated', ['keys' => array_keys($changes)]);

            return ['config' => array_intersect_key($this->agenda->settings(), array_flip(self::CONFIG_KEYS)), 'versions' => $this->settingVersions(), 'revision' => $this->agenda->revision()];
        });
    }

    /** Lista inicial de resíduos, usada enquanto ninguém alterar a lista (igual à do navegador). */
    public const DEFAULT_WASTE = [
        'Sofá', 'Sofá-cama', 'Cadeirão / poltrona', 'Cadeira', 'Mesa', 'Mesa de cabeceira', 'Colchão de casal', 'Colchão de solteiro',
        'Estrado / base de cama', 'Cama (estrutura)', 'Berço', 'Roupeiro', 'Cómoda', 'Armário', 'Estante', 'Móvel de TV', 'Secretária',
        'Frigorífico', 'Arca congeladora', 'Máquina de lavar roupa', 'Máquina de lavar loiça', 'Máquina de secar roupa', 'Fogão', 'Forno',
        'Micro-ondas', 'Esquentador', 'Termoacumulador', 'Televisor', 'Computador / monitor', 'Ar condicionado', 'Bicicleta',
        'Carrinho de bebé', 'Tapete', 'Porta', 'Madeiras / paletes (máx. 1,1 m³)',
    ];

    /** Qualquer colaborador acrescenta um resíduo à lista partilhada (guardada nas configurações; não precisa de migração). */
    public function addWasteType(string $name, User $actor): array
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $name));
        /* um resíduo de cada vez e sem quantidade: «2 × Cadeira» fica «Cadeira»; frases com vários objetos são recusadas */
        $name = trim((string) preg_replace('/^\d{1,3}\s*(?:[x×]\s*)?/iu', '', $name));
        abort_if($name === '', 422, 'Indique o nome do resíduo.');
        abort_if(preg_match('/[,;](?![^(]*\))/u', $name) === 1, 422, 'Indique um resíduo de cada vez (sem vírgulas).');
        abort_if(mb_strlen($name) > 60, 422, 'O nome do resíduo pode ter no máximo 60 caracteres.');
        abort_if(($reason = self::notAnObject($name)) !== null, 422, $reason);
        $name = mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1);

        return DB::transaction(function () use ($name, $actor): array {
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            $current = DB::table('application_settings')->where('key', 'residuos')->lockForUpdate()->first();
            $list = $current ? (array) json_decode($current->value, true) : self::DEFAULT_WASTE;
            $exists = collect($list)->first(fn ($item): bool => mb_strtolower(trim((string) $item)) === mb_strtolower($name));
            if ($exists === null) {
                abort_if(count($list) >= 400, 422, 'A lista de resíduos atingiu o limite de 400 resíduos.');
                $list[] = $name;
                DB::table('application_settings')->updateOrInsert(['key' => 'residuos'], ['value' => json_encode(array_values($list), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => ($current?->row_version ?? 0) + 1, 'updated_by_user_id' => $actor->id, 'created_at' => $current?->created_at ?? now(), 'updated_at' => now()]);
                $this->agenda->changed();
                $this->audit($actor, 'settings.waste_type_added', ['name' => $name]);
                /* acrescentado por quem não é administrador: fica «por rever» nas configurações */
                if (! $actor->isAdministrator()) {
                    $review = DB::table('application_settings')->where('key', 'residuosRever')->lockForUpdate()->first();
                    $pending = $review ? (array) json_decode($review->value, true) : [];
                    $pending[] = $name;
                    DB::table('application_settings')->updateOrInsert(['key' => 'residuosRever'], ['value' => json_encode(array_values(array_unique($pending)), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'row_version' => ($review?->row_version ?? 0) + 1, 'updated_by_user_id' => $actor->id, 'created_at' => $review?->created_at ?? now(), 'updated_at' => now()]);
                }
            }

            return ['nome' => $exists ?? $name, 'config' => array_intersect_key($this->agenda->settings(), array_flip(self::CONFIG_KEYS)), 'versions' => $this->settingVersions(), 'revision' => $this->agenda->revision()];
        });
    }

    /** palavras que indicam uma frase ou um pedido, e não o nome de um objeto */
    public const NOT_OBJECT_WORDS = ['pedido', 'pedidos', 'recolha', 'recolhas', 'recolher', 'lixo', 'lixos', 'residuo', 'residuos', 'municipe', 'municipes', 'para', 'que', 'quer', 'querem', 'precisa', 'precisam', 'solicita', 'solicitam', 'favor', 'varios', 'varias', 'diversos', 'diversas', 'etc', 'outros', 'outras', 'coisas', 'tem', 'pretende', 'porque', 'pois', 'morada', 'telefone', 'contacto'];

    /** devolve o motivo quando o texto não parece o nome de um objeto (null quando parece) */
    public static function notAnObject(string $name): ?string
    {
        $bare = trim((string) preg_replace('/\([^)]*\)/u', '', $name));
        $words = array_values(array_filter(preg_split('/[\s\/-]+/u', $bare) ?: [], fn (string $w): bool => $w !== '' && ! in_array(self::plain($w), ['de', 'da', 'do', 'das', 'dos', 'e', 'com', 'sem', 'em'], true)));
        foreach ($words as $word) {
            if (in_array(self::plain($word), self::NOT_OBJECT_WORDS, true)) {
                return '«'.$word.'» não faz parte do nome de um objeto. Escreva só o objeto (ex.: Sofá, Colchão); as informações sobre o pedido vão para «Outros detalhes do pedido».';
            }
        }
        if (mb_strlen($bare) > 40 || count($words) > 4) {
            return 'O nome do objeto deve ser curto (até 4 palavras e 40 caracteres). Informações sobre o pedido vão para «Outros detalhes do pedido».';
        }
        if (preg_match('/[.?!:]/u', $bare) === 1 || preg_match('/\d/u', $bare) === 1) {
            return 'O nome do objeto não pode ter números nem pontuação de frase. A quantidade escreve-se à frente (ex.: 3 cadeiras).';
        }

        return null;
    }

    private static function plain(string $text): string
    {
        return mb_strtolower((string) preg_replace('/\p{Mn}/u', '', \Normalizer::normalize($text, \Normalizer::FORM_D) ?: $text));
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
