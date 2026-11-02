{{ $notification->subject }}

{!! html_entity_decode(strip_tags(preg_replace('/<\/(p|div|h[23]|tr)>|<br\s*\/?\s*>/i', "\n", $notification->body)), ENT_QUOTES | ENT_HTML5, 'UTF-8') !!}

{!! html_entity_decode(strip_tags(preg_replace('/<\/(p|div|h[23]|tr)>|<br\s*\/?\s*>/i', "\n", $signature['body'])), ENT_QUOTES | ENT_HTML5, 'UTF-8') !!}
