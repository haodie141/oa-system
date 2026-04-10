# 勾股OA Docker 部署指南

## 环境要求

| 依赖 | 版本 | 说明 |
|------|------|------|
| Docker Desktop | >= 24.0 | Windows 版本 |
| Docker Compose | >= 2.0 | 随 Docker Desktop 附带 |

> **无需**在本机安装 PHP、MySQL、Nginx，全部通过容器提供。

---

## 一、首次部署步骤

### 1. 确认 Docker Desktop 已启动

打开 Docker Desktop，确保状态为 **Running**。

### 2. 复制环境配置文件

在项目根目录执行（PowerShell）：

```powershell
Copy-Item .env.docker .env
```

### 3. 构建并启动所有服务

```powershell
docker compose up -d --build
```

首次构建需要下载镜像和安装 Composer 依赖，约需 **5~15 分钟**（取决于网速）。

### 4. 查看启动日志（可选，确认无报错）

```powershell
docker compose logs -f
```

### 5. 访问安装向导

浏览器打开：**http://localhost:8080**

系统会自动跳转到安装页面 `/install/index`，按提示填写：

| 字段 | 填写值 |
|------|--------|
| 数据库主机 | `db` |
| 数据库名 | `gouguoa` |
| 用户名 | `gouguoa` |
| 密码 | `gouguoa_pass_2024` |
| 表前缀 | `oa_` |

> ⚠️ **注意**：数据库主机必须填 `db`（Docker 内网服务名），**不是** `localhost` 或 `127.0.0.1`。

---

## 二、常用命令

```powershell
# 启动（后台运行）
docker compose up -d

# 停止
docker compose down

# 重启某个服务（如 app）
docker compose restart app

# 查看运行状态
docker compose ps

# 查看日志
docker compose logs -f app
docker compose logs -f nginx
docker compose logs -f db

# 进入 PHP 容器执行命令
docker compose exec app bash

# 重新构建（代码有重大变更时）
docker compose up -d --build app
```

---

## 三、端口说明

| 服务 | 容器端口 | 宿主机端口 |
|------|----------|------------|
| Nginx | 80 | **8080** |
| MySQL | 3306 | **3306** |

如 8080 端口冲突，修改 `docker-compose.yml` 中 nginx 的 `ports` 配置：

```yaml
ports:
  - "9090:80"  # 改为其他端口
```

---

## 四、数据持久化

MySQL 数据存储在 Docker 卷 `gouguoa_db_data` 中，`docker compose down` **不会**删除数据。

若要彻底清除数据重新安装：

```powershell
docker compose down -v
```

---

## 五、重新安装

如需重新运行安装向导：

```powershell
# 进入容器删除安装锁
docker compose exec app rm -f config/install.lock
```

然后重新访问 http://localhost:8080/install/index

---

## 六、文件结构说明

```
office/
├── docker/
│   ├── nginx/
│   │   └── default.conf        # Nginx 配置（含 ThinkPHP 伪静态）
│   ├── php/
│   │   └── php-custom.conf     # PHP 自定义配置
│   └── mysql/
│       └── my.cnf              # MySQL 配置
├── Dockerfile                  # PHP 8.2-FPM 镜像构建
├── docker-compose.yml          # 多服务编排
├── .env.docker                 # Docker 专用环境变量模板
└── DEPLOY.md                   # 本文档
```

---

## 七、常见问题

**Q: 安装页面进度条卡在 99%？**  
A: 检查 `config` 目录权限。进入容器执行：`chmod -R 777 /var/www/html/config`

**Q: 上传文件失败？**  
A: 检查 `public/storage` 目录权限。

**Q: 验证码不显示？**  
A: GD 扩展已内置，若仍有问题重建镜像：`docker compose build --no-cache app`

**Q: 数据库连接失败？**  
A: 安装向导中数据库主机必须填 `db`，等待数据库服务完全就绪（healthcheck 通过）后再安装。
