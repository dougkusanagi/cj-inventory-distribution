#!/usr/bin/env bash
#
# Validações locais exigidas antes de push, PR ou merge. Não altera arquivos.
# Uso: scripts/validate.sh [--full|--quick]
#
# --full  (padrão) toda a validação, com build e testes de navegador; exigida em
#         master e dev.
# --quick formato, análise estática e testes PHP; nos demais branches.

set -uo pipefail

cd "$(git rev-parse --show-toplevel)"

mode="${1:---full}"
mode="${mode#--}"
started_at="$(date +%s)"
log_directory="$(mktemp -d)"
trap 'rm -rf "$log_directory"' EXIT

names=()
pids=()

# Roda uma validação em paralelo. O comando não pode alterar arquivos
# (use o modo de checagem do formatador, não o de correção).
run_check() {
    local name="$1"
    shift
    "$@" >"$log_directory/$name.log" 2>&1 &
    names+=("$name")
    pids+=("$!")
}

# PHP usado nas validações. Exemplo: PHP=/usr/bin/php8.5 quando o `php` do
# PATH não alcança o banco de testes. O banco segue as variáveis DB_* do ambiente.
# Padrões da máquina (PHP, DB_*, E2E_COMMAND) podem ficar em .validate.env,
# arquivo local fora do git. Variáveis já exportadas têm prioridade.
if [[ -f .validate.env ]]; then
    while IFS='=' read -r name value; do
        [[ "$name" =~ ^[A-Z_][A-Z0-9_]*$ && -z "${!name:-}" ]] && export "$name=$value"
    done < .validate.env
fi

php_binary="${PHP:-php}"

run_check changelog python3 -m unittest discover -s scripts/changelog -p "test_*.py"
run_check formato-php "$php_binary" vendor/bin/pint --parallel --test
run_check frontend vp check
run_check tipos-ts vp run types:check
run_check tipos-php "$php_binary" vendor/bin/phpstan analyse --memory-limit=1G --no-progress
run_check testes-php env QUEUE_CONNECTION=sync "$php_binary" artisan test --compact

if [[ "${#pids[@]}" == 0 ]]; then
    echo 'Nenhuma validação configurada em scripts/validate.sh.' >&2
    exit 1
fi

status=0

for index in "${!pids[@]}"; do
    if wait "${pids[$index]}"; then
        printf 'ok      %s\n' "${names[$index]}"
    else
        status=1
        printf 'FALHOU  %s\n' "${names[$index]}"
        tail -n 40 "$log_directory/${names[$index]}.log" | sed 's/^/        /'
    fi
done

# Os testes de navegador usam o mesmo banco dos testes PHP; por isso rodam
# depois deles, e só na validação completa. E2E_COMMAND troca o comando quando
# o navegador roda em contêiner (ver MEMORY.md).
if [[ "$mode" == full && "$status" == 0 ]]; then
    if vp build >"$log_directory/build.log" 2>&1 \
        && env QUEUE_CONNECTION=sync bash -c "${E2E_COMMAND:-\"$php_binary\" vendor/bin/pest tests/Browser --compact}" >"$log_directory/navegador.log" 2>&1; then
        printf 'ok      %s\n' navegador
    else
        status=1
        printf 'FALHOU  %s\n' navegador
        tail -n 40 "$log_directory/build.log" "$log_directory/navegador.log" | sed 's/^/        /'
    fi
fi

# Guarda os logs da falha: o resumo acima mostra só o fim de cada um.
if [[ "$status" != 0 ]]; then
    failure_directory="$(git rev-parse --absolute-git-dir)/validate-last-failure"
    rm -rf "$failure_directory" && cp -r "$log_directory" "$failure_directory"
    printf 'Logs completos em %s.\n' "$failure_directory"
fi

printf 'Validação local (%s): %s segundos.\n' "$mode" "$(($(date +%s) - started_at))"

# Registra a árvore validada para o pre-push não repetir a mesma validação.
# A validação completa também vale como rápida.
if [[ "$status" == 0 && -z "$(git status --porcelain --untracked-files=no)" ]]; then
    tree="$(git rev-parse 'HEAD^{tree}')"
    echo "$tree" >"$(git rev-parse --git-dir)/validated-tree-$mode"
    [[ "$mode" == full ]] && echo "$tree" >"$(git rev-parse --git-dir)/validated-tree-quick"
fi

exit "$status"
