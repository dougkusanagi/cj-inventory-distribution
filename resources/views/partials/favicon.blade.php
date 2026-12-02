{{--
    Favicon e sinal de ambiente (padrão dos sistemas Crônicas).
    Local = endereço .test, localhost ou IP privado; o resto é produção.
    Não usa APP_ENV: há produção configurada com APP_ENV=local.
    Parâmetro opcional: $prefixo (ex.: 'painel-').
--}}
@php
    $ambienteHost = request()->getHost();
    $ambienteLocal = str_ends_with($ambienteHost, '.test')
        || $ambienteHost === 'localhost'
        || (filter_var($ambienteHost, FILTER_VALIDATE_IP) !== false
            && filter_var($ambienteHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false);
    $ambienteIcone = '/favicons/'.($prefixo ?? '').($ambienteLocal ? 'local' : 'producao');
@endphp
<meta name="cj-ambiente" content="{{ $ambienteLocal ? 'local' : 'producao' }}">
<link rel="icon" href="{{ $ambienteIcone }}.png" sizes="any">
<link rel="icon" href="{{ $ambienteIcone }}.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
@if ($ambienteLocal)
    {{-- Faixa fina no topo: lembra que esta é a cópia local, não a produção. --}}
    <style>
        html::before {
            content: '';
            position: fixed;
            inset: 0 0 auto 0;
            height: 3px;
            z-index: 2147483647;
            pointer-events: none;
            background: repeating-linear-gradient(90deg, #f59e0b 0 14px, transparent 14px 22px);
        }
    </style>
@endif
