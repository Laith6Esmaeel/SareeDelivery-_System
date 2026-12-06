<?php

namespace Database\Seeders;

use App\Enums\CaptainStatus;
use App\Enums\UserRole;
use App\Models\Captain;
use App\Models\CustomerAddress;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SareeCoreSeeder extends Seeder
{
    public function run(): void
    {
        // 1. المدير المالي ومشرف العمليات
        User::create([
            'name' => 'أحمد المحاسب (الإدارة المالية)',
            'phone' => '+963991111111',
            'email' => 'finance@saree.sy',
            'password' => Hash::make('password'),
            'role' => UserRole::FINANCE_ADMIN,
            'is_active' => true,
        ]);

        User::create([
            'name' => 'سامر مشرف العمليات',
            'phone' => '+963992222222',
            'email' => 'ops@saree.sy',
            'password' => Hash::make('password'),
            'role' => UserRole::DISPATCHER,
            'is_active' => true,
        ]);

        // 2. عميل تجريبي مع عنوان في المزة
        $customer = User::create([
            'name' => 'ليث إسماعيل',
            'phone' => '+963993621541',
            'role' => UserRole::CUSTOMER,
            'is_active' => true,
        ]);

        CustomerAddress::create([
            'user_id' => $customer->id,
            'label' => 'المنزل',
            'street_details' => 'دمشق - المزة فيلات غربية - جانب حديقة الطلائع - بناء 14 طابق 3',
            'latitude' => 33.50210000,
            'longitude' => 36.24850000,
            'is_default' => true,
        ]);

        // 3. كباتن التوصيل (الأسطول)
        $captainsData = [
            [
                'name' => 'كابتن طارق الخطيب',
                'phone' => '+963994000001',
                'plate' => 'دمشق 458921',
                'model' => 'متور بارت 150 - أحمر وأبيض',
                'custody' => 120000,
                'limit' => 500000,
                'lat' => 33.51150000, // قريب من الشعلان وأبو رمانة
                'lng' => 36.27820000,
            ],
            [
                'name' => 'كابتن مهند الشامي',
                'phone' => '+963994000002',
                'plate' => 'دمشق 772104',
                'model' => 'متور هوندا 125 - أحمر',
                'custody' => 465000, // قريب من السقف لاختبار قاعدة BR-02
                'limit' => 500000,
                'lat' => 33.51220000,
                'lng' => 36.27900000,
            ],
            [
                'name' => 'كابتن بلال العلي',
                'phone' => '+963994000003',
                'plate' => 'دمشق 903412',
                'model' => 'متور سوزوكي 150 - أبيض',
                'custody' => 50000,
                'limit' => 500000,
                'lat' => 33.50650000, // منطقة البرامكة
                'lng' => 36.28600000,
            ],
        ];

        foreach ($captainsData as $cap) {
            $user = User::create([
                'name' => $cap['name'],
                'phone' => $cap['phone'],
                'role' => UserRole::CAPTAIN,
                'is_active' => true,
            ]);

            Captain::create([
                'user_id' => $user->id,
                'vehicle_plate' => $cap['plate'],
                'vehicle_model' => $cap['model'],
                'is_online' => true,
                'status' => CaptainStatus::IDLE,
                'current_cash_custody' => $cap['custody'],
                'max_cash_limit' => $cap['limit'],
                'current_lat' => $cap['lat'],
                'current_lng' => $cap['lng'],
                'last_location_at' => now(),
            ]);
        }

        // 4. التصنيفات والمتاجر والمنتجات لاختبار الطلب متعدد المتاجر
        $restaurantsCat = StoreCategory::create([
            'name_ar' => 'مطاعم ووجبات سريعة',
            'icon_slug' => 'utensils',
            'sort_order' => 1,
        ]);

        $marketCat = StoreCategory::create([
            'name_ar' => 'سوبرماركت ومشروبات',
            'icon_slug' => 'shopping-bag',
            'sort_order' => 2,
        ]);

        $store1 = Store::create([
            'category_id' => $restaurantsCat->id,
            'name' => 'شاورما ومشاوي الشام السريع',
            'address_text' => 'دمشق - الشعلان - شارع حافظ إبراهيم',
            'latitude' => 33.51350000,
            'longitude' => 36.27750000,
            'commission_rate' => 12.00,
            'is_open' => true,
        ]);

        Product::create([
            'store_id' => $store1->id,
            'name' => 'وجبة شاورما عربي دبل',
            'description' => 'خبز صاج محمص، ثومية، مخلل، بطاطا مقلية',
            'price' => 45000,
            'is_available' => true,
        ]);

        Product::create([
            'store_id' => $store1->id,
            'name' => 'سندويش شيش طاووق',
            'description' => 'قطع دجاج مشوي متبل مع كريم ثوم',
            'price' => 28000,
            'is_available' => true,
        ]);

        $store2 = Store::create([
            'category_id' => $marketCat->id,
            'name' => 'ماركت النور 24/7',
            'address_text' => 'دمشق - أبو رمانة - قرب ساحة النجمة',
            'latitude' => 33.51520000,
            'longitude' => 36.27380000,
            'commission_rate' => 8.00,
            'is_open' => true,
        ]);

        Product::create([
            'store_id' => $store2->id,
            'name' => 'عبوة مشروب غازي عائلي 2 لتر',
            'description' => 'بارد وجاهز للتقديم',
            'price' => 15000,
            'is_available' => true,
        ]);

        Product::create([
            'store_id' => $store2->id,
            'name' => 'علبة عصير طبيعي مشكل',
            'description' => '1 لتر بدون سكر مضاف',
            'price' => 18000,
            'is_available' => true,
        ]);
    }
}