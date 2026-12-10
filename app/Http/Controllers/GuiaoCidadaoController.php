<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Guião de Apoio ao Cidadão: página HTML autónoma, partilhada por toda a equipa.
 * A versão editada fica em storage (volume privado); o ficheiro em resources/static é a versão inicial.
 * A gravação é validada no servidor com a palavra-passe de edição definida no próprio guião.
 */
class GuiaoCidadaoController extends Controller
{
    private const MAX_BYTES = 6_000_000;

    private const MAX_VERSIONS = 100;

    public function show(): BinaryFileResponse
    {
        return response()->file($this->currentPath(), [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    public function version(): JsonResponse
    {
        return response()->json(['versao' => $this->versionOf(File::get($this->currentPath()))])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'html' => ['required', 'string', 'max:'.self::MAX_BYTES],
            'palavra_passe' => ['required', 'string', 'max:200'],
            'versao' => ['required', 'string', 'max:64'],
        ]);

        $current = File::get($this->currentPath());
        $meta = $this->editingData($current);
        abort_if(empty($meta['hash']) || empty($meta['sal']), 403, 'O guião não tem palavra-passe de edição definida.');
        abort_unless(hash_equals((string) $meta['hash'], hash('sha256', $meta['sal'].$data['palavra_passe'])), 403, 'Palavra-passe de edição incorreta.');
        abort_unless(hash_equals($this->versionOf($current), $data['versao']), 409, 'O guião foi alterado entretanto por outra pessoa. Recarregue a página (as suas alterações não foram gravadas) e volte a fazê-las.');

        $html = $data['html'];
        abort_unless(str_starts_with(ltrim($html), '<!DOCTYPE html>') && str_contains($html, '<!--CONTEUDO-INICIO-->') && str_contains($html, '<!--CONTEUDO-FIM-->')
            && $this->editingData($html) !== null, 422, 'O conteúdo enviado não é uma versão válida do guião.');

        $dir = storage_path('app/private/guiao-cidadao');
        File::ensureDirectoryExists($dir.'/versoes');
        /* cópia da versão anterior, para poder ser reposta */
        File::put($dir.'/versoes/'.now()->format('Y-m-d_His').'.html', $current);
        $versions = collect(File::files($dir.'/versoes'))->sortBy(fn ($file) => $file->getFilename())->values();
        $versions->take(max(0, $versions->count() - self::MAX_VERSIONS))->each(fn ($file) => File::delete($file->getPathname()));

        $target = $dir.'/guiao-cidadao.html';
        File::put($target.'.tmp', $html);
        File::move($target.'.tmp', $target);

        $last = collect($this->editingData($html)['historico'] ?? [])->last();
        Log::info('guiao-cidadao.saved', ['autor' => $last['autor'] ?? null, 'bytes' => strlen($html), 'ip' => $request->ip()]);

        return response()->json(['versao' => $this->versionOf($html)]);
    }

    private function currentPath(): string
    {
        $saved = storage_path('app/private/guiao-cidadao/guiao-cidadao.html');

        return is_file($saved) ? $saved : resource_path('static/guiao-cidadao.html');
    }

    private function versionOf(string $html): string
    {
        return sha1($html);
    }

    private function editingData(string $html): ?array
    {
        if (! preg_match('#<script type="application/json" id="dados-edicao">(.*?)</script>#s', $html, $match)) {
            return null;
        }
        $data = json_decode($match[1], true);

        return is_array($data) ? $data : null;
    }
}
