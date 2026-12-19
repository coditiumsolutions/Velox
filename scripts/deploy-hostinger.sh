#!/usr/bin/env bash
set -euo pipefail

required_vars=(
  SSH_HOST SSH_PORT SSH_USER DEPLOY_PATH
  APP_NAME APP_ENV APP_DEBUG APP_URL
  DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD
)

for name in "${required_vars[@]}"; do
  if [[ -z "${!name:-}" ]]; then
    echo "Missing required deploy setting: ${name}"
    exit 1
  fi
done

ssh_opts=(
  -i "${HOME}/.ssh/deploy_key"
  -p "${SSH_PORT}"
  -o IdentitiesOnly=yes
  -o StrictHostKeyChecking=yes
)

remote="${SSH_USER}@${SSH_HOST}"
remote_root="${DEPLOY_PATH}"

ssh "${ssh_opts[@]}" "${remote}" "mkdir -p '${remote_root}/public_html' '${remote_root}/storage/logs' '${remote_root}/storage/cache'"

rsync -az \
  -e "ssh -i ${HOME}/.ssh/deploy_key -p ${SSH_PORT} -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes" \
  --exclude '.git/' \
  --exclude '.github/' \
  --exclude '.env' \
  --exclude '.env.*' \
  --exclude 'dbinfo.txt' \
  --exclude '.hostinger/' \
  --exclude 'public/' \
  --exclude 'public_html/' \
  --exclude 'storage/logs/' \
  --exclude 'storage/cache/' \
  --exclude 'storage/settings.json' \
  --exclude 'sql/mysql_hostinger.cnf' \
  ./ "${remote}:${remote_root}/"

rsync -az --delete \
  -e "ssh -i ${HOME}/.ssh/deploy_key -p ${SSH_PORT} -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes" \
  --exclude 'assets/video/*.mp4' \
  public/ "${remote}:${remote_root}/public_html/"

env_file="$(mktemp)"
trap 'rm -f "${env_file}"' EXIT

{
  printf 'APP_NAME=%s\n' "${APP_NAME}"
  printf 'APP_ENV=%s\n' "${APP_ENV}"
  printf 'APP_DEBUG=%s\n' "${APP_DEBUG}"
  printf 'APP_URL=%s\n' "${APP_URL}"
  printf '\n'
  printf 'DB_HOST=%s\n' "${DB_HOST}"
  printf 'DB_PORT=%s\n' "${DB_PORT}"
  printf 'DB_DATABASE=%s\n' "${DB_DATABASE}"
  printf 'DB_USERNAME=%s\n' "${DB_USERNAME}"
  printf 'DB_PASSWORD=%s\n' "${DB_PASSWORD}"
} > "${env_file}"

scp -i "${HOME}/.ssh/deploy_key" -P "${SSH_PORT}" -o IdentitiesOnly=yes -o StrictHostKeyChecking=yes \
  "${env_file}" "${remote}:${remote_root}/.env"

ssh "${ssh_opts[@]}" "${remote}" "chmod 600 '${remote_root}/.env' && chmod 755 '${remote_root}/storage' '${remote_root}/storage/logs' '${remote_root}/storage/cache'"

echo "Deployed ${GITHUB_SHA:-local} to ${remote_root}"
