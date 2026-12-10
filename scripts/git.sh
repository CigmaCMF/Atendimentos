#!/usr/bin/env bash
# Comandos Git mínimos para quem edita ficheiros no servidor:
#   bash scripts/git.sh estado              mostra o que mudou
#   bash scripts/git.sh guardar "mensagem"  cria ramo, faz commit e envia para o GitHub
# Nunca faz push forçado nem escreve em main. O token fica fora do projeto e do remote.
set -euo pipefail

TOKEN_FILE="${GIT_TOKEN_FILE:-/etc/atendimentos/github-token}"

# Modo askpass: o Git chama este mesmo ficheiro para obter utilizador/token.
case "${1:-}" in
    Username*) echo "x-access-token"; exit 0 ;;
    Password*) if [ -n "${GIT_TOKEN:-}" ]; then printf '%s' "$GIT_TOKEN"; else cat "$TOKEN_FILE"; fi; exit 0 ;;
esac

cd "$(dirname "$0")/.."
REPO_URL="${GIT_REPO_URL:-https://github.com/CigmaCMF/Atendimentos.git}"
REMOTE="atendimentos"
WHO="${SUDO_USER:-${USER:-servidor}}"
g() { git -c safe.directory="$PWD" -c core.fileMode=false -c user.name="$WHO (servidor)" -c user.email="servidor@atendimento.funchal.pt" "$@"; }

if [ -z "${GIT_TOKEN:-}" ] && [ ! -r "$TOKEN_FILE" ] && [[ "$REPO_URL" == https://* ]]; then
    echo "Token GitHub não encontrado em $TOKEN_FILE (ou variável GIT_TOKEN)." >&2
    exit 1
fi

if ! g rev-parse --is-inside-work-tree >/dev/null 2>&1; then
    echo "Esta pasta não é um repositório Git. Peça à equipa técnica para a inicializar (git init + remote)." >&2
    exit 1
fi

case "${1:-ajuda}" in
    estado)
        echo "Ramo atual: $(g branch --show-current)"
        g status --short
        [ -z "$(g status --porcelain)" ] && echo "Sem alterações."
        ;;
    guardar)
        MSG="${2:-}"
        [ -n "$MSG" ] || { echo 'Indique uma mensagem: bash scripts/git.sh guardar "o que mudou"' >&2; exit 1; }
        [ -n "$(g status --porcelain)" ] || { echo "Sem alterações para guardar."; exit 0; }

        if g remote get-url "$REMOTE" >/dev/null 2>&1; then g remote set-url "$REMOTE" "$REPO_URL"; else g remote add "$REMOTE" "$REPO_URL"; fi

        BRANCH="$(g branch --show-current)"
        if [[ "$BRANCH" != servidor/* ]]; then
            BRANCH="servidor/$(date +%Y%m%d-%H%M%S)"
            g switch -c "$BRANCH"
        fi

        g add -A
        g reset -q -- .env '.env.*' 2>/dev/null || true
        g diff --cached --quiet && { echo "Sem alterações para guardar."; exit 0; }
        g commit -q -m "$MSG"
        GIT_ASKPASS="$PWD/scripts/git.sh" GIT_TERMINAL_PROMPT=0 g push -u "$REMOTE" "$BRANCH"

        echo "Guardado no ramo $BRANCH."
        echo "Para juntar ao principal abra: ${REPO_URL%.git}/compare/$BRANCH?expand=1"
        ;;
    *)
        echo 'Uso: bash scripts/git.sh estado | guardar "mensagem"'
        ;;
esac
