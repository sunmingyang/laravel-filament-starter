# 项目协作规范

1. **配置真源（STRICT）**：除进程启动与底层基础设施必填项（`APP_KEY`、数据库、Redis、存储驱动、`SENTRY_LARAVEL_DSN`）外，**所有业务/运营/安全开关（含 `message_pusher_endpoint` / `message_pusher_token`）严禁写入 `.env` / `.env.example`**，必须通过 `Spatie Settings` 加密入库并在 Filament 后台可视化控制。
2. **冲突裁决顺序**：`正确性 > 安全 > 性能 > KISS > YAGNI > DRY(Rule of Three) > SOLID`。
3. **Octane 安全与零重复**：严禁在 PHP 静态属性或 Singleton 中存放跨请求可变状态；后台安全、观测脱敏复用 `sunmingyang/filament-kit`，消息推送、SSRF 校验与冷却去重复用 `sunmingyang/laravel-message-pusher`，禁止在项目内重复造轮子。
4. **Blade Icons 性能与写法约束**：`config/blade-icons.php` 已全局关闭组件别名注册（`components.disabled = true`）以规避 Octane/Pulse 预热开销；**严禁在 Blade 中使用 `<x-lucide-*>` / `<x-phosphor-*>` / `<x-solar-*>` / `<x-heroicon-*>` 组件标签**，统一使用 `FilamentIcon`、`<x-icon name="lucide-*" />` 或 `svg('lucide-*')`，构建镜像通过 `php artisan icons:cache` 缓存清单。
5. **交付前必跑**：`php artisan test` 与 `./vendor/bin/pint --test`。
