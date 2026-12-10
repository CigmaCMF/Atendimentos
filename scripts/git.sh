#!/usr/bin/env bash
# Git mínimo para quem edita ficheiros no servidor. Tudo fica associado à PESSOA (autor dos commits
# e ramos servidor/<utilizador>/...), não ao token. Nunca faz push forçado nem escreve em main.
#   bash scripts/git.sh estado
#   bash scripts/git.sh guardar <utilizador> "mensagem"   cria ramo próprio, commit e push
#   bash scripts/git.sh ramos   <utilizador>              lista os ramos dessa pessoa no GitHub
#   bash scripts/git.sh apagar  <utilizador> <ramo>       apaga um ramo dessa pessoa (local e GitHub)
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
USERS_FILE="database/seeders/data/team-users.json"
ACTION="${1:-ajuda}"
PERSON="${2:-}"

fail() { echo "$*" >&2; exit 1; }
g() { git -c safe.directory="$PWD" -c core.fileMode=false "$@"; }
remote_git() { GIT_ASKPASS="$PWD/scripts/git.sh" GIT_TERMINAL_PROMPT=0 g "$@"; }
audit() { printf '[%s] git.sh user=%s action=%s %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$PERSON" "$ACTION" "$*" >> storage/logs/commands.log 2>/dev/null || true; }

if [ -z "${GIT_TOKEN:-}" ] && [ ! -r "$TOKEN_FILE" ] && [[ "$REPO_URL" == https://* ]]; then
    fail "Token GitHub não encontrado em $TOKEN_FILE (ou variável GIT_TOKEN)."
fi
g rev-parse --is-inside-work-tree >/dev/null 2>&1 || fail "Esta pasta não é um repositório Git. Peça à equipa técnica para a inicializar."

if g remote get-url "$REMOTE" >/dev/null 2>&1; then g remote set-url "$REMOTE" "$REPO_URL"; else g remote add "$REMOTE" "$REPO_URL"; fi

# Identifica a pessoa pela lista da equipa (nome + email do autor dos commits).
identify() {
    [ -n "$PERSON" ] || fail "Indique o seu utilizador, por exemplo: bash scripts/git.sh $ACTION iosofe ..."
    PERSON="$(printf '%s' "$PERSON" | tr '[:upper:]' '[:lower:]')"
    local row
    row="$(php -r '$u=json_decode(file_get_contents($argv[1]),true); foreach($u as $r){ if($r["username"]===$argv[2]){ echo $r["name"],"|",$r["email"]; exit(0);} } exit(1);' "$USERS_FILE" "$PERSON")" \
        || fail "Utilizador '$PERSON' desconhecido."
    NAME="${row%%|*}"; EMAIL="${row##*|}"
    PREFIX="servidor/$PERSON/"
}
as_person() { g -c user.name="$NAME" -c user.email="$EMAIL" "$@"; }

case "$ACTION" in
    estado)
        echo "Ramo atual: $(g branch --show-current)"
        g status --short
        [ -z "$(g status --porcelain)" ] && echo "Sem alterações."
        ;;
    guardar)
        identify
        MSG="${3:-}"
        [ -n "$MSG" ] || fail 'Indique uma mensagem: bash scripts/git.sh guardar <utilizador> "o que mudou"'
        [ -n "$(g status --porcelain)" ] || { echo "Sem alterações para guardar."; exit 0; }

        BRANCH="$(g branch --show-current)"
        if [[ "$BRANCH" == servidor/* && "$BRANCH" != "$PREFIX"* ]]; then
            fail "O ramo atual ($BRANCH) pertence a outra pessoa. Mude para um ramo seu ou para main."
        fi
        if [[ "$BRANCH" != "$PREFIX"* ]]; then
            BRANCH="${PREFIX}$(date +%Y%m%d-%H%M%S)"
            g switch -c "$BRANCH"
        fi

        g add -A
        g reset -q -- .env '.env.*' 2>/dev/null || true
        g diff --cached --quiet && { echo "Sem alterações para guardar."; exit 0; }
        as_person commit -q -m "$MSG"
        remote_git push -u "$REMOTE" "$BRANCH"
        audit "branch=$BRANCH message=\"$MSG\""

        echo "Guardado no ramo $BRANCH (autor: $NAME)."
        echo "Para juntar ao principal abra: ${REPO_URL%.git}/compare/$BRANCH?expand=1"
        ;;
    ramos)
        identify
        remote_git ls-remote --heads "$REMOTE" "refs/heads/${PREFIX}*" | sed 's|.*refs/heads/||'
        ;;
    apagar)
        identify
        TARGET="${3:-}"
        [[ "$TARGET" == "$PREFIX"* ]] || fail "Só pode apagar ramos seus (que começam por $PREFIX)."
        [ "$(g branch --show-current)" != "$TARGET" ] || fail "Está neste ramo; mude para main antes de o apagar (git switch main)."
        remote_git push "$REMOTE" --delete "$TARGET"
        g branch -D "$TARGET" >/dev/null 2>&1 || true
        audit "branch=$TARGET"
        echo "Ramo $TARGET apagado."
        ;;
    *)
        echo 'Uso: bash scripts/git.sh estado | guardar <utilizador> "mensagem" | ramos <utilizador> | apagar <utilizador> <ramo>'
        ;;
esac
