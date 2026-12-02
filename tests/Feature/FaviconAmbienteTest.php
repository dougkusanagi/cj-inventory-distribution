<?php

use Illuminate\Http\Request;

function renderFaviconPara(string $url, array $dados = []): string
{
    app()->instance('request', Request::create($url));

    return view('partials.favicon', $dados)->render();
}

test('endereços locais usam o favicon cinza e a meta de ambiente local, sem faixa no topo', function (string $url) {
    $html = renderFaviconPara($url);

    expect($html)
        ->toContain('<meta name="cj-ambiente" content="local">')
        ->toContain('/favicons/local.svg')
        ->toContain('/favicons/local.png')
        ->not->toContain('html::before')
        ->not->toContain('/favicons/producao');
})->with([
    'domínio .test' => 'http://sistema.test/login',
    'localhost' => 'http://localhost:8000/',
    'IP da rede interna' => 'http://192.168.0.20/',
    'loopback' => 'http://127.0.0.1/',
]);

test('domínios públicos usam o favicon de produção, sem faixa', function () {
    $html = renderFaviconPara('https://sistema.cronicasjeans.com.br/login');

    expect($html)
        ->toContain('<meta name="cj-ambiente" content="producao">')
        ->toContain('/favicons/producao.svg')
        ->toContain('/favicons/producao.png')
        ->not->toContain('html::before')
        ->not->toContain('/favicons/local');
});

test('os arquivos de favicon referenciados existem', function () {
    foreach (['local', 'producao'] as $ambiente) {
        foreach (['svg', 'png'] as $extensao) {
            expect(public_path("favicons/{$ambiente}.{$extensao}"))->toBeFile();
        }
    }

    expect(public_path('apple-touch-icon.png'))->toBeFile();
});
