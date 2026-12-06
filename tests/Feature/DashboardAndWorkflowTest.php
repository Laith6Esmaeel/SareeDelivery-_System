<?php

namespace Tests\Feature;

use App\Enums\AssignmentStatus;
use App\Enums\CaptainStatus;
use App\Enums\DispatchMode;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Pages\LiveDispatchRoom;
use App\Filament\Resources\CashSettlements\CashSettlementResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Captain;
use App\Models\CashCustodyLedger;
use App\Models\CustomerAddress;
use App\Models\DispatchSetting;
use App\Models\Store;
use App\Models\User;
use App\Services\Finance\CashCustodyService;
use App\Services\Order\MultiStoreOrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use LogicException;
use Tests\TestCase;

class DashboardAndWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_dashboard_access_control_by_user_role(): void
    {
        $financeAdmin = User::where('email', 'finance@saree.sy')->firstOrFail();
        $dispatcher = User::where('email', 'ops@saree.sy')->firstOrFail();
        $customer = User::where('role', UserRole::CUSTOMER->value)->firstOrFail();
        $captainUser = User::where('role', UserRole::CAPTAIN->value)->firstOrFail();

        $this->actingAs($financeAdmin)->get('/admin')->assertStatus(200);

        $this->flushSession();
        $this->actingAs($dispatcher)->get('/admin')->assertStatus(200);

        $this->flushSession();
        $this->actingAs($customer)->get('/admin')->assertStatus(403);

        $this->flushSession();
        $this->actingAs($captainUser)->get('/admin')->assertStatus(403);
    }

    public function test_live_dispatch_room_pricing_and_br02_custody_ceiling(): void
    {
        $dispatcher = User::where('email', 'ops@saree.sy')->firstOrFail();
        $this->actingAs($dispatcher);

        // تهيئة حالة الكابتن مهند الشامي لاختبار الحد الحرج لسقف العهدة (465,000 من أصل 500,000)
        $mohanadCaptain = Captain::whereHas('user', fn ($q) => $q->where('name', 'كابتن مهند الشامي'))->firstOrFail();
        $mohanadCaptain->update([
            'is_online' => true,
            'status' => CaptainStatus::IDLE,
            'current_cash_custody' => 465000,
            'max_cash_limit' => 500000,
        ]);

        $room = new LiveDispatchRoom();

        $room->toggleDispatchMode(DispatchMode::MANUAL->value);
        $this->assertEquals(DispatchMode::MANUAL, DispatchSetting::current()->dispatch_mode);

        // 1. إنشاء طلب من متجرين -> يبدأ بأجرة توصيل 0 بانتظار تسعير المشرف
        $customer = User::where('role', UserRole::CUSTOMER->value)->firstOrFail();
        $address = CustomerAddress::where('user_id', $customer->id)->firstOrFail();
        $stores = Store::with('products')->take(2)->get();

        $order = app(MultiStoreOrderService::class)->createOrder(
            customer: $customer,
            addressId: $address->id,
            cartItems: [
                ['product_id' => $stores[0]->products->first()->id, 'quantity' => 1],
                ['product_id' => $stores[1]->products->first()->id, 'quantity' => 1],
            ],
            cashNote: 'فكة 50 ألف'
        );

        $this->assertEquals(OrderStatus::PENDING_DISPATCH, $order->status);
        $this->assertEquals(2, $order->subOrders()->count());
        $this->assertEquals(0.0, (float) $order->shared_delivery_fee);
        $this->assertEquals((float) $order->items_total_amount, (float) $order->total_cash_to_collect);

        // 2. فتح نافذة التوزيع وتحديد سعر التوصيل = 40,000 ل.س لتجاوز سقف مهند (465,000 / 500,000)
        $room->openDispatchModal($order->id, 'AUTO_SMART');
        $room->deliveryFee = 40000;

        $ranked = $room->getRankedCaptainsForSelectedOrderProperty();
        $mohanad = collect($ranked)->firstWhere('name', 'كابتن مهند الشامي');
        $this->assertNotNull($mohanad);
        $this->assertFalse($mohanad['within_custody_limit']);

        // 3. تأكيد السعر والتوزيع الذكي -> يُحدث سعر التوصيل والإجمالي ويسند لطارق الخطيب
        $room->confirmAutoDispatch();
        $order->refresh();

        $this->assertEquals(OrderStatus::ASSIGNED, $order->status);
        $this->assertEquals(40000.0, (float) $order->shared_delivery_fee);
        $this->assertEquals((float) $order->items_total_amount + 40000.0, (float) $order->total_cash_to_collect);

        $latestAssignment = $order->assignments()->latest()->first();
        $this->assertEquals('كابتن طارق الخطيب', $latestAssignment->captain->user->name);
        $this->assertEquals(AssignmentStatus::OFFERED, $latestAssignment->status);

        // 4. اختبار السحب الطارئ (FR-DASH-03)
        $room->openRevokeModal($order->id);
        $room->revokeReason = 'اختبار السحب الطارئ من غرفة العمليات';
        $room->confirmRevokeOrder();

        $order->refresh();
        $latestAssignment->refresh();
        $this->assertEquals(OrderStatus::PENDING_DISPATCH, $order->status);
        $this->assertNull($order->captain_id);
        $this->assertEquals(AssignmentStatus::REVOKED, $latestAssignment->status);
    }

    public function test_cash_settlement_and_br06_immutable_ledger_audit(): void
    {
        $financeAdmin = User::where('email', 'finance@saree.sy')->firstOrFail();
        $captain = Captain::whereHas('user', fn ($q) => $q->where('name', 'كابتن طارق الخطيب'))->firstOrFail();
        $captain->update(['current_cash_custody' => 120000]);

        $settlement = app(CashCustodyService::class)->settleCaptainCash(
            captainId: $captain->id,
            staffId: $financeAdmin->id,
            settledAmount: 50000,
            notes: 'اختبار تصفية جزئية'
        );

        $captain->refresh();
        $this->assertEquals(70000.0, (float) $captain->current_cash_custody);
        $this->assertStringStartsWith('STL-', $settlement->receipt_number);

        $this->assertFalse(CashSettlementResource::canCreate());
        $this->assertFalse(CashSettlementResource::canEdit($settlement));
        $this->assertFalse(CashSettlementResource::canDelete($settlement));

        $ledgerEntry = CashCustodyLedger::where('settlement_id', $settlement->id)->firstOrFail();
        $this->expectException(LogicException::class);
        $ledgerEntry->update(['signed_amount' => 0]);
    }

    public function test_dispatcher_cannot_manage_users_while_finance_admin_can(): void
    {
        $financeAdmin = User::where('email', 'finance@saree.sy')->firstOrFail();
        $dispatcher = User::where('email', 'ops@saree.sy')->firstOrFail();

        $this->actingAs($financeAdmin);
        $this->assertTrue(UserResource::canViewAny());

        $this->actingAs($dispatcher);
        $this->assertFalse(UserResource::canViewAny());
    }
}