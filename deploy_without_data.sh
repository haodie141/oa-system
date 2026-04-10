#!/bin/bash
# ================================================================
# OA系统 服务器部署脚本（不同步数据库）
# 适用于：代码/配置更新，服务器数据库保持不变
# 运行环境：WSL / Linux / macOS
# 安装依赖：sudo apt install sshpass rsync
# 运行方式：bash deploy_without_data.sh
# ================================================================

set -e

# ============ 配置项（按实际情况修改） ============
SERVER_HOST="115.190.148.121"
SERVER_USER="root"
SERVER_PASS="Ab@20882088"
SERVER_DIR="/opt/gouguoa"
SERVER_PORT="5001"

# 本地项目路径（自动获取脚本所在目录）
LOCAL_DIR="$(cd "$(dirname "$0")" && pwd)"

# 数据库 root 密码（仅用于等待 MySQL 就绪检测）
DB_ROOT_PASS="gouguoa_root_2024"

# SSH 通用参数
SSH_OPTS="-o StrictHostKeyChecking=no -o ServerAliveInterval=30 -o ConnectTimeout=15"

# ============ 彩色输出 ============
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m'
info()  { echo -e "${GREEN}[INFO]${NC} $1"; }
warn()  { echo -e "${YELLOW}[WARN]${NC} $1"; }
error() { echo -e "${RED}[ERR ]${NC} $1"; exit 1; }
step()  { echo -e "\n${GREEN}[$1]${NC} $2"; }

# ============ 开始 ============
echo ""
echo "================================================================"
echo "  OA系统 服务器部署脚本（不同步数据库）"
echo "  目标服务器: ${SERVER_USER}@${SERVER_HOST}"
echo "  部署目录:   ${SERVER_DIR}"
echo "  访问端口:   ${SERVER_PORT}"
echo "  数据库:     服务器现有数据库保持不变"
echo "================================================================"

# ============ 前置检查 ============
step "0/2" "检查本地依赖..."
for cmd in sshpass rsync ssh; do
    command -v "$cmd" >/dev/null 2>&1 \
        || error "缺少命令: $cmd\n  请安装：sudo apt install sshpass rsync"
done
info "依赖检查通过"

# ============ 步骤1：同步项目文件 ============
step "1/2" "同步项目文件到服务器..."
warn "以下目录不会被同步：.git / vendor / runtime缓存 / public/storage / public/backup"
sshpass -p "$SERVER_PASS" rsync -az --progress \
    -e "ssh ${SSH_OPTS}" \
    --exclude='.git/' \
    --exclude='runtime/log/' \
    --exclude='runtime/cache/' \
    --exclude='runtime/temp/' \
    --exclude='vendor/' \
    --exclude='public/storage/' \
    --exclude='public/backup/' \
    --exclude='.env.debug' \
    "$LOCAL_DIR/" \
    "${SERVER_USER}@${SERVER_HOST}:${SERVER_DIR}/"
info "文件同步完成"

# ============ 步骤2：服务器执行部署 ============
step "2/2" "在服务器执行部署..."
sshpass -p "$SERVER_PASS" ssh -T ${SSH_OPTS} "${SERVER_USER}@${SERVER_HOST}" <<REMOTE
set -e

echo "  -> 进入部署目录：${SERVER_DIR}"
cd "${SERVER_DIR}"

echo "  -> 写入服务器端环境变量（端口 ${SERVER_PORT}）..."
echo "NGINX_PORT=${SERVER_PORT}" > .env

echo "  -> 检查 docker compose 插件..."
if ! docker compose version >/dev/null 2>&1; then
    echo "  -> docker compose 插件未找到，正在安装..."
    apt-get update -qq
    apt-get install -y -qq docker-compose-plugin 2>/dev/null || \
    apt-get install -y -qq docker-compose-v2 2>/dev/null || \
    { echo "❌ 无法安装 docker compose 插件，请手动执行: apt install docker-compose-plugin"; exit 1; }
    echo "  -> docker compose 安装完成 ✅"
fi

if [ ! -f /etc/docker/daemon.json ]; then
    echo "  -> 配置 Docker 镜像加速（首次）..."
    mkdir -p /etc/docker
    echo '{"registry-mirrors":["https://mirror.ccs.tencentyun.com","https://hub-mirror.c.163.com","https://docker.m.daocloud.io"]}' > /etc/docker/daemon.json
    systemctl daemon-reload
    systemctl restart docker
    sleep 5
    echo "  -> Docker 镜像加速已配置 ✅"
fi

echo "  -> 创建必要目录并设置权限（容器启动前）..."
mkdir -p runtime/log runtime/cache runtime/temp config public/storage public/backup
chmod -R 777 runtime config public/storage public/backup

if docker container inspect gouguoa_app >/dev/null 2>&1; then
    echo "  -> 容器已存在，仅确保启动（跳过构建）..."
    docker compose up -d
else
    echo "  -> 首次部署，构建镜像（约需3-5分钟）..."
    docker compose up -d --build
fi

echo "  -> 重启应用容器（清除 PHP Opcache）..."
docker compose restart app

echo ""
echo "  容器运行状态："
docker compose ps
REMOTE

echo ""
echo "================================================================"
echo -e "${GREEN}✅ 部署完成！${NC}"
echo "   访问地址: http://${SERVER_HOST}:${SERVER_PORT}"
echo "   提示：服务器数据库未被修改"
echo "================================================================"
