<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BuildStaticClient extends Command
{
    protected $signature = 'client:build {--api-url= : HTTPS application origin, or HTTP localhost}';

    protected $description = 'Build public/index.html from the shared Blade page and JavaScript sources.';

    public function handle(): int
    {
        $url = rtrim((string) ($this->option('api-url') ?: config('api-client.url')), '/');
        $parts = parse_url($url);
        if (! $parts || ! isset($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || ! in_array($parts['path'] ?? '', ['', '/'], true) || (($parts['scheme'] ?? '') !== 'https' && ! (($parts['scheme'] ?? '') === 'http' && in_array($parts['host'], ['localhost', '127.0.0.1', '[::1]'], true)))) {
            $this->error('Use an HTTPS origin, or HTTP localhost. Do not include /api.');

            return self::FAILURE;
        }
        $source = file_get_contents(resource_path('views/gestion.blade.php'));
        $body = substr($source, strpos($source, '@verbatim') + strlen('@verbatim'));
        $body = str_replace(['@verbatim', '@endverbatim'], '', $body);
        $pageScripts = array_map(fn (string $path): string => '<script src="/js/'.basename($path).'"></script>', glob(public_path('js/page-*.js')) ?: []);
        $body = str_replace("@stack('page-scripts')", implode("\n", $pageScripts), $body);
        $body = preg_replace_callback('~<script src="[^"\n]*?(js/[a-z-]+\.js)[^"\n]*"></script>~', function (array $match): string {
            return '<script>'.str_ireplace('</script', '<\\/script', file_get_contents(public_path($match[1]))).'</script>';
        }, $body);
        if (str_contains($body, '@json(') || str_contains($body, '@stack(') || str_contains($body, '{{ asset(') || str_contains($body, '<script src=')) {
            $this->error('The source contains an unsupported server directive or external script.');

            return self::FAILURE;
        }
        $logoPath = public_path('assets/media/logos/funchal_ambiente.jpg');
        [$logoWidth, $logoHeight] = getimagesize($logoPath);
        $logo = ['w' => $logoWidth, 'h' => $logoHeight, 'b64' => base64_encode(file_get_contents($logoPath))];
        $jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
        $head = '<!DOCTYPE html><html lang="pt-PT"><head><script>window.CIGMA_STATIC=true;window.CIGMA_STATIC_DEFAULTS='.json_encode(['apiUrl' => $url], $jsonFlags).';window.CIGMA_PDF_LOGO='.json_encode($logo, $jsonFlags).';</script>';
        $runtime = '<script>'.file_get_contents(public_path('js/standalone-client.js')).'</script>';
        file_put_contents(public_path('index.html'), $head.$runtime.$body);
        $this->info('Built public/index.html. API: '.$url);

        return self::SUCCESS;
    }
}
