<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        /* ---------- সব পারমিশন ---------- */
        $crudModules = [
            'categories', 'menu_items', 'ingredients', 'suppliers', 'customers',
            'recipes', 'purchases', 'tables', 'expenses',
        ];

        $all = [];
        foreach ($crudModules as $module) {
            foreach (['view', 'create', 'edit', 'delete'] as $action) {
                $all[] = "$module.$action";
            }
        }

        $all = array_merge($all, [
            // অর্ডার ও কিচেন
            'orders.view', 'orders.create', 'orders.update_status', 'orders.delete',
            'kitchen.view',
            // রিজার্ভেশন
            'reservations.view', 'reservations.create', 'reservations.edit', 'reservations.delete', 'reservations.update_status',
            // স্টক
            'stock_adjustments.view', 'stock_adjustments.create',
            // রিটার্ন
            'sales_returns.view', 'sales_returns.create', 'sales_returns.delete',
            'purchase_returns.view', 'purchase_returns.create', 'purchase_returns.delete',
            // সাপ্লায়ার পেমেন্ট
            'supplier_payments.view', 'supplier_payments.create', 'supplier_payments.delete',
            // ক্যাশ রেজিস্টার
            'register.view', 'register.open', 'register.close',
            // রিপোর্ট
            'reports.sales', 'reports.purchases', 'reports.inventory', 'reports.profit_loss',
            // ইউজার (শুধু super-admin)
            'users.view', 'users.create', 'users.edit',
            // সেটিংস
            'settings.view', 'settings.edit',
        ]);

        foreach ($all as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        /* ---------- super-admin: সব ---------- */
        Role::findOrCreate('super-admin', 'web')->syncPermissions($all);

        /* ---------- admin: দেখা + যোগ + edit; delete ও ইউজার ম্যানেজমেন্ট নয় ---------- */
        $adminPermissions = array_values(array_filter($all, function (string $name): bool {
            return ! str_ends_with($name, '.delete') && ! str_starts_with($name, 'users.');
        }));
        Role::findOrCreate('admin', 'web')->syncPermissions($adminPermissions);

        /* ---------- staff ---------- */
        Role::findOrCreate('staff', 'web')->syncPermissions([
            // মাস্টার ডাটা: শুধু দেখা
            'categories.view', 'menu_items.view', 'ingredients.view', 'suppliers.view',
            'customers.view', 'recipes.view', 'purchases.view', 'tables.view', 'expenses.view',
            // অর্ডার ও কিচেন
            'orders.view', 'orders.create', 'orders.update_status',
            'kitchen.view',
            // রিজার্ভেশন
            'reservations.view', 'reservations.create', 'reservations.update_status',
            // স্টক (wastage এন্ট্রি)
            'stock_adjustments.view', 'stock_adjustments.create',
            // রিটার্ন: শুধু দেখা
            'sales_returns.view', 'purchase_returns.view',
            // ক্যাশ রেজিস্টার
            'register.view', 'register.open', 'register.close',
            // রিপোর্ট: শুধু বিক্রি
            'reports.sales',
        ]);

        /* ---------- রোল ছাড়া ইউজারদের রোল দেওয়া (যাদের আগে থেকে রোল আছে তাদের ছোঁয়া হয় না) ---------- */
        $hasSuperAdmin = User::role('super-admin')->exists();

        User::query()->orderBy('id')->get()->each(function (User $user) use (&$hasSuperAdmin): void {
            if ($user->roles()->exists()) {
                return;
            }

            if (! $hasSuperAdmin) {
                $user->assignRole('super-admin');
                $hasSuperAdmin = true;

                return;
            }

            $user->assignRole('staff');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
