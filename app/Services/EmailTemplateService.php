<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\EmailTemplate;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Validation\ValidationException;

class EmailTemplateService
{
    public const MARKERS = ['nome', 'codigo', 'nif', 'data', 'hora_inicio', 'hora_fim', 'morada', 'freguesia', 'precos'];

    public function __construct(private AgendaService $agenda, private NotificationTemplateRenderer $renderer) {}

    public function template(string $event): ?EmailTemplate
    {
        return EmailTemplate::query()->where('event_type', $event)->orderBy('id')->first()
            ?? EmailTemplate::query()->where('event_type', 'confirmed')->orderBy('id')->first();
    }

    public function render(Appointment $appointment, string $subject, string $body): array
    {
        $values = $this->renderer->values($appointment);
        $replace = function (string $text, bool $html) use ($values): string {
            return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function (array $match) use ($values, $html): string {
                if ($match[1] === 'precos' && $html) {
                    return $this->prices();
                }
                if (! array_key_exists($match[1], $values)) {
                    throw ValidationException::withMessages(['body' => 'Marcador desconhecido: '.$match[1]]);
                }

                return $html ? e((string) $values[$match[1]]) : (string) $values[$match[1]];
            }, $text);
        };
        $this->validateMarkers($subject, false);
        $this->validateMarkers($body);
        $subject = preg_replace('/[\r\n]+/', ' ', strip_tags($replace($subject, false)));

        return ['subject' => $subject, 'body' => $this->sanitize($replace($this->sanitize($body), true))];
    }

    public function validateMarkers(string $text, bool $html = true): void
    {
        $unknown = preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function (array $m) use ($html): string {
            return in_array($m[1], self::MARKERS, true) && ($html || $m[1] !== 'precos') ? '' : $m[0];
        }, $text);
        if (str_contains($unknown, '{{') || str_contains($unknown, '}}')) {
            throw ValidationException::withMessages(['body' => 'Utilize apenas os marcadores apresentados. Não é permitido executar código.']);
        }
    }

    public function sanitize(string $html): string
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $doc->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        $allowed = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'h2', 'h3', 'hr', 'a', 'blockquote', 'div', 'span'];
        $clean = function (DOMNode $node) use (&$clean, $allowed): void {
            foreach (iterator_to_array($node->childNodes) as $child) {
                if (! $child instanceof DOMElement) {
                    if ($child->nodeType !== XML_TEXT_NODE) {
                        $node->removeChild($child);
                    }

                    continue;
                }
                if (! in_array(strtolower($child->tagName), $allowed, true)) {
                    $node->removeChild($child);

                    continue;
                }
                foreach (iterator_to_array($child->attributes) as $attribute) {
                    $validLink = $child->tagName === 'a' && $attribute->name === 'href' && preg_match('/^https:\/\//i', $attribute->value) && filter_var($attribute->value, FILTER_VALIDATE_URL);
                    if (! $validLink) {
                        $child->removeAttributeNode($attribute);
                    }
                }
                $clean($child);
            }
        };
        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }
        $clean($body);

        return implode('', array_map(fn (DOMNode $node): string => $doc->saveHTML($node), iterator_to_array($body->childNodes)));
    }

    private function prices(): string
    {
        $config = $this->agenda->settings();
        if (! isset($config['precoAno'], $config['precoPart'], $config['precoEmp'])) {
            throw ValidationException::withMessages(['body' => 'Configure os preços da recolha antes de utilizar o marcador de preços.']);
        }
        $html = '<p>Preços com IVA · '.e((string) $config['precoAno']).'</p><table><thead><tr><th>Duração</th><th>Particulares</th><th>Empresas</th></tr></thead><tbody>';
        foreach (['15 minutos', '30 minutos', '45 minutos', '1 hora'] as $i => $duration) {
            $price = fn (string $key): string => number_format((float) $config[$key] * ($i + 1), 2, ',', ' ').' €';
            $html .= '<tr><td>'.$duration.'</td><td>'.$price('precoPart').'</td><td>'.$price('precoEmp').'</td></tr>';
        }

        return $html.'</tbody></table>';
    }
}
