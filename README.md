# Nova Admin

通用后台管理系统（ThinkPHP 8 API + Vue3 Element Plus）。

## 预览图
nova-admin-preview.png
![图片描述](nova-admin-preview.png)

## 已实现模块

- 登录认证（账号密码 + 图形验证码）+ JWT
- 个人中心（资料 / 改密）
- 用户 / 角色 / 菜单 RBAC（含按钮权限）
- 字典管理、系统参数
- 登录日志、操作日志
- **通用业务能力**：ProTable、多条件筛选、批量启停/删除、CSV 导入导出工具
- **内容管理 CMS**：公告通知、资讯文章、文章分类、素材资源库（上传/预览/删除）
- **数据统计与仪表盘**：核心指标卡片、折线/柱状/饼图、业务报表导出

## 技术栈


| 端   | 技术                                                                     |
| --- | ---------------------------------------------------------------------- |
| 后端  | ThinkPHP 8、MySQL 8、firebase/php-jwt                                    |
| 前端  | Vue 3、Vite、TypeScript、Element Plus、Pinia、Vue Router、ECharts、WangEditor |




## 目录结构

```text
nova-admin/
├── database/nova_admin.sql   # 完整建表 + 种子数据（含 CMS / 仪表盘）
├── docker/                   # PHP-FPM / Nginx 镜像与配置
├── docker-compose.yml        # Docker 一键部署
├── tp-api/                   # ThinkPHP 8 API
├── frontend/                 # Vue3 管理端
├── LICENSE
└── README.md
```



## 快速开始



### 1. 初始化数据库

```bash
mysql -uroot -p --default-character-set=utf8mb4 < database/nova_admin.sql
```



### 2. 启动后端

```bash
cd tp-api
cp .env.example .env
# 编辑 .env 中的数据库账号密码与 JWT_SECRET（至少 32 字节）
composer install
php think run -p 8787
```

接口前缀：`http://127.0.0.1:8787/api`

### 3. 启动前端

```bash
cd frontend
cp .env.example .env.development
npm install
npm run dev
```

浏览器访问：`http://127.0.0.1:5173`

开发环境已将 `/api` 代理到 `http://127.0.0.1:8787`。

### 4. Docker 部署

需要已安装 Docker 与 Docker Compose。首次启动会构建前端静态资源、PHP-FPM 镜像，并自动导入 `database/nova_admin.sql`。

```bash
cd nova-admin
cp .env.example .env
# 生产环境请修改 MYSQL_* 与 JWT_SECRET（至少 32 字节）
docker compose up -d --build
```

浏览器访问：`http://127.0.0.1:8080`（端口由 `.env` 中 `APP_PORT` 控制）

常用命令：

```bash
docker compose logs -f
docker compose down          # 停容器，保留数据卷
docker compose down -v       # 停容器并删除数据库/上传文件卷
```



### 默认账号


| 账号    | 密码       |
| ----- | -------- |
| admin | admin123 |


> 生产环境请立即修改密码，并更换 `JWT_SECRET`。



## 接口约定

统一响应：

```json
{ "code": 0, "msg": "ok", "data": {} }
```

- `code = 0` 成功
- `code = 401` 未登录 / Token 失效
- `code = 403` 无权限

鉴权头：`Authorization: Bearer <token>`

## Roadmap（对照完整清单）

已完成：登录认证、个人中心、RBAC、字典参数、双日志、通用 CRUD 能力、内容管理 CMS、数据仪表盘与报表。

待迭代：

1. 部门管理与数据权限
2. 会员与权益
3. 审批流
4. 定时任务、缓存管理、消息通知
5. Excel 完整导入模板、SSO、多租户



## License

[MIT](./LICENSE)