#!/bin/bash
# ================================================================
# OA系统 服务器部署脚本（含数据库迁移）
# 适用于：首次部署 / 需要将本地数据完整迁移到服务器
# 运行环境：WSL / Linux / macOS
# 安装依赖：sudo apt install sshpass rsync
# ⚠️  警告：此脚本会覆盖服务器上的数据库，请谨慎执行！
# 运行方式：bash deploy_with_data.sh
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

# 数据库配置（与 docker-compose.yml 一致）
DB_CONTAINER="gouguoa_db"
DB_NAME="gouguoa"
DB_ROOT_PASS="gouguoa_root_2024"
DB_USER="gouguoa"
DB_PASS="gouguoa_pass_2024"

# 临时备份文件
DUMP_FILE="/tmp/gouguoa_backup_$(date +%Y%m%d_%H%M%S).sql"

# SSH 通用参数
SSH_OPTS="-o StrictHostKeyChecking=no -o ServerAliveInterval=30 -o ConnectTimeout=15"

# ============ 彩色输出 ============
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m'
info()    { echo -e "${GREEN}[INFO]${NC} $1"; }
warn()    { echo -e "${YELLOW}[WARN]${NC} $1"; }
error()   { echo -e "${RED}[ERR ]${NC} $1"; exit 1; }
step()    { echo -e "\n${GREEN}[$1]${NC} $2"; }

# ============ 开始 ============
echo ""
echo "================================================================"
echo "  OA系统 服务器部署脚本（含数据库迁移）"
echo "  目标服务器: ${SERVER_USER}@${SERVER_HOST}"
echo "  部署目录:   ${SERVER_DIR}"
echo "  访问端口:   ${SERVER_PORT}"
echo "  ⚠️  此操作会完整覆盖服务器的数据库和文件！"
echo "================================================================"
echo ""
read -r -p "确认继续？(输入 yes 继续，其他任意键取消): " CONFIRM
[ "$CONFIRM" != "yes" ] && { echo "已取消"; exit 0; }

# ============ 前置检查 ============
step "0/5" "检查本地依赖..."
for cmd in sshpass rsync ssh scp docker; do
    command -v "$cmd" >/dev/null 2>&1 \
        || error "缺少命令: $cmd\n  请安装：sudo apt install sshpass rsync"
done

docker container inspect "$DB_CONTAINER" >/dev/null 2>&1 \
    || error "本地数据库容器 $DB_CONTAINER 未运行！请先执行: docker compose up -d"
info "依赖检查通过"

# ============ 步骤1：导出本地数据库 ============
step "1/5" "导出本地数据库..."
docker exec "$DB_CONTAINER" \
    mysqldump -u root -p"${DB_ROOT_PASS}" \
    --single-transaction --no-tablespaces --quick \
    "$DB_NAME" > "$DUMP_FILE"
info "导出完成：$(du -sh "$DUMP_FILE" | cut -f1)"

# ============ 步骤2：同步项目文件 ============
step "2/5" "同步项目文件到服务器（排除 .git / vendor / runtime缓存）..."
sshpass -p "$SERVER_PASS" rsync -az --progress \
    -e "ssh ${SSH_OPTS}" \
    --exclude='.git/' \
    --exclude='runtime/log/' \
    --exclude='runtime/cache/' \
    --exclude='runtime/temp/' \
    --exclude='vendor/' \
    --exclude='.env.debug' \
    "$LOCAL_DIR/" \
    "${SERVER_USER}@${SERVER_HOST}:${SERVER_DIR}/"
info "文件同步完成"

# ============ 步骤3：传输数据库备份 ============
step "3/5" "传输数据库备份文件到服务器..."
sshpass -p "$SERVER_PASS" scp ${SSH_OPTS} \
    "$DUMP_FILE" \
    "${SERVER_USER}@${SERVER_HOST}:/tmp/gouguoa_backup.sql"
info "数据库备份传输完成"

# ============ 步骤4：服务器执行部署 ============
step "4/5" "在服务器执行部署..."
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

echo "  -> 构建/重建镜像并启动（约需3-5分钟）..."
docker compose up -d --build

