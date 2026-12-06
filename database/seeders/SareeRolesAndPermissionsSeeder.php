<?php

namespace Database\Seeders;

use App\Enums\DispatchMode;
use App\Enums\UserRole;
use App\Models\CustomerAddress;
use App\Models\DispatchSetting;
use App\Models\Order;
use App\Models\Store;
use App\Models\User;
use App\Services\Order\MultiStoreOrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SareeRolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. توليد جميع صلاحيات الموارد والصفحات والودجات تلقائياً
        Artisan::call('shield:generate', [
            '--all' => true,
            '--panel' => 'admin',
            '--no-interaction' => true,
        ]);

        // 2. دور المدير المالي والإدارة الشاملة (كامل الصلاحيات)
        $financeRole = Role::firstOrCreate(['name' => 'finance_admin', 'guard_name' => 'web']);
        $financeRole->syncPermissions(Permission::all());

        // 3. دور مشرف العمليات (الرئيسية والمخططات + غرفة العمليات + مراقبة الطلبات والكباتن والمتاجر)
        $dispatcherRole = Role::firstOrCreate(['name' => 'dispatcher', 'guard_name' => 'web']);
        $dispatcherPermissions = Permission::query()
            ->where(function ($q) {
                $q->where('name', 'like', '%Dashboard%')
                    ->orWhere('name', 'like', '%LiveDispatchRoom%')
                    ->orWhere('name', 'like', '%StatsOverview%')
                    ->orWhere('name', 'like', '%Chart%')
                    ->orWhere('name', 'like', '%LatestOrdersWidget%')
                    ->orWhere('name', 'like', 'widget_%')
                    ->orWhere('name', 'like', '%:Order')
                    ->orWhere('name', 'like', '%_order')
                    ->orWhere('name', 'like', '%:Captain')
                    ->orWhere('name', 'like', '%_captain')
                    ->orWhere('name', 'like', 'View%:Store')
                    ->orWhere('name', 'like', 'Update:Store')
                    ->orWhere('name', 'like', 'view%_store')
                    ->orWhere('name', 'like', 'update_store');
            })
            ->get();

        $dispatcherRole->syncPermissions($dispatcherPermissions);

        // 4. ربط الأدوار بحسابات موظفي لوحة التحكم
        $financeUser = User::where('email', 'finance@saree.sy')->first();
        if ($financeUser) {
            $financeUser->syncRoles([$financeRole]);
        }

        $opsUser = User::where('email', 'ops@saree.sy')->first();
        if ($opsUser) {
            $opsUser->syncRoles([$dispatcherRole]);
        }

        // 5. إنشاء طلب تجريبي متعدد المتاجر بوضع MANUAL ليظهر مباشرة في طابور الانتظار والمخططات
        $customer = User::where('role', UserRole::CUSTOMER->value)->first();
        $address = $customer ? CustomerAddress::where('user_id', $customer->id)->first() : null;
        $stores = Store::with('products')->take(2)->get();

        if ($customer && $address && $stores->count() === 2 && Order::count() === 0) {
            DispatchSetting::current()->update(['dispatch_mode' => DispatchMode::MANUAL]);

            $items = [
                [
                    'product_id' => $stores[0]->products->first()->id,
                    'quantity' => 1,
                    'item_note' => 'اختبار جاهزية الداش بورد - متجر 1',
                ],
                [
                    'product_id' => $stores[1]->products->first()->id,
                    'quantity' => 2,
                    'item_note' => 'اختبار جاهزية الداش بورد - متجر 2',
                ],
            ];

            app(MultiStoreOrderService::class)->createOrder(
                customer: $customer,
                addressId: $address->id,
                cartItems: $items,
                cashNote: 'يرجى إحضار فكة لورقة 50,000 ل.س'
            );
        }
    }
}