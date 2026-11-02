<!doctype html>
<html lang="pt"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $notification->subject }}</title>
<style>body{margin:0;background:#f6f6f6;font-family:Arial,sans-serif;color:#243247;line-height:1.6}.content table{border-collapse:collapse;max-width:100%;margin:8px 0}.content th,.content td{border:1px solid #cbd5e1;padding:4px;text-align:left}.content h3{margin-bottom:4px}.content p{margin:12px 0}</style></head>
<body><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="680" cellpadding="0" cellspacing="0" style="width:680px;max-width:100%"><tr><td align="center" style="padding:12px 0 24px"><img width="240" alt="Município do Funchal" src="{{ ($preview ?? false) ? asset('assets/media/logos/Brasao_logotipo_slogan_cor.png') : $message->embed(public_path('assets/media/logos/Brasao_logotipo_slogan_cor.png')) }}"></td></tr>
<tr><td class="content" style="background:#fff;padding:28px;border-radius:8px">{!! $notification->body !!}
{!! $signature['body'] !!}
<img width="{{ $signature['image_width'] }}" style="display:block;width:{{ $signature['image_width'] }}px;max-width:100%;height:auto;margin:0" alt="Assinatura · Município do Funchal" src="{{ ($preview ?? false) ? $signatureImage : $message->embed($signaturePath) }}">
</td></tr>
<tr><td align="center" style="padding:12px;font-size:12px;color:#64748b">{{ date('Y') }} © DSI · Município do Funchal</td></tr></table></td></tr></table></body></html>