echo "  -> 等待 MySQL 就绪（最多90秒）..."
TRIES=0
until docker compose exec -T db mysqladmin ping -h localhost -u root -p"${DB_ROOT_PASS}" --silent 2>/dev/null; do
    TRIES=\$((TRIES + 1))
    if [ "\$TRIES" -ge 18 ]; then
        echo "MySQL 启动超时！查看日志: docker compose logs db"
        exit 1
    fi
    printf "     等待中... (%d/18)\\r" "\$TRIES"
    sleep 5
done
echo "  -> MySQL 已就绪 ✅"

echo "  -> 安装 PHP 依赖（composer install）..."
docker compose exec -T app composer install --no-dev --optimize-autoloader --no-interaction 2>&1 | tail -5

echo "  -> 导入数据库（约需1-5分钟）..."
# 先把 dump 复制进 DB 容器，再在容器内本地重定向导入
# 原因：ssh heredoc 里 "docker exec -i ... < file" 的 stdin 重定向偶发不稳定，导致 dump 静默截断
docker cp /tmp/gouguoa_backup.sql gouguoa_db:/tmp/backup.sql
if ! docker exec gouguoa_db bash -c "mysql -uroot -p'${DB_ROOT_PASS}' --show-warnings '${DB_NAME}' < /tmp/backup.sql" > /tmp/import.log 2>&1; then
    echo "  ❌ 数据库导入失败！最后 20 行日志："
    tail -20 /tmp/import.log
    exit 1
fi
docker exec gouguoa_db rm -f /tmp/backup.sql
# 导入后校验关键表数量（粗检），防止 dump 在中途静默截断
TABLE_COUNT=\$(docker exec gouguoa_db mysql -uroot -p"${DB_ROOT_PASS}" -Nse "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${DB_NAME}';" 2>/dev/null)
echo "  -> 远程库表数量: \${TABLE_COUNT}"
if [ "\${TABLE_COUNT:-0}" -lt 120 ]; then
    echo "  ⚠️ 表数量异常（\${TABLE_COUNT} < 120），导入可能不完整，请核查！"
    echo "     诊断命令: docker exec gouguoa_db mysql -uroot -p${DB_ROOT_PASS} ${DB_NAME} -e 'SHOW TABLES;'"
    exit 1
fi
echo "  -> 数据库导入完成 ✅ (共 \${TABLE_COUNT} 张表)"

echo "  -> 清理 ThinkPHP runtime 缓存（权限/菜单/模板缓存）..."
docker compose exec -T app bash -c "find /var/www/html/runtime -name '*.php' -path '*/cache/*' -delete 2>/dev/null; rm -rf /var/www/html/runtime/cache /var/www/html/runtime/temp 2>/dev/null; mkdir -p /var/www/html/runtime/cache /var/www/html/runtime/temp; chmod -R 777 /var/www/html/runtime/cache /var/www/html/runtime/temp"
echo "  -> 缓存清理完成 ✅"

echo "  -> 重启应用容器（清除 PHP Opcache）..."
docker compose restart app

echo "  -> 重启 Nginx 以刷新上游 DNS 缓存（避免 502）..."
docker compose restart nginx

echo "  -> 健康检查：访问首页获取 HTTP 状态码..."
sleep 3
HTTP_CODE=\$(curl -sS -o /dev/null -w "%{http_code}" http://127.0.0.1:${SERVER_PORT}/ || echo 000)
echo "     HTTP \${HTTP_CODE}"
if [ "\${HTTP_CODE}" = "502" ] || [ "\${HTTP_CODE}" = "000" ]; then
    echo "     ⚠️ 健康检查失败，请用 docker compose logs app/nginx 排查"
else
    echo "     ✅ Web 服务已响应"
fi

echo "  -> 清理临时文件..."
rm -f /tmp/gouguoa_backup.sql

echo ""
echo "  容器运行状态："
docker compose ps
REMOTE

# ============ 步骤5：清理本地临时文件 ============
step "5/5" "清理本地临时文件..."
rm -f "$DUMP_FILE"
info "清理完成"

echo ""
echo "================================================================"
echo -e "${GREEN}✅ 部署完成！${NC}"
echo "   访问地址: http://${SERVER_HOST}:${SERVER_PORT}"
echo "================================================================"
