<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Gestão de Audiências / Reunião Pública: página HTML autónoma (resources/static/audiencias.html).
 * Substitui a «pasta partilhada» da rede: os dados da equipa (cigma_audiencias_dados.json), anexos e mapas
 * ficam numa pasta privada do servidor, acessível apenas a utilizadores com sessão iniciada.
 */
class AudienciasController extends Controller
{
    private const MAX_BYTES = 30 * 1024 * 1024;

    public function show(Request $request): Response
    {
        $html = File::get(resource_path('static/audiencias.html'));
        $user = $request->user();
        $config = json_encode(['base' => url('/audiencias/fs'), 'csrf' => csrf_token(), 'logout' => route('logout'), 'utilizador' => $user?->username ?: $user?->email, 'nome' => $user?->name, 'email' => $user?->email], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
        $html = preg_replace('/<head>/i', '<head>'."\n".'<script>window.AUD_SERVIDOR = '.$config.';</script>', $html, 1);

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-store']);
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
            if ($name === '.' || $name === '..') {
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
        $content = $request->getContent();
        abort_if(strlen($content) > self::MAX_BYTES, 413, 'O ficheiro excede o tamanho máximo (30 MB).');
        abort_if(is_dir($file), 422, 'Já existe uma pasta com este nome.');
        File::ensureDirectoryExists(dirname($file));
        File::put($file.'.tmp', $content);
        File::move($file.'.tmp', $file);
        clearstatcache(true, $file);
        if (! str_ends_with($file, '.lock')) {
            Log::info('audiencias.fs.write', ['path' => $this->relative($file), 'bytes' => strlen($content), 'user' => $request->user()?->id]);
        }

        return response()->json(['size' => filesize($file), 'mtime' => $this->mtime($file)]);
    }

    public function makeDirectory(Request $request): JsonResponse
    {
        $dir = $this->path($request);
        abort_if(is_file($dir), 422, 'Já existe um ficheiro com este nome.');
        File::ensureDirectoryExists($dir);

        return response()->json(['ok' => true]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $target = $this->path($request);
        if (is_dir($target)) {
            abort_unless($request->boolean('recursive') || count(scandir($target) ?: []) <= 2, 422, 'A pasta não está vazia.');
            File::deleteDirectory($target);
        } elseif (is_file($target)) {
            File::delete($target);
        } else {
            return response()->json(['message' => 'Inexistente.'], 404);
        }
        if (! str_ends_with($target, '.lock')) {
            Log::info('audiencias.fs.delete', ['path' => $this->relative($target), 'user' => $request->user()?->id]);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Envia pelo servidor a notificação já revista (e eventualmente editada) no ecrã.
     * O remetente é fixo no servidor (config services.audiencias.from / AUDIENCIAS_MAIL_FROM, por omissão datendimento@funchal.pt);
     * uma cópia da mensagem enviada (.eml) fica na pasta do pedido.
     */
    public function sendEmail(Request $request): JsonResponse
    {
        $data = $request->validate([
            'para' => ['required', 'email:rfc', 'max:190'],
            'assunto' => ['required', 'string', 'max:300'],
            'html' => ['required', 'string', 'max:500000'],
            'texto' => ['nullable', 'string', 'max:200000'],
            'assinatura' => ['nullable', 'string', 'max:2000000'],
            'anexo_nome' => ['nullable', 'string', 'max:180'],
            'anexo' => ['nullable', 'string', 'max:20000000'],
            'pasta' => ['nullable', 'string', 'max:300'],
            'eml_nome' => ['nullable', 'string', 'max:180'],
            'copia_para_mim' => ['nullable', 'boolean'],
            'copia_email' => ['nullable', 'email:rfc', 'max:190'],
        ]);
        /* cópia (Bcc) para o próprio utilizador: email da conta; em alternativa o da lista de utilizadores, só se for municipal */
        $bcc = null;
        if (! empty($data['copia_para_mim'])) {
            $own = (string) $request->user()?->email;
            $alt = (string) ($data['copia_email'] ?? '');
            $bcc = filter_var($own, FILTER_VALIDATE_EMAIL) ? $own : (preg_match('/@funchal\.pt$/i', $alt) ? $alt : null);
        }
        $from = (string) config('services.audiencias.from', 'datendimento@funchal.pt');
        $fromName = (string) config('services.audiencias.from_name', 'Câmara Municipal do Funchal');
        $signature = ! empty($data['assinatura']) ? base64_decode(preg_replace('#^data:image/\w+;base64,#', '', $data['assinatura']), true) : null;
        $attachment = ! empty($data['anexo']) ? base64_decode($data['anexo'], true) : null;
        abort_if($attachment === false || $signature === false, 422, 'Anexo inválido.');

        try {
            $sent = Mail::send([], [], function (Message $message) use ($data, $from, $fromName, $signature, $attachment, $bcc) {
                $html = $data['html'];
                if ($signature) {
                    $html = str_replace('cid:assinatura_cmf', $message->embedData($signature, 'assinatura.png', 'image/png'), $html);
                }
                $message->from($from, $fromName)->to($data['para'])->subject($data['assunto'])->html($html);
                if ($bcc && strcasecmp($bcc, $data['para']) !== 0) {
                    $message->bcc($bcc);
                }
                if (! empty($data['texto'])) {
                    $message->text($data['texto']);
                }
                if ($attachment) {
                    $message->attachData($attachment, basename($data['anexo_nome'] ?: 'Comprovativo.pdf'), ['mime' => 'application/pdf']);
                }
            });
        } catch (\Throwable $e) {
            Log::warning('audiencias.email.failed', ['to' => $data['para'], 'user' => $request->user()?->id, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'O servidor de email não aceitou a mensagem: '.$e->getMessage()], 502);
        }

        $saved = null;
        if (! empty($data['pasta']) && $sent) {
            $request->query->set('path', trim($data['pasta'], '/').'/'.basename($data['eml_nome'] ?: 'Notificacao.eml'));
            $file = $this->path($request);
            if (str_starts_with($this->relative($file), 'Comprovativos'.DIRECTORY_SEPARATOR)) {
                File::ensureDirectoryExists(dirname($file));
                /* a mensagem tal como foi entregue ao servidor de email (com Date e Message-ID); a cópia oculta (Bcc) não aparece */
                File::put($file, $sent->toString());
                $saved = basename($file);
            }
        }
        Log::info('audiencias.email.sent', ['to' => $data['para'], 'subject' => $data['assunto'], 'user' => $request->user()?->id]);

        return response()->json(['enviado' => true, 'copia' => $saved, 'de' => $from, 'bcc' => $bcc && strcasecmp($bcc, $data['para']) !== 0 ? $bcc : null]);
    }

    private function root(): string
    {
        $root = storage_path('app/private/audiencias');
        File::ensureDirectoryExists($root);

        return $root;
    }

    /** Caminho relativo seguro dentro da pasta privada (sem «..», sem caminhos absolutos). */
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
        $known = ['json' => 'application/json', 'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'txt' => 'text/plain', 'csv' => 'text/csv', 'html' => 'text/html', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'msg' => 'application/vnd.ms-outlook', 'eml' => 'message/rfc822'];

        return $known[$ext] ?? (mime_content_type($file) ?: 'application/octet-stream');
    }
}
