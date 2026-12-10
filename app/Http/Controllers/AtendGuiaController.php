<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * ATEND.guia (guia de apoio ao atendimento): página HTML autónoma (resources/static/atend-guia.html).
 * Substitui a «pasta partilhada» da rede: os dados (Assuntos_Tratamento_dados.json), anexos e cópias de segurança
 * ficam numa pasta privada do servidor, acessível apenas a utilizadores com sessão iniciada.
 *
 * Perfis (perfis.json, na mesma pasta): os administradores editam tudo; os restantes utilizadores só podem alterar
 * a Lista Telefónica (data.lib.tel) e as Informações (data.info) — o servidor ignora qualquer outra alteração vinda deles.
 */
class AtendGuiaController extends Controller
{
    private const MAX_BYTES = 30 * 1024 * 1024;

    private const DATA_FILE = 'Assuntos_Tratamento_dados.json';

    private const PROFILES_FILE = 'perfis.json';

    /** Administrador inicial, enquanto ainda não houver perfis definidos (além dos administradores da aplicação). */
    private const INITIAL_ADMINS = ['iosofe'];

    public function show(Request $request): Response
    {
        $html = File::get(resource_path('static/atend-guia.html'));
        $user = $request->user();
        $config = json_encode([
            'base' => url('/atend-guia/fs'), 'perfis' => url('/atend-guia/perfis'), 'csrf' => csrf_token(), 'logout' => route('logout'),
            'utilizador' => $user?->username ?: $user?->email, 'nome' => $user?->name, 'email' => $user?->email, 'admin' => $this->isAdmin($user),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        $html = preg_replace('/<head>/i', '<head>'."\n".'<script>window.AG_SERVIDOR = '.$config.';</script>', $html, 1);

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** Lista de utilizadores com o perfil de cada um (só administradores). */
    public function profiles(Request $request): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403, 'Disponível apenas para administradores.');
        $admins = $this->admins();
        $users = User::query()->orderBy('name')->get(['username', 'name', 'email', 'active'])
            ->map(fn (User $u) => ['utilizador' => $u->username, 'nome' => $u->name, 'email' => $u->email, 'ativo' => (bool) $u->active, 'admin' => in_array(mb_strtolower((string) $u->username), $admins, true)]);

        return response()->json(['utilizadores' => $users->values()])->header('Cache-Control', 'no-store');
    }

    /** Define quem é administrador do ATEND.guia (só administradores; tem de ficar pelo menos um). */
    public function updateProfiles(Request $request): JsonResponse
    {
        abort_unless($this->isAdmin($request->user()), 403, 'Disponível apenas para administradores.');
        $data = $request->validate(['admins' => ['required', 'array', 'min:1', 'max:200'], 'admins.*' => ['string', 'max:100']]);
        $known = User::query()->pluck('username')->map(fn ($u) => mb_strtolower((string) $u))->all();
        $admins = array_values(array_unique(array_filter(array_map(fn ($u) => mb_strtolower(trim($u)), $data['admins']), fn ($u) => in_array($u, $known, true))));
        abort_if($admins === [], 422, 'Tem de existir pelo menos um administrador.');
        File::put($this->root().DIRECTORY_SEPARATOR.self::PROFILES_FILE, json_encode(['admins' => $admins, 'at' => now()->toIso8601String(), 'por' => $request->user()?->username], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        Log::info('atend-guia.perfis', ['admins' => $admins, 'user' => $request->user()?->id]);

        return response()->json(['admins' => $admins, 'eu' => $this->isAdmin($request->user())]);
    }

    /** Conteúdo de uma pasta: [{name, kind, size, mtime}] */
    public function index(Request $request): JsonResponse
    {
        $dir = $this->path($request, allowRoot: true);
        if (! is_dir($dir)) {
            return response()->json(['message' => 'Pasta inexistente.'], 404);
        }
        $items = [];
        foreach (scandir($dir) ?: [] as $name) {
            if ($name === '.' || $name === '..' || ($dir === $this->root() && $name === self::PROFILES_FILE)) {
                continue;
            }
            $full = $dir.DIRECTORY_SEPARATOR.$name;
            $items[] = is_dir($full) ? ['name' => $name, 'kind' => 'directory'] : ['name' => $name, 'kind' => 'file', 'size' => filesize($full), 'mtime' => $this->mtime($full), 'type' => $this->mime($full)];
        }

        return response()->json($items)->header('Cache-Control', 'no-store');
    }

    public function stat(Request $request): JsonResponse
    {
        $file = $this->path($request);
        if (! is_file($file)) {
            return response()->json(['message' => 'Ficheiro inexistente.'], 404);
        }

        return response()->json(['size' => filesize($file), 'mtime' => $this->mtime($file), 'type' => $this->mime($file)])->header('Cache-Control', 'no-store');
    }

    public function read(Request $request): BinaryFileResponse|JsonResponse
    {
        $file = $this->path($request);
        if (! is_file($file)) {
            return response()->json(['message' => 'Ficheiro inexistente.'], 404);
        }

        return response()->file($file, ['Content-Type' => $this->mime($file), 'X-Mtime' => (string) $this->mtime($file), 'Cache-Control' => 'no-store']);
    }

    public function write(Request $request): JsonResponse
    {
        $file = $this->path($request);
        $rel = $this->relative($file);
        $admin = $this->isAdmin($request->user());
        /* a cópia do próprio HTML que a página gravava na pasta partilhada não é necessária no servidor */
        if (str_ends_with(mb_strtolower($rel), '.html') || str_ends_with(mb_strtolower($rel), '.htm')) {
            return response()->json(['size' => 0, 'mtime' => (int) round(microtime(true) * 1000), 'ignorado' => true]);
        }
        $content = $request->getContent();
        abort_if(strlen($content) > self::MAX_BYTES, 413, 'O ficheiro excede o tamanho máximo (30 MB).');
        abort_if(is_dir($file), 422, 'Já existe uma pasta com este nome.');
        $top = explode(DIRECTORY_SEPARATOR, $rel)[0];
        if ($rel === self::DATA_FILE) {
            $content = $admin ? $this->validData($content) : $this->restrictedData($file, $content);
        } elseif (! $admin) {
            /* utilizadores: só anexos e cópias de segurança */
            abort_unless(in_array($top, ['anexos', 'copias'], true), 403, 'Disponível apenas para administradores.');
        }
        File::ensureDirectoryExists(dirname($file));
        File::put($file.'.tmp', $content);
        File::move($file.'.tmp', $file);
        clearstatcache(true, $file);
        Log::info('atend-guia.fs.write', ['path' => $rel, 'bytes' => strlen($content), 'user' => $request->user()?->id]);

        return response()->json(['size' => filesize($file), 'mtime' => $this->mtime($file)]);
    }

    public function makeDirectory(Request $request): JsonResponse
    {
        $dir = $this->path($request);
        abort_if(is_file($dir), 422, 'Já existe um ficheiro com este nome.');
        abort_unless($this->isAdmin($request->user()) || in_array($this->relative($dir), ['anexos', 'copias'], true), 403, 'Disponível apenas para administradores.');
        File::ensureDirectoryExists($dir);

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $target = $this->path($request);
        $rel = $this->relative($target);
        /* utilizadores: só a limpeza automática das cópias de segurança antigas */
        abort_unless($this->isAdmin($request->user()) || (str_starts_with($rel, 'copias'.DIRECTORY_SEPARATOR) && is_file($target)), 403, 'Disponível apenas para administradores.');
        abort_if($rel === self::DATA_FILE, 422, 'O ficheiro de dados não pode ser apagado.');
        if (is_dir($target)) {
            abort_unless($request->boolean('recursive') || count(scandir($target) ?: []) <= 2, 422, 'A pasta não está vazia.');
            File::deleteDirectory($target);
        } elseif (is_file($target)) {
            File::delete($target);
        } else {
            return response()->json(['message' => 'Inexistente.'], 404);
        }
        Log::info('atend-guia.fs.delete', ['path' => $rel, 'user' => $request->user()?->id]);

        return response()->json(['ok' => true]);
    }

    public function isAdmin(?User $user): bool
    {
        if (! $user || ! $user->active) {
            return false;
        }

        return in_array(mb_strtolower((string) $user->username), $this->admins(), true);
    }

    /** Logins dos administradores do ATEND.guia (enquanto não houver perfis: administradores da aplicação + iniciais). */
    private function admins(): array
    {
        $file = $this->root().DIRECTORY_SEPARATOR.self::PROFILES_FILE;
        if (is_file($file)) {
            $data = json_decode((string) File::get($file), true);
            if (is_array($data) && ! empty($data['admins'])) {
                return array_map(fn ($u) => mb_strtolower((string) $u), $data['admins']);
            }
        }
        $appAdmins = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'administrator'))->pluck('username')->all();

        return array_values(array_unique(array_map(fn ($u) => mb_strtolower((string) $u), array_merge(self::INITIAL_ADMINS, $appAdmins))));
    }

    private function validData(string $content): string
    {
        $obj = json_decode($content, true);
        abort_unless(is_array($obj) && isset($obj['data']['channels']) && is_array($obj['data']['channels']), 422, 'Formato de dados inválido.');

        return $content;
    }

    /**
     * Utilizador sem perfil de administrador: do que enviou, só contam a Lista Telefónica e as Informações;
     * tudo o resto fica como está no servidor.
     */
    private function restrictedData(string $file, string $content): string
    {
        abort_unless(is_file($file), 403, 'Ainda não existem dados no servidor. Um administrador tem de os carregar primeiro.');
        $new = json_decode($this->validData($content), true);
        $cur = json_decode((string) File::get($file), true);
        abort_unless(is_array($cur) && isset($cur['data']), 409, 'Os dados do servidor estão inválidos.');
        $out = $cur;
        foreach (['rev', 'writer', 'log', 'at', 'app'] as $k) {
            if (array_key_exists($k, $new)) {
                $out[$k] = $new[$k];
            }
        }
        $out['data']['lib']['tel'] = $new['data']['lib']['tel'] ?? ($cur['data']['lib']['tel'] ?? []);
        $out['data']['info'] = $new['data']['info'] ?? ($cur['data']['info'] ?? []);

        return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function root(): string
    {
        $root = storage_path('app/private/atend-guia');
        File::ensureDirectoryExists($root);

        return $root;
    }

    /** Caminho relativo seguro dentro da pasta privada (sem «..», sem caminhos absolutos; perfis.json só pelo próprio endpoint). */
    private function path(Request $request, bool $allowRoot = false): string
    {
        $path = trim(str_replace('\\', '/', (string) $request->query('path', '')), '/');
        if ($path === '') {
            abort_unless($allowRoot, 422, 'Caminho em falta.');

            return $this->root();
        }
        $segments = explode('/', $path);
        foreach ($segments as $segment) {
            abort_if($segment === '' || $segment === '.' || $segment === '..' || mb_strlen($segment) > 180 || preg_match('/[\x00-\x1f:*?"<>|]/u', $segment), 422, 'Caminho inválido.');
        }
        abort_if(count($segments) > 8, 422, 'Caminho demasiado longo.');
        abort_if($segments === [self::PROFILES_FILE], 403, 'Acesso reservado.');

        return $this->root().DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $segments);
    }

    private function relative(string $full): string
    {
        return ltrim(substr($full, strlen($this->root())), DIRECTORY_SEPARATOR);
    }

    /** Data de alteração em ms; os milissegundos vêm do conteúdo, para distinguir gravações no mesmo segundo. */
    private function mtime(string $file): int
    {
        return filemtime($file) * 1000 + hexdec(substr((string) sha1_file($file), 0, 3)) % 1000;
    }

    private function mime(string $file): string
    {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $known = ['json' => 'application/json', 'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'txt' => 'text/plain', 'csv' => 'text/csv', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];

        return $known[$ext] ?? (mime_content_type($file) ?: 'application/octet-stream');
    }
}
