<x-filament-panels::page>
    <div wire:poll.5s class="saree-ops-wrapper" dir="rtl">

        {{-- 1. شريط التحكم بآلية التوزيع --}}
        <div class="saree-toolbar">
            <div class="saree-toolbar-info">
                <div class="saree-toolbar-icon">⚡</div>
                <div>
                    <h2 class="saree-toolbar-title">محرك توزيع الطلبات الذكي على الكباتن</h2>
                    <p class="saree-toolbar-sub">
                        تحديد سعر التوصيل لحظة الإسناد وفلترة الكباتن حسب القرب وسقف العهدة (BR-02)
                    </p>
                </div>
            </div>

            <div class="saree-mode-switcher">
                <button
                    type="button"
                    wire:click="toggleDispatchMode('AUTO_SMART')"
                    class="saree-mode-btn {{ $dispatchMode->value === 'AUTO_SMART' ? 'active' : '' }}"
                >
                    ⚡ توزيع تلقائي ذكي
                </button>

                <button
                    type="button"
                    wire:click="toggleDispatchMode('MANUAL')"
                    class="saree-mode-btn {{ $dispatchMode->value === 'MANUAL' ? 'active' : '' }}"
                >
                    🎛️ توزيع يدوي (غرفة العمليات)
                </button>
            </div>
        </div>

        {{-- 2. الشبكة الرئيسية: الخريطة الحية + طابور الطلبات --}}
        <div class="saree-ops-grid">

            {{-- الخريطة الحية --}}
            <div class="saree-card">
                <div class="saree-card-header">
                    <h3 class="saree-card-title">🗺️ خريطة انتشار المتورات والمتاجر الحية</h3>

                    <div class="saree-legend">
                        <span><i class="saree-dot" style="background:#10B981;"></i> متاح</span>
                        <span><i class="saree-dot" style="background:#E11D48;"></i> في توصيل</span>
                        <span><i class="saree-dot" style="background:#94A3B8;"></i> غير متصل</span>
                    </div>
                </div>

                <div
                    wire:ignore
                    id="saree-live-map"
                    style="width: 100%; height: 430px; z-index: 1;"
                    data-payload='@json($mapPayload)'
                ></div>
            </div>

            {{-- الطلبات المعلقة والنشطة --}}
            <div style="display: flex; flex-direction: column; gap: 16px;">

                {{-- الطلبات المعلقة --}}
                <div class="saree-card">
                    <div class="saree-card-header">
                        <h3 class="saree-card-title" style="color: #E11D48;">
                            ⏳ طلبات بانتظار التسعير والإسناد ({{ $pendingOrders->count() }})
                        </h3>
                    </div>

                    <div class="saree-card-body">
                        @forelse($pendingOrders as $order)

                            <div class="saree-order-box">

                                {{-- رقم الطلب --}}
                                <div class="saree-order-top">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <strong style="font-size: 0.9rem; color: #0F172A;">
                                            #{{ $order->order_number }}
                                        </strong>

                                        @if($order->isCustomErrand())
                                            <span style="background: #FEF3C7; color: #92400E; font-size: 0.7rem; font-weight: 800; padding: 2px 8px; border-radius: 6px;">
                                                🛠️ طلب خاص: {{ $order->errand_category ?? 'مهمة' }}
                                            </span>
                                        @endif
                                    </div>

                                    <span class="saree-cash-pill">
                                        الأصناف: {{ number_format($order->items_total_amount, 0) }} ل.س
                                    </span>
                                </div>

                                {{-- تفاصيل الطلب --}}
                                <div style="font-size: 0.78rem; color: #334155; line-height: 1.6; margin-bottom: 10px;">

                                    <div>
                                        👤 <strong>العميل:</strong>
                                        {{ $order->customer->name }}
                                        ({{ $order->address->label }})
                                    </div>

                                    <div>
                                        📍 <strong>التسليم:</strong>
                                        {{ $order->address->street_details }}
                                    </div>

                                    {{-- تفاصيل الطلب الخاص --}}
                                    @if($order->isCustomErrand())

                                        @if($order->pickup_address)
                                            <div>
                                                🚩 <strong>مكان التنفيذ/الاستلام:</strong>
                                                {{ $order->pickup_address }}
                                            </div>
                                        @endif

                                        <div>
                                            📝 <strong>المطلوب:</strong>
                                            {{ $order->errand_description }}
                                        </div>

                                        @if($order->requires_cash_advance)
                                            <div style="color: #E11D48; font-weight: 800;">
                                                💰 يتطلب دفع/شراء مسبق من الكابتن
                                            </div>
                                        @endif

                                    @else

                                        <div>
                                            🏪 <strong>المتاجر ({{ $order->subOrders->count() }}):</strong>
                                            {{ $order->subOrders->map(fn($s) => $s->store->name)->implode(' + ') }}
                                        </div>

                                    @endif

                                    {{-- 🎟️ الكوبون والخصم --}}
                                    @if($order->promo_code_str)
                                        <div style="color: #059669; font-weight: 800;">
                                            🎟️ كوبون مطبق: {{ $order->promo_code_str }}

                                            @if($order->discount_amount > 0)
                                                (خصم {{ number_format($order->discount_amount, 0) }} ل.س)
                                            @endif
                                        </div>
                                    @endif

                                    {{-- 📅 موعد التوصيل المجدول --}}
                                    @if($order->scheduled_for)
                                        <div style="color: #0284C7; font-weight: 800;">
                                            📅 موعد التوصيل المجدول:
                                            {{ $order->scheduled_for->format('Y-m-d h:i A') }}
                                        </div>
                                    @endif

                                    {{-- ملاحظة الفكة --}}
                                    @if($order->cash_note)
                                        <div style="color: #B45309; font-weight: 700;">
                                            💵 ملاحظة الفكة: {{ $order->cash_note }}
                                        </div>
                                    @endif

                                </div>

                                {{-- أزرار الإسناد --}}
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">

                                    <button
                                        type="button"
                                        wire:click="openDispatchModal({{ $order->id }}, 'MANUAL')"
                                        class="saree-btn-primary"
                                    >
                                        🏍️ تسعير وإسناد يدوي
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="openDispatchModal({{ $order->id }}, 'AUTO_SMART')"
                                        class="saree-btn-outline"
                                    >
                                        ⚡ تسعير وتوزيع ذكي
                                    </button>

                                </div>

                            </div>

                        @empty

                            <div style="text-align: center; padding: 28px 10px; color: #64748B; font-size: 0.82rem;">
                                ✅ جميع الطلبات موزعة حالياً على الكباتن
                            </div>

                        @endforelse
                    </div>
                </div>

                {{-- الطلبات النشطة --}}
                <div class="saree-card">
                    <div class="saree-card-header">
                        <h3 class="saree-card-title">
                            🚀 طلبات جارية مع الكباتن ({{ $activeOrders->count() }})
                        </h3>
                    </div>

                    <div class="saree-card-body">

                        @forelse($activeOrders as $active)

                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 10px 12px; border: 1px solid #F1F5F9; border-radius: 10px; margin-bottom: 8px; font-size: 0.8rem;">

                                <div>
                                    <strong style="color: #0F172A;">
                                        #{{ $active->order_number }}
                                        •
                                        {{ $active->captain?->user?->name ?? 'بانتظار القبول...' }}
                                    </strong>

                                    <div style="color: #64748B; font-size: 0.74rem;">
                                        {{ $active->status->label() }}
                                        • توصيل:
                                        {{ number_format($active->shared_delivery_fee, 0) }} ل.س
                                    </div>
                                </div>

                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">

                                    <strong style="color: #E11D48;">
                                        {{ number_format($active->total_cash_to_collect, 0) }} ل.س
                                    </strong>

                                    <button
                                        type="button"
                                        wire:click="openRevokeModal({{ $active->id }})"
                                        title="سحب الطلب وإعادة توزيعه (FR-DASH-03)"
                                        style="background: #FEF2F2; color: #DC2626; border: 1px solid #FECACA; padding: 4px 8px; border-radius: 7px; font-size: 0.7rem; font-weight: 700; cursor: pointer;"
                                    >
                                        سحب طارئ
                                    </button>

                                </div>

                            </div>

                        @empty

                            <div style="text-align: center; padding: 18px 10px; color: #94A3B8; font-size: 0.8rem;">
                                لا توجد رحلات توصيل نشطة في هذه اللحظة.
                            </div>

                        @endforelse

                    </div>
                </div>

            </div>

        </div>

        {{-- 3. جدول مراقبة الأسطول والعهدة النقدية الحية --}}
        <div class="saree-card">

            <div class="saree-card-header">
                <h3 class="saree-card-title">
                    🏍️ جدول حالة الكباتن ومؤشر سقف العهدة النقدية (BR-02)
                </h3>

                <span style="font-size: 0.75rem; color: #64748B;">
                    تحديث لحظي كل 5 ثوانٍ
                </span>
            </div>

            <div style="overflow-x: auto;">

                <table class="saree-fleet-table">

                    <thead>
                        <tr>
                            <th>الكابتن</th>
                            <th>لوحة المتور</th>
                            <th>الحالة التشغيلية</th>
                            <th>الكاش في اليد</th>
                            <th>سقف العهدة</th>
                            <th style="width: 180px;">نسبة الامتلاء</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach($captains as $cap)

                            @php
                                $pct = $cap->custodyUsagePercentage();
                                $barColor = $pct >= 80 ? '#E11D48' : ($pct >= 50 ? '#F59E0B' : '#10B981');
                            @endphp

                            <tr>

                                <td>
                                    <strong>{{ $cap->user->name }}</strong>
                                </td>

                                <td>{{ $cap->vehicle_plate }}</td>

                                <td>

                                    @if(!$cap->is_online)

                                        <span style="color: #64748B; font-weight: 700;">
                                            ⚪ غير متصل
                                        </span>

                                    @elseif($cap->status->value === 'BUSY')

                                        <span style="color: #E11D48; font-weight: 700;">
                                            🔴 في توصيل
                                        </span>

                                    @else

                                        <span style="color: #10B981; font-weight: 700;">
                                            🟢 متاح للطلبات
                                        </span>

                                    @endif

                                </td>

                                <td>
                                    <strong style="color: #0F172A;">
                                        {{ number_format($cap->current_cash_custody, 0) }} ل.س
                                    </strong>
                                </td>

                                <td>
                                    {{ number_format($cap->max_cash_limit, 0) }} ل.س
                                </td>

                                <td>

                                    <div style="font-size: 0.72rem; font-weight: 700; color: {{ $barColor }};">
                                        {{ $pct }}%
                                    </div>

                                    <div class="saree-progress-bg">
                                        <div style="width: {{ min(100, $pct) }}%; height: 100%; background: {{ $barColor }};"></div>
                                    </div>

                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        </div>

        {{-- 4. نافذة تحديد سعر التوصيل وإسناد الطلب للكابتن --}}
        @if($selectedOrderId && $this->selectedOrder)

            @php
                $orderObj = $this->selectedOrder;
                $numericFee = max(0, (float) $deliveryFee);
                $computedGrandTotal = (float) $orderObj->items_total_amount + $numericFee;
            @endphp

            <div class="saree-modal-backdrop">

                <div class="saree-modal-box">

                    {{-- عنوان النافذة --}}
                    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 12px; margin-bottom: 12px;">

                        <h3 style="font-size: 1rem; font-weight: 900; color: #0F172A; margin: 0;">

                            {{ $dispatchActionType === 'AUTO_SMART'
                                ? '⚡ تسعير التوصيل والتوزيع الذكي'
                                : '🏍️ تسعير التوصيل وإسناد الطلب للكابتن' }}

                        </h3>

                        <button
                            type="button"
                            wire:click="closeManualAssignModal"
                            style="border: none; background: transparent; font-size: 1.1rem; cursor: pointer; color: #64748B;"
                        >
                            ✕
                        </button>

                    </div>

                    {{-- تفاصيل الطلب داخل نافذة التسعير --}}
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 12px; padding: 12px; margin-bottom: 14px;">

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; margin-bottom: 8px;">

                            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">

                                <strong style="font-size: 0.9rem; color: #0F172A;">
                                    #{{ $orderObj->order_number }}
                                </strong>

                                @if($orderObj->isCustomErrand())

                                    <span style="background: #FEF3C7; color: #92400E; font-size: 0.7rem; font-weight: 800; padding: 2px 8px; border-radius: 6px;">
                                        🛠️ طلب خاص: {{ $orderObj->errand_category ?? 'مهمة' }}
                                    </span>

                                @endif

                            </div>

                            <span class="saree-cash-pill">
                                الأصناف: {{ number_format($orderObj->items_total_amount, 0) }} ل.س
                            </span>

                        </div>

                        <div style="font-size: 0.78rem; color: #334155; line-height: 1.8;">

                            <div>
                                👤 <strong>العميل:</strong>
                                {{ $orderObj->customer->name }}
                                ({{ $orderObj->address->label }})
                            </div>

                            <div>
                                📍 <strong>التسليم:</strong>
                                {{ $orderObj->address->street_details }}
                            </div>

                            @if($orderObj->isCustomErrand())

                                @if($orderObj->pickup_address)
                                    <div>
                                        🚩 <strong>مكان التنفيذ/الاستلام:</strong>
                                        {{ $orderObj->pickup_address }}
                                    </div>
                                @endif

                                <div>
                                    📝 <strong>المطلوب:</strong>
                                    {{ $orderObj->errand_description }}
                                </div>

                                @if($orderObj->requires_cash_advance)
                                    <div style="color: #E11D48; font-weight: 800;">
                                        💰 يتطلب دفع/شراء مسبق من الكابتن
                                    </div>
                                @endif

                            @else

                                <div>
                                    🏪 <strong>المتاجر ({{ $orderObj->subOrders->count() }}):</strong>
                                    {{ $orderObj->subOrders->map(fn($s) => $s->store->name)->implode(' + ') }}
                                </div>

                            @endif

                            {{-- 🎟️ الكوبون والخصم داخل نافذة التسعير --}}
                            @if($orderObj->promo_code_str)

                                <div style="color: #059669; font-weight: 800;">
                                    🎟️ كوبون مطبق: {{ $orderObj->promo_code_str }}

                                    @if($orderObj->discount_amount > 0)
                                        (خصم {{ number_format($orderObj->discount_amount, 0) }} ل.س)
                                    @endif
                                </div>

                            @endif

                            {{-- 📅 موعد التوصيل المجدول داخل نافذة التسعير --}}
                            @if($orderObj->scheduled_for)

                                <div style="color: #0284C7; font-weight: 800;">
                                    📅 موعد التوصيل المجدول:
                                    {{ $orderObj->scheduled_for->format('Y-m-d h:i A') }}
                                </div>

                            @endif

                            {{-- ملاحظة الفكة --}}
                            @if($orderObj->cash_note)

                                <div style="color: #B45309; font-weight: 700;">
                                    💵 ملاحظة الفكة: {{ $orderObj->cash_note }}
                                </div>

                            @endif

                        </div>

                    </div>

                    {{-- صندوق تحديد سعر التوصيل وحساب الإجمالي --}}
                    <div style="background: #FFF1F2; border: 1px solid #FECDD3; border-radius: 12px; padding: 14px; margin-bottom: 14px;">

                        <label style="display: block; font-size: 0.8rem; font-weight: 800; color: #9F1239; margin-bottom: 6px;">
                            💵 حدد سعر التوصيل المطلوب أخذه من العميل (ل.س):
                        </label>

                        <input
                            type="number"
                            min="0"
                            step="500"
                            wire:model.live="deliveryFee"
                            style="width: 100%; padding: 10px 12px; border: 2px solid #E11D48; border-radius: 10px; font-family: 'Cairo', sans-serif; font-size: 1rem; font-weight: 900; color: #0F172A; background: #FFFFFF;"
                        />

                        <div style="display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; font-size: 0.78rem; color: #475569; margin-top: 10px; padding-top: 8px; border-top: 1px dashed #FDA4AF;">

                            <span>
                                قيمة الأصناف:
                                <strong>
                                    {{ number_format($orderObj->items_total_amount, 0) }} ل.س
                                </strong>
                            </span>

                            <span>
                                أجرة التوصيل:
                                <strong style="color: #E11D48;">
                                    + {{ number_format($numericFee, 0) }} ل.س
                                </strong>
                            </span>

                        </div>

                        {{-- عرض الخصم --}}
                        @if($orderObj->discount_amount > 0)

                            <div style="display: flex; justify-content: space-between; font-size: 0.78rem; color: #059669; margin-top: 6px;">

                                <span>
                                    🎟️ الخصم المطبق:
                                </span>

                                <strong>
                                    - {{ number_format($orderObj->discount_amount, 0) }} ل.س
                                </strong>

                            </div>

                        @endif

                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 6px; font-size: 0.88rem; font-weight: 900; color: #0F172A;">

                            <span>
                                الإجمالي النهائي المطلوب كاش من العميل:
                            </span>

                            <span style="background: #E11D48; color: #FFFFFF; padding: 3px 10px; border-radius: 8px;">
                                {{ number_format($computedGrandTotal, 0) }} ل.س
                            </span>

                        </div>

                    </div>

                    {{-- التوزيع الذكي --}}
                    @if($dispatchActionType === 'AUTO_SMART')

                        <p style="font-size: 0.8rem; color: #475569; line-height: 1.6; margin-bottom: 14px;">

                            سيقوم محرك التوزيع الذكي تلقائياً باختيار
                            <strong>أقرب كابتن متاح</strong>
                            للمتجر الأول بحيث لا يتجاوز الإجمالي
                            (<strong>{{ number_format($computedGrandTotal, 0) }} ل.س</strong>)
                            سقف عهدته النقدية.

                        </p>

                        <div style="display: flex; gap: 8px; justify-content: flex-end;">

                            <button
                                type="button"
                                wire:click="closeManualAssignModal"
                                class="saree-btn-outline"
                            >
                                إلغاء
                            </button>

                            <button
                                type="button"
                                wire:click="confirmAutoDispatch"
                                class="saree-btn-primary"
                                style="flex: none; padding: 10px 18px;"
                            >
                                ⚡ تأكيد السعر والتوزيع الذكي
                            </button>

                        </div>

                    {{-- التوزيع اليدوي --}}
                    @else

                        <p style="font-size: 0.78rem; color: #64748B; margin-bottom: 10px;">
                            اختر الكابتن لإسناد الطلب (مرتبون من الأقرب للمتجر الأول):
                        </p>

                        <div style="max-height: 270px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px;">

                            @forelse($this->rankedCaptainsForSelectedOrder as $cap)

                                <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; padding: 12px; border-radius: 12px; border: 1px solid {{ $cap['within_custody_limit'] ? '#E2E8F0' : '#FECDD3' }}; background: {{ $cap['within_custody_limit'] ? '#FFFFFF' : '#FFF1F2' }};">

                                    <div style="font-size: 0.78rem; line-height: 1.6;">

                                        <div style="font-weight: 800; font-size: 0.86rem; color: #0F172A;">

                                            {{ $cap['name'] }}

                                            <span style="color: #64748B;">
                                                ({{ $cap['plate'] }})
                                            </span>

                                        </div>

                                        <div>
                                            📍 البعد عن المتجر:
                                            <strong style="color: #E11D48;">
                                                {{ $cap['distance_km'] }} كم
                                            </strong>
                                            (~{{ $cap['eta_minutes'] }} د)
                                        </div>

                                        <div>
                                            💵 العهدة:
                                            <strong>
                                                {{ number_format($cap['current_custody'], 0) }}
                                            </strong>
                                            /
                                            {{ number_format($cap['max_limit'], 0) }} ل.س
                                        </div>

                                    </div>

                                    @if($cap['within_custody_limit'])

                                        <button
                                            type="button"
                                            wire:click="assignToCaptain({{ $selectedOrderId }}, {{ $cap['id'] }})"
                                            class="saree-btn-primary"
                                            style="flex: none;"
                                        >
                                            إسناد الطلب
                                        </button>

                                    @else

                                        <span style="background: #FEE2E2; color: #B91C1C; font-size: 0.72rem; font-weight: 800; padding: 4px 10px; border-radius: 8px;">
                                            تجاوز سقف العهدة
                                        </span>

                                    @endif

                                </div>

                            @empty

                                <div style="text-align: center; padding: 24px; color: #64748B; font-size: 0.82rem;">
                                    لا يوجد كباتن متصلون ومتاحون حالياً.
                                </div>

                            @endforelse

                        </div>

                    @endif

                </div>

            </div>

        @endif

        {{-- 5. نافذة السحب الطارئ للطلب (FR-DASH-03) --}}
        @if($revokingOrderId)

            <div class="saree-modal-backdrop">

                <div class="saree-modal-box">

                    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 12px; margin-bottom: 12px;">

                        <h3 style="font-size: 1rem; font-weight: 900; color: #DC2626; margin: 0;">
                            ⚠️ سحب طارئ وإعادة توزيع الطلب
                        </h3>

                        <button
                            type="button"
                            wire:click="closeRevokeModal"
                            style="border: none; background: transparent; font-size: 1.1rem; cursor: pointer; color: #64748B;"
                        >
                            ✕
                        </button>

                    </div>

                    <p style="font-size: 0.8rem; color: #475569; margin-bottom: 10px;">
                        سيتم تحرير الكابتن الحالي وإعادة الطلب لطابور التوزيع فوراً. اذكر سبب التدخل:
                    </p>

                    <input
                        type="text"
                        wire:model="revokeReason"
                        placeholder="مثال: تعطل دراجة الكابتن / تأخر في الوصول للمتجر"
                        style="width: 100%; padding: 10px 12px; border: 1px solid #CBD5E1; border-radius: 10px; font-family: 'Cairo', sans-serif; font-size: 0.82rem; margin-bottom: 14px;"
                    />

                    <div style="display: flex; gap: 8px; justify-content: flex-end;">

                        <button
                            type="button"
                            wire:click="closeRevokeModal"
                            class="saree-btn-outline"
                        >
                            إلغاء
                        </button>

                        <button
                            type="button"
                            wire:click="confirmRevokeOrder"
                            class="saree-btn-primary"
                            style="flex: none;"
                        >
                            تأكيد السحب وإعادة التوزيع
                        </button>

                    </div>

                </div>

            </div>

        @endif

    </div>

    {{-- 6. الخريطة الحية --}}
    @push('scripts')

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const mapEl = document.getElementById('saree-live-map');

                if (!mapEl || typeof L === 'undefined') return;

                const payload = JSON.parse(
                    mapEl.dataset.payload || '{"captains":[],"stores":[]}'
                );

                const map = L.map('saree-live-map').setView([33.5125, 36.2780], 14);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; Saree Operations Map'
                }).addTo(map);

                // المتاجر
                payload.stores.forEach(store => {

                    L.circleMarker([store.lat, store.lng], {
                        radius: 8,
                        fillColor: '#0284C7',
                        color: '#FFFFFF',
                        weight: 2,
                        fillOpacity: 0.95
                    })
                    .addTo(map)
                    .bindPopup(`<strong>🏪 ${store.name}</strong>`);

                });

                // الكباتن
                payload.captains.forEach(cap => {

                    const color = !cap.is_online
                        ? '#94A3B8'
                        : (cap.status === 'BUSY' ? '#E11D48' : '#10B981');

                    L.circleMarker([cap.lat, cap.lng], {
                        radius: 10,
                        fillColor: color,
                        color: '#FFFFFF',
                        weight: 2.5,
                        fillOpacity: 1
                    })
                    .addTo(map)
                    .bindPopup(`
                        <div dir="rtl" style="font-family: Cairo, sans-serif;">
                            <strong>🏍️ ${cap.name}</strong><br/>
                            اللوحة: ${cap.plate}<br/>
                            الحالة: ${cap.status_label}<br/>
                            العهدة: ${cap.custody} / ${cap.limit} ل.س
                        </div>
                    `);

                });

            });
        </script>

    @endpush

</x-filament-panels::page>