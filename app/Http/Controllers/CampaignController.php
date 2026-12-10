<?php

namespace App\Http\Controllers;

use App\Services\AgendaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/* Campanhas esporádicas (ex.: recolha gratuita de monstros pelas Juntas de Freguesia):
   cartaz + datas/freguesias/contactos, visíveis no Novo pedido durante o período indicado.
   Qualquer utilizador ativo pode criar, editar e eliminar. Guardadas em application_settings (chave «campaigns»), sem tabela própria; os cartazes ficam em storage/app/campaigns. */
class CampaignController extends Controller
{
    private const KEY = 'campaigns';

    public function __construct(private AgendaService $agenda) {}

    private static function stored(bool $lock = false): array
    {
        $query = DB::table('application_settings')->where('key', self::KEY);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        $items = $row ? json_decode($row->value, true) : [];

        return is_array($items) ? array_values($items) : [];
    }

    private static function save(array $items, Request $request): void
    {
        $old = DB::table('application_settings')->where('key', self::KEY)->first();
        DB::table('application_settings')->updateOrInsert(['key' => self::KEY], [
            'value' => json_encode(array_values($items), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'row_version' => (int) ($old?->row_version ?? 0) + 1, 'updated_by_user_id' => $request->user()->id,
            'created_at' => $old?->created_at ?? now(), 'updated_at' => now(),
        ]);
    }

    public static function list(): array
    {
        $items = self::stored();
        usort($items, fn (array $a, array $b): int => [$b['starts_on'], $a['name']] <=> [$a['starts_on'], $b['name']]);

        return array_map(fn (array $c): array => [
            'id' => $c['id'], 'nome' => $c['name'], 'inicio' => $c['starts_on'], 'fim' => $c['ends_on'],
            'entradas' => $c['entries'] ?? [],
            'imagem' => ! empty($c['image_path']), 'imagemTipo' => (string) ($c['image_mime'] ?? ''), 'imagemNome' => (string) ($c['image_name'] ?? ''),
            '_version' => (int) ($c['version'] ?? 1),
        ], $items);
    }

    public function index(): JsonResponse
    {
        return response()->json(['data' => self::list()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request, true);
        $image = $this->storeImage($request);
        try {
            DB::transaction(function () use ($request, $data, $image): void {
                DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
                $items = self::stored(true);
                $items[] = $data + $image + ['id' => (string) Str::uuid(), 'version' => 1, 'created_by' => $request->user()->id, 'created_at' => now()->toIso8601String()];
                self::save($items, $request);
                $this->agenda->changed();
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($image['image_path']);
            throw $error;
        }

        return response()->json(['data' => self::list()], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $this->validated($request, false);
        $image = $request->hasFile('imagem') ? $this->storeImage($request) : [];
        try {
            $previous = DB::transaction(function () use ($request, $id, $data, $image): ?string {
                DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
                $items = self::stored(true);
                $index = array_search($id, array_column($items, 'id'), true);
                abort_if($index === false, 404, 'Campanha não encontrada.');
                $current = $items[$index];
                abort_if($request->filled('versao') && (int) $request->input('versao') !== (int) ($current['version'] ?? 1), 409, 'A campanha foi alterada noutra sessão. Recarregue os dados.');
                $items[$index] = array_merge($current, $data, $image, ['version' => (int) ($current['version'] ?? 1) + 1]);
                self::save($items, $request);
                $this->agenda->changed();

                return $image ? ($current['image_path'] ?? null) : null;
            });
        } catch (\Throwable $error) {
            if ($image) {
                Storage::disk('local')->delete($image['image_path']);
            }
            throw $error;
        }
        if ($previous) {
            Storage::disk('local')->delete($previous);
        }

        return response()->json(['data' => self::list()]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $removed = DB::transaction(function () use ($request, $id): array {
            DB::table('application_locks')->where('name', 'data')->lockForUpdate()->first();
            $items = self::stored(true);
            $index = array_search($id, array_column($items, 'id'), true);
            abort_if($index === false, 404, 'Campanha não encontrada.');
            $removed = $items[$index];
            array_splice($items, $index, 1);
            self::save($items, $request);
            $this->agenda->changed();

            return $removed;
        });
        if (! empty($removed['image_path'])) {
            Storage::disk('local')->delete($removed['image_path']);
        }

        return response()->json(['data' => self::list()]);
    }

    public function image(string $id): StreamedResponse
    {
        $campaign = collect(self::stored())->firstWhere('id', $id);
        abort_unless($campaign && ! empty($campaign['image_path']) && Storage::disk('local')->exists($campaign['image_path']), 404);

        return Storage::disk('local')->response($campaign['image_path'], $campaign['image_name'] ?? 'cartaz', ['Content-Type' => $campaign['image_mime'] ?? 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=86400']);
    }

    private function validated(Request $request, bool $creating): array
    {
        $v = $request->validate([
            'nome' => ['required', 'string', 'max:160'],
            'inicio' => ['required', 'date_format:Y-m-d'],
            'fim' => ['required', 'date_format:Y-m-d', 'after_or_equal:inicio'],
            'entradas' => ['required', 'json'],
            'imagem' => [$creating ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:10240'],
        ], ['imagem.required' => 'Carregue o cartaz da campanha.', 'fim.after_or_equal' => 'A data de fim não pode ser anterior à de início.']);
        $entries = json_decode($v['entradas'], true);
        if (! is_array($entries) || count($entries) > 80) {
            throw ValidationException::withMessages(['entradas' => 'Lista de datas inválida.']);
        }
        $clean = [];
        foreach (array_values($entries) as $i => $entry) {
            $date = (string) ($entry['data'] ?? '');
            $parish = trim((string) ($entry['freguesia'] ?? ''));
            $phone = trim((string) ($entry['contacto'] ?? ''));
            if ($date === '' && $parish === '' && $phone === '') {
                continue;
            }
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $parish === '' || mb_strlen($parish) > 80 || mb_strlen($phone) > 60) {
                throw ValidationException::withMessages(['entradas' => 'Linha '.($i + 1).': indique a data e a freguesia (contacto até 60 caracteres).']);
            }
            $clean[] = ['data' => $date, 'freguesia' => $parish, 'contacto' => $phone];
        }
        usort($clean, fn (array $a, array $b): int => [$a['data'], $a['freguesia']] <=> [$b['data'], $b['freguesia']]);

        return ['name' => trim($v['nome']), 'starts_on' => $v['inicio'], 'ends_on' => $v['fim'], 'entries' => $clean];
    }

    private function storeImage(Request $request): array
    {
        $file = $request->file('imagem');
        $path = $file->store('campaigns', 'local');
        abort_if($path === false, 500, 'Não foi possível guardar o cartaz.');

        return ['image_path' => $path, 'image_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255), 'image_mime' => $file->getMimeType()];
    }
}
