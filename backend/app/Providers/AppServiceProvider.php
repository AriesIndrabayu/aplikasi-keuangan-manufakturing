<?php

namespace App\Providers;

use App\Models\Menu;
use App\Models\Permission;
use App\Observers\MenuObserver;
use App\Observers\PermissionObserver;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Permission\Contracts\PermissionRepositoryInterface;
use App\Repositories\Permission\PermissionRepository;
use App\Repositories\RolePermission\Contracts\RolePermissionRepositoryInterface;
use App\Repositories\RolePermission\RolePermissionRepository;
use App\Repositories\UserRepository;
use App\Services\Authentication\AuthenticationService;
use App\Services\Authentication\Contracts\AuthenticationServiceInterface;
use App\Services\Authentication\Contracts\PasswordResetServiceInterface;
use App\Services\Authentication\PasswordResetService;
use App\Services\Authorization\AuthorizationService;
use App\Services\Authorization\Contracts\AuthorizationServiceInterface;
use App\Services\Menu\Contracts\CurrentUserMenuServiceInterface;
use App\Services\Menu\Contracts\MenuRoleServiceInterface;
use App\Services\Menu\Contracts\MenuServiceInterface;
use App\Services\Menu\CurrentUserMenuService;
use App\Services\Menu\MenuRoleService;
use App\Services\Menu\MenuService;
use App\Services\Permission\Contracts\PermissionServiceInterface;
use App\Services\Permission\PermissionService;
use App\Services\Role\Contracts\RoleServiceInterface;
use App\Services\Role\RoleService;
use App\Services\RolePermission\Contracts\RolePermissionServiceInterface;
use App\Services\RolePermission\RolePermissionService;
use App\Services\User\Contracts\UserManagementServiceInterface;
use App\Services\User\UserManagementService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Repositories Binding
        $this->app->bind(
            UserRepositoryInterface::class,
            UserRepository::class
        );

        // Services Binding
        $this->app->bind(
            AuthenticationServiceInterface::class,
            AuthenticationService::class,
        );

        $this->app->bind(
            PasswordResetServiceInterface::class,
            PasswordResetService::class,
        );

        $this->app->bind(
            UserManagementServiceInterface::class,
            UserManagementService::class
        );

        $this->app->bind(
            RoleServiceInterface::class,
            RoleService::class
        );

        $this->app->bind(
            MenuServiceInterface::class,
            MenuService::class
        );

        $this->app->bind(
            MenuRoleServiceInterface::class,
            MenuRoleService::class
        );

        $this->app->bind(
            CurrentUserMenuServiceInterface::class,
            CurrentUserMenuService::class
        );

        $this->app->bind(
            PermissionRepositoryInterface::class,
            PermissionRepository::class
        );

        $this->app->bind(
            PermissionServiceInterface::class,
            PermissionService::class
        );

        $this->app->bind(
            RolePermissionRepositoryInterface::class,
            RolePermissionRepository::class
        );

        $this->app->bind(
            RolePermissionServiceInterface::class,
            RolePermissionService::class
        );

        $this->app->bind(
            AuthorizationServiceInterface::class,
            AuthorizationService::class
        );

    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Permission::observe(PermissionObserver::class);
        Menu::observe(MenuObserver::class);
    }
}
