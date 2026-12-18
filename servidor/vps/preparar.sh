#!/usr/bin/env bash
# Prepara um VPS Ubuntu novo (1 GB) para a Olívia: atualizações, fuso, swap, usuário, firewall.
# Roteiro completo: docs/09-servidor-vps.md
# Uso (como root, uma vez só):  bash preparar.sh [usuario]     (padrão: olivia)
set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Rode como root (é o primeiro acesso ao VPS)." >&2
    exit 1
fi

USUARIO="${1:-olivia}"

echo "==> Atualizando o Ubuntu"
export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get -y upgrade
apt-get install -y ufw fail2ban unattended-upgrades git curl

echo "==> Fuso horário (backup diário e horários do PDV)"
timedatectl set-timezone America/Sao_Paulo

echo "==> Swap de 2 GB (picos do composer e das atualizações; com 1 GB de memória)"
if ! swapon --show | grep -q /swapfile; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi
# Só usa o disco quando a memória acabar de fato
echo 'vm.swappiness=10' > /etc/sysctl.d/99-olivia.conf
sysctl -p /etc/sysctl.d/99-olivia.conf

echo "==> Usuário ${USUARIO} (roda o sistema; root só para administrar)"
# Sem senha: entra só pela chave SSH (a mesma do root)
if ! id "$USUARIO" >/dev/null 2>&1; then
    adduser --disabled-password --gecos "" "$USUARIO"
fi
# sudo sem senha só durante a instalação (o instalar.sh apaga no fim); depois, só recarregar o PHP (atualizar.sh)
echo "${USUARIO} ALL=(root) NOPASSWD: ALL" > /etc/sudoers.d/olivia-instalacao
echo "${USUARIO} ALL=(root) NOPASSWD: /usr/bin/systemctl reload php8.4-fpm" > /etc/sudoers.d/olivia
chmod 440 /etc/sudoers.d/olivia-instalacao /etc/sudoers.d/olivia
visudo -cf /etc/sudoers.d/olivia-instalacao
visudo -cf /etc/sudoers.d/olivia
# Mesma chave SSH do root, se houver
if [ -f /root/.ssh/authorized_keys ]; then
    install -d -m 700 -o "$USUARIO" -g "$USUARIO" "/home/${USUARIO}/.ssh"
    install -m 600 -o "$USUARIO" -g "$USUARIO" /root/.ssh/authorized_keys "/home/${USUARIO}/.ssh/authorized_keys"
fi

echo "==> SSH só com chave (sem senha; root só com chave)"
# Só com chave cadastrada, para ninguém ficar trancado para fora. O 10- vem antes do 50-cloud-init (que liga a senha):
# no sshd vale o primeiro valor lido.
if [ -s /root/.ssh/authorized_keys ]; then
    printf 'PasswordAuthentication no\nKbdInteractiveAuthentication no\nPermitRootLogin prohibit-password\nX11Forwarding no\nMaxAuthTries 3\n' \
        > /etc/ssh/sshd_config.d/10-olivia.conf
    sshd -t
    systemctl reload ssh
else
    echo "!! Sem chave SSH no root: a senha do SSH continua ligada (cadastre a chave e rode de novo)."
fi

echo "==> Atualizações de segurança automáticas"
printf 'APT::Periodic::Update-Package-Lists "1";\nAPT::Periodic::Unattended-Upgrade "1";\n' > /etc/apt/apt.conf.d/20auto-upgrades

echo "==> Bloqueio de quem erra a senha do SSH várias vezes"
systemctl enable --now fail2ban

echo "==> Firewall: SSH, HTTP e HTTPS"
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable

echo
echo "Pronto. Agora entre como ${USUARIO} (ssh ${USUARIO}@<ip do VPS>) e siga o docs/09-servidor-vps.md."
