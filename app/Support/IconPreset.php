<?php

declare(strict_types=1);

namespace App\Support;

use Filament\Actions\View\ActionsIconAlias;
use Filament\Notifications\View\NotificationsIconAlias;
use Filament\Schemas\View\SchemasIconAlias;
use Filament\Support\Facades\FilamentIcon;
use Filament\Support\Icons\IconManager;
use Filament\Support\View\SupportIconAlias;
use Filament\Tables\View\TablesIconAlias;
use Filament\View\PanelsIconAlias;
use Filament\Widgets\View\WidgetsIconAlias;
use WeakMap;

final class IconPreset
{
    /** @var WeakMap<object, true>|null */
    private static ?WeakMap $registeredApps = null;

    public static function register(): void
    {
        $aliases = self::aliases();

        FilamentIcon::register($aliases);

        $app = app();
        self::$registeredApps ??= new WeakMap;

        if (isset(self::$registeredApps[$app])) {
            return;
        }

        self::$registeredApps[$app] = true;

        $app->afterResolving(IconManager::class, static function (IconManager $manager) use ($aliases): void {
            $manager->register($aliases);
        });
    }

    /**
     * Unified Lucide icon overrides for Filament v5 chrome aliases.
     *
     * @return array<string, string>
     */
    public static function aliases(): array
    {
        return [
            // Panels: sidebar, global search, theme switcher, user & tenant menus
            PanelsIconAlias::GLOBAL_SEARCH_FIELD => 'lucide-search',
            PanelsIconAlias::PAGES_DASHBOARD_ACTIONS_FILTER => 'lucide-sliders-horizontal',
            PanelsIconAlias::PAGES_DASHBOARD_NAVIGATION_ITEM => 'lucide-layout-dashboard',
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON => 'lucide-panel-left-close',
            PanelsIconAlias::SIDEBAR_COLLAPSE_BUTTON_RTL => 'lucide-panel-right-close',
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON => 'lucide-panel-left-open',
            PanelsIconAlias::SIDEBAR_EXPAND_BUTTON_RTL => 'lucide-panel-right-open',
            PanelsIconAlias::SIDEBAR_GROUP_COLLAPSE_BUTTON => 'lucide-chevron-up',
            PanelsIconAlias::SIDEBAR_OPEN_DATABASE_NOTIFICATIONS_BUTTON => 'lucide-bell',
            PanelsIconAlias::SUB_NAVIGATION_MOBILE_MENU_BUTTON => 'lucide-menu',
            PanelsIconAlias::TENANT_MENU_BILLING_BUTTON => 'lucide-credit-card',
            PanelsIconAlias::TENANT_MENU_PROFILE_BUTTON => 'lucide-building-2',
            PanelsIconAlias::TENANT_MENU_REGISTRATION_BUTTON => 'lucide-plus',
            PanelsIconAlias::TENANT_MENU_TOGGLE_BUTTON => 'lucide-chevrons-up-down',
            PanelsIconAlias::THEME_SWITCHER_LIGHT_BUTTON => 'lucide-sun',
            PanelsIconAlias::THEME_SWITCHER_DARK_BUTTON => 'lucide-moon',
            PanelsIconAlias::THEME_SWITCHER_SYSTEM_BUTTON => 'lucide-monitor',
            PanelsIconAlias::TOPBAR_CLOSE_SIDEBAR_BUTTON => 'lucide-x',
            PanelsIconAlias::TOPBAR_OPEN_SIDEBAR_BUTTON => 'lucide-menu',
            PanelsIconAlias::TOPBAR_GROUP_TOGGLE_BUTTON => 'lucide-chevron-down',
            PanelsIconAlias::TOPBAR_OPEN_DATABASE_NOTIFICATIONS_BUTTON => 'lucide-bell',
            PanelsIconAlias::USER_MENU_PROFILE_ITEM => 'lucide-circle-user',
            PanelsIconAlias::USER_MENU_LOGOUT_BUTTON => 'lucide-log-out',
            PanelsIconAlias::USER_MENU_TOGGLE_BUTTON => 'lucide-chevrons-up-down',
            PanelsIconAlias::WIDGETS_ACCOUNT_LOGOUT_BUTTON => 'lucide-log-out',

            // Tables: search, filters, sorting, empty states, boolean columns
            TablesIconAlias::ACTIONS_COLUMN_MANAGER => 'lucide-columns-3',
            TablesIconAlias::ACTIONS_DISABLE_REORDERING => 'lucide-check',
            TablesIconAlias::ACTIONS_ENABLE_REORDERING => 'lucide-arrow-up-down',
            TablesIconAlias::ACTIONS_FILTER => 'lucide-list-filter',
            TablesIconAlias::ACTIONS_GROUP => 'lucide-ellipsis-vertical',
            TablesIconAlias::ACTIONS_OPEN_BULK_ACTIONS => 'lucide-ellipsis-vertical',
            TablesIconAlias::COLUMNS_COLLAPSE_BUTTON => 'lucide-chevron-down',
            TablesIconAlias::COLUMNS_ICON_COLUMN_FALSE => 'lucide-circle-x',
            TablesIconAlias::COLUMNS_ICON_COLUMN_TRUE => 'lucide-circle-check',
            TablesIconAlias::EMPTY_STATE => 'lucide-inbox',
            TablesIconAlias::FILTERS_REMOVE_ALL_BUTTON => 'lucide-x',
            TablesIconAlias::GROUPING_COLLAPSE_BUTTON => 'lucide-chevron-up',
            TablesIconAlias::HEADER_CELL_SORT_ASC_BUTTON => 'lucide-chevron-up',
            TablesIconAlias::HEADER_CELL_SORT_BUTTON => 'lucide-chevrons-up-down',
            TablesIconAlias::HEADER_CELL_SORT_DESC_BUTTON => 'lucide-chevron-down',
            TablesIconAlias::REORDER_HANDLE => 'lucide-grip-vertical',
            TablesIconAlias::SEARCH_FIELD => 'lucide-search',

            // Support: modal close, breadcrumbs, pagination, collapsible sections
            SupportIconAlias::BADGE_DELETE_BUTTON => 'lucide-x',
            SupportIconAlias::BREADCRUMBS_SEPARATOR => 'lucide-chevron-right',
            SupportIconAlias::BREADCRUMBS_SEPARATOR_RTL => 'lucide-chevron-left',
            SupportIconAlias::MODAL_CLOSE_BUTTON => 'lucide-x',
            SupportIconAlias::PAGINATION_FIRST_BUTTON => 'lucide-chevrons-left',
            SupportIconAlias::PAGINATION_FIRST_BUTTON_RTL => 'lucide-chevrons-right',
            SupportIconAlias::PAGINATION_LAST_BUTTON => 'lucide-chevrons-right',
            SupportIconAlias::PAGINATION_LAST_BUTTON_RTL => 'lucide-chevrons-left',
            SupportIconAlias::PAGINATION_NEXT_BUTTON => 'lucide-chevron-right',
            SupportIconAlias::PAGINATION_NEXT_BUTTON_RTL => 'lucide-chevron-left',
            SupportIconAlias::PAGINATION_PREVIOUS_BUTTON => 'lucide-chevron-left',
            SupportIconAlias::PAGINATION_PREVIOUS_BUTTON_RTL => 'lucide-chevron-right',
            SupportIconAlias::SECTION_COLLAPSE_BUTTON => 'lucide-chevron-up',

            // Notifications: status indicators & close button
            NotificationsIconAlias::DATABASE_MODAL_EMPTY_STATE => 'lucide-bell-off',
            NotificationsIconAlias::NOTIFICATION_CLOSE_BUTTON => 'lucide-x',
            NotificationsIconAlias::NOTIFICATION_DANGER => 'lucide-circle-alert',
            NotificationsIconAlias::NOTIFICATION_INFO => 'lucide-info',
            NotificationsIconAlias::NOTIFICATION_SUCCESS => 'lucide-circle-check',
            NotificationsIconAlias::NOTIFICATION_WARNING => 'lucide-triangle-alert',

            // Actions: CRUD, replicate, restore, export/import, confirmation modal
            ActionsIconAlias::ACTION_GROUP => 'lucide-ellipsis-vertical',
            ActionsIconAlias::CREATE_ACTION_GROUPED => 'lucide-plus',
            ActionsIconAlias::DELETE_ACTION => 'lucide-trash-2',
            ActionsIconAlias::DELETE_ACTION_GROUPED => 'lucide-trash-2',
            ActionsIconAlias::DELETE_ACTION_MODAL => 'lucide-trash-2',
            ActionsIconAlias::DETACH_ACTION => 'lucide-unlink',
            ActionsIconAlias::DETACH_ACTION_MODAL => 'lucide-unlink',
            ActionsIconAlias::DISSOCIATE_ACTION => 'lucide-unlink',
            ActionsIconAlias::DISSOCIATE_ACTION_MODAL => 'lucide-unlink',
            ActionsIconAlias::EDIT_ACTION => 'lucide-square-pen',
            ActionsIconAlias::EDIT_ACTION_GROUPED => 'lucide-square-pen',
            ActionsIconAlias::EXPORT_ACTION_GROUPED => 'lucide-download',
            ActionsIconAlias::FORCE_DELETE_ACTION => 'lucide-trash-2',
            ActionsIconAlias::FORCE_DELETE_ACTION_GROUPED => 'lucide-trash-2',
            ActionsIconAlias::FORCE_DELETE_ACTION_MODAL => 'lucide-trash-2',
            ActionsIconAlias::IMPORT_ACTION_GROUPED => 'lucide-upload',
            ActionsIconAlias::MODAL_CONFIRMATION => 'lucide-triangle-alert',
            ActionsIconAlias::REPLICATE_ACTION => 'lucide-copy',
            ActionsIconAlias::REPLICATE_ACTION_GROUPED => 'lucide-copy',
            ActionsIconAlias::RESTORE_ACTION => 'lucide-rotate-ccw',
            ActionsIconAlias::RESTORE_ACTION_GROUPED => 'lucide-rotate-ccw',
            ActionsIconAlias::RESTORE_ACTION_MODAL => 'lucide-rotate-ccw',
            ActionsIconAlias::VIEW_ACTION => 'lucide-eye',
            ActionsIconAlias::VIEW_ACTION_GROUPED => 'lucide-eye',

            // Schemas: Callout, Tabs, Wizard
            SchemasIconAlias::COMPONENTS_CALLOUT_DANGER => 'lucide-circle-alert',
            SchemasIconAlias::COMPONENTS_CALLOUT_INFO => 'lucide-info',
            SchemasIconAlias::COMPONENTS_CALLOUT_SUCCESS => 'lucide-circle-check',
            SchemasIconAlias::COMPONENTS_CALLOUT_WARNING => 'lucide-triangle-alert',
            SchemasIconAlias::COMPONENTS_TABS_DROPDOWN_TRIGGER_BUTTON => 'lucide-chevron-down',
            SchemasIconAlias::COMPONENTS_TABS_MORE_TABS_BUTTON => 'lucide-ellipsis',
            SchemasIconAlias::COMPONENTS_WIZARD_COMPLETED_STEP => 'lucide-check',

            // Widgets: Chart
            WidgetsIconAlias::CHART_WIDGET_FILTER => 'lucide-sliders-horizontal',
            WidgetsIconAlias::CHART_WIDGET_EMPTY_STATE => 'lucide-chart-column',
        ];
    }
}
