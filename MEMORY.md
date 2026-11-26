# Memória do projeto

- Testes locais: o `php` de `~/www` roda no contêiner `regente`, onde o banco `inventario_testing` não existe e `inventario_app` não pode criá-lo. Use o PostgreSQL descartável `pg-test-ram` (host `127.0.0.1:5433`, usuário `postgres`): `DB_HOST=127.0.0.1 DB_PORT=5433 DB_USERNAME=postgres DB_PASSWORD=lerd /usr/bin/php8.5 artisan test`.
- Testes de navegador: o PHP nativo trava sem o navegador da imagem. Rode a imagem de `~/regente-local/dev/browser-tests.image` com `podman run --rm -i --network container:pg-test-ram --volumes-from regente --userns keep-id --user 1000:1000 --volume ~/.cache/ms-playwright:/var/cache/ms-playwright --workdir /var/www/inventario/current -e DB_HOST=127.0.0.1 -e DB_PORT=5432 -e DB_USERNAME=postgres -e DB_PASSWORD=lerd <imagem> env -u APP_ENV php vendor/bin/pest tests/Browser/...`.
- PHPStan pelo wrapper `php` esgota 128 MB; use `/usr/bin/php8.5 vendor/bin/phpstan analyse --memory-limit=1G`.
