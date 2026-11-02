<?php

namespace App\Services;

use App\Models\EmailSignature;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class EmailPresentationService
{
    public const DEFAULT_SIGNATURE = '<p>Com os melhores cumprimentos,</p><p><strong>Câmara Municipal do Funchal</strong><br>Praça do Município | 9004-512 Funchal, Madeira, Portugal</p><p><strong>Estamos disponíveis todos os dias, das 08h00 às 22h00</strong><br><a href="https://www.funchal.pt">Funchal.pt · Fale connosco</a></p>';

    public const DEFAULTS = ['default_signature_id' => null, 'table_width' => 380, 'font_size' => 12, 'cell_padding' => 4, 'title' => 'Preços com IVA', 'duration_heading' => 'Duração', 'individual_heading' => 'Particulares', 'company_heading' => 'Empresas'];

    public function settings(): array
    {
        $row = DB::table('application_settings')->where('key', 'email_presentation')->first();

        return ['layout' => array_replace(self::DEFAULTS, json_decode($row?->value ?? '{}', true)), 'row_version' => (int) ($row?->row_version ?? 0)];
    }

    public function signature(?int $id = null): array
    {
        $id ??= $this->settings()['layout']['default_signature_id'];
        $signature = $id ? EmailSignature::query()->findOrFail($id) : null;

        return ['id' => $signature?->id, 'version' => $signature?->row_version, 'body' => $signature?->body ?? self::DEFAULT_SIGNATURE, 'image_path' => $signature?->image_path, 'image_width' => $signature?->image_width ?? 480];
    }

    public function imagePath(array $signature): string
    {
        return $signature['image_path'] ? Storage::disk('local')->path($signature['image_path']) : public_path('assets/media/logos/cigma_support_footer.png');
    }

    public function previewImage(array $signature): string
    {
        $path = $this->imagePath($signature);

        return 'data:'.mime_content_type($path).';base64,'.base64_encode(file_get_contents($path));
    }

    public function prices(?array $layout = null): string
    {
        $layout ??= $this->settings()['layout'];
        $config = DB::table('application_settings')->whereIn('key', ['precoAno', 'precoPart', 'precoEmp'])->pluck('value', 'key')->map(fn (string $value) => json_decode($value, true))->all();
        if (! preg_match('/^\d{4}$/', (string) ($config['precoAno'] ?? '')) || ! is_numeric($config['precoPart'] ?? null) || ! is_numeric($config['precoEmp'] ?? null) || (int) $config['precoAno'] < 1900 || $config['precoPart'] <= 0 || $config['precoEmp'] <= 0 || $config['precoPart'] > 100000 || $config['precoEmp'] > 100000) {
            throw ValidationException::withMessages(['prices' => 'Tabela de preços inválida: guarde o ano (4 dígitos) e preços positivos para particulares e empresas em Preços e regras.']);
        }
        $width = (int) $layout['table_width'];
        $style = 'border:1px solid #cbd5e1;text-align:left;padding:'.(int) $layout['cell_padding'].'px;';
        $title = trim((string) ($layout['title'] ?? ''));
        $html = $title !== '' ? '<p>'.e($title).' · '.e((string) $config['precoAno']).'</p>' : '';
        $html .= '<table width="'.$width.'" cellpadding="0" cellspacing="0" style="width:'.$width.'px;max-width:100%;border-collapse:collapse;font-size:'.(int) $layout['font_size'].'px;line-height:1.35;margin:8px 0;table-layout:auto"><thead><tr>';
        foreach (['duration_heading', 'individual_heading', 'company_heading'] as $key) {
            $html .= '<th style="'.$style.'">'.e($layout[$key]).'</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach (['15 minutos', '30 minutos', '45 minutos', '1 hora'] as $i => $duration) {
            $html .= '<tr>';
            foreach ([$duration, number_format((float) $config['precoPart'] * ($i + 1), 2, ',', ' ').' €', number_format((float) $config['precoEmp'] * ($i + 1), 2, ',', ' ').' €'] as $value) {
                $html .= '<td style="'.$style.'">'.e($value).'</td>';
            }
            $html .= '</tr>';
        }

        return $html.'</tbody></table>';
    }
}
