# laravel-filament-starter

基于 **Laravel 13 + Filament 5 + FrankenPHP (Octane) + PostgreSQL + Valkey** 的极薄后台模板仓库。全部可复用 UI/安全/观测逻辑已收口至公开包 [`sunmingyang/filament-kit`](../packages/filament-kit)，本仓库仅维护项目骨架与自动追新（Dependabot + CI）。

## 开箱即用能力

- **后台安全**：TOTP + Passkey MFA（`adriaanzon/filament-passkeys`）、DB 驱动隐身入口路径、Host 隔离（404）与 Octane 动态 RP ID、`filament-shield` RBAC。
- **后台体验**：⌘K 菜单搜索命令面板、环境标识徽章与生产告警边框、侧边栏手风琴、中英语言切换、`LineListInput` / `IpAllowlistInput`。
- **DB 驱动配置**：`spatie/laravel-settings` + `ManageConsoleSettings`（零 `.env` 业务参数）。
- **队列与观测**：`Horizon` + `Telescope`（生产默认关闭，支持后台一键临时开启 30 分钟 + 自动 prune）+ `Log Viewer` + `Sentry`（内置脱敏 Scrubber）+ `Health` + `Schedule Monitor`。

## 本地起步

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

> **发布 `sunmingyang/filament-kit` 到 Packagist 后**：删除 `composer.json` 中的 `repositories.filament-kit` 并将 `"sunmingyang/filament-kit"` 约束改为 `"^1.0"` 即可脱离本地路径依赖。
