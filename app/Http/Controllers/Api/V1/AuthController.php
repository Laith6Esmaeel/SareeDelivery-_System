<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
    use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * دخول وتسجيل مباشر للعميل مع حفظ اسمه ورقمه وموقعه (تأجيل OTP مؤقتاً)
     */
    public function directEnter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'address_label' => ['nullable', 'string', 'max:50'],
            'street_details' => ['nullable', 'string', 'max:500'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $user = User::where('phone', $validated['phone'])->first();

            if (! $user) {
                $user = User::create([
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'role' => UserRole::CUSTOMER,
                    'is_active' => true,
                ]);
            } else {
                $user->update([
                    'name' => $validated['name'],
                ]);
            }

            if (! empty($validated['street_details']) || isset($validated['latitude'], $validated['longitude'])) {
                $user->addresses()->update(['is_default' => false]);

                CustomerAddress::create([
                    'user_id' => $user->id,
                    'label' => $validated['address_label'] ?? 'المنزل',
                    'street_details' => $validated['street_details'] ?? 'موقع محدد على الخريطة',
                    'latitude' => $validated['latitude'] ?? 33.5125,
                    'longitude' => $validated['longitude'] ?? 36.2780,
                    'is_default' => true,
                ]);
            }

            return $user;
        });

        if (! $user->is_active) {
            return response()->json(['message' => 'هذا الحساب موقوف حالياً.'], 403);
        }

        $user->load(['captainProfile', 'addresses']);
        $token = $user->createToken('saree-mobile-token', [$user->role->value])->plainTextToken;

        return response()->json([
            'message' => 'أهلاً بك في سريع!',
            'token' => $token,
            'user' => $user,
        ]);
    }

    // --- مسارات التحقق عبر OTP (مؤجلة وجاهزة لإعادة التفعيل لاحقاً) ---

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $otp = app()->isLocal() ? '1234' : (string) random_int(1000, 9999);
        Cache::put('otp_' . $validated['phone'], $otp, now()->addMinutes(5));

        return response()->json([
            'message' => 'تم إرسال رمز التحقق بنجاح.',
            'dev_otp' => app()->isLocal() ? $otp : null,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'otp' => ['required', 'string', 'size:4'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);

        $cachedOtp = Cache::get('otp_' . $validated['phone']);
        if (! $cachedOtp || $cachedOtp !== $validated['otp']) {
            return response()->json(['message' => 'رمز التحقق غير صحيح أو منتهي الصلاحية.'], 422);
        }

        Cache::forget('otp_' . $validated['phone']);

        $user = User::firstOrCreate(
            ['phone' => $validated['phone']],
            [
                'name' => $validated['name'] ?? 'عميل سريع',
                'role' => UserRole::CUSTOMER,
                'is_active' => true,
            ]
        );

        if (! $user->is_active) {
            return response()->json(['message' => 'هذا الحساب موقوف حالياً.'], 403);
        }

        $user->load(['captainProfile', 'addresses']);
        $token = $user->createToken('saree-mobile-token', [$user->role->value])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $request->user()->load(['captainProfile', 'addresses']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
    }


// أضف هذه الدالة داخل كلاس AuthController:
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
        ]);

        $user->update([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
        ]);

        return response()->json([
            'message' => 'تم تحديث بيانات حسابك بنجاح.',
            'user' => $user->fresh(['captainProfile', 'addresses']),
        ]);
    }
}