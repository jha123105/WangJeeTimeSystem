<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\User;
use App\Services\SmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectByRole(Auth::user());
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Check if the account is archived (soft-deleted)
        if (Schema::hasColumn('users', 'deleted_at')) {
            $archivedUser = User::onlyTrashed()->where('email', $credentials['email'])->first();
            if ($archivedUser) {
                return back()->withErrors([
                    'email' => 'This account has been archived. Please contact the administrator.',
                ])->onlyInput('email');
            }
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();
            return $this->redirectByRole(Auth::user());
        }

        return back()->withErrors([
            'email' => 'Invalid credentials. Please check your email and password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * Step 1: Lookup Employee or Admin by registered phone number and send 6-digit SMS OTP.
     */
    public function sendSmsOtp(Request $request, SmsService $smsService)
    {
        $request->validate([
            'phone_number' => ['required', 'string', 'min:10', 'max:20'],
        ]);

        $normalizedInput = SmsService::normalizePhNumber($request->phone_number);

        if (strlen($normalizedInput) < 10) {
            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'Please enter a valid Philippine mobile number (e.g., 0917-123-4567).')
                ->withInput();
        }

        [$user, $isArchived] = $this->findAccountByPhone($normalizedInput);

        if ($isArchived) {
            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'This account has been archived. Please contact the administrator.')
                ->withInput();
        }

        if (!$user) {
            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'No active Employee or Admin account is registered with that mobile number.')
                ->withInput();
        }

        $otp     = (string) random_int(100000, 999999);
        $message = "WangjeeTime Password Reset Code: {$otp}. Valid for 5 minutes. Do not share this code.";
        $result  = $smsService->send($normalizedInput, $message);

        if (!$result['sent']) {
            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', $result['message'])
                ->withInput();
        }

        $request->session()->put('sms_password_reset', [
            'user_id'      => $user->id,
            'phone_masked' => SmsService::maskNumber($normalizedInput),
            'phone_raw'    => $normalizedInput,
            'otp_hash'     => Hash::make($otp),
            'expires_at'   => now()->addMinutes(5)->timestamp,
            'attempts'     => 0,
            'demo_otp'     => $result['simulated'] ? $otp : null,
        ]);

        return back()
            ->with('sms_modal_open', true)
            ->with('sms_step', 2)
            ->with('sms_info', 'A 6-digit verification code was sent via SMS to ' . SmsService::maskNumber($normalizedInput) . '.');
    }

    /**
     * Step 2: Verify 6-digit SMS OTP and update password for Employee or Admin.
     */
    public function resetPasswordWithSms(Request $request)
    {
        $request->validate([
            'otp'      => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $resetData = $request->session()->get('sms_password_reset');

        if (!$resetData || empty($resetData['user_id'])) {
            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'Your verification session expired. Please request a new SMS code.');
        }

        if (now()->timestamp > ($resetData['expires_at'] ?? 0)) {
            $request->session()->forget('sms_password_reset');

            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'The 6-digit SMS code has expired. Please request a new one.');
        }

        if (($resetData['attempts'] ?? 0) >= 5) {
            $request->session()->forget('sms_password_reset');

            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'Too many incorrect attempts. Please request a new SMS code.');
        }

        if (!Hash::check($request->otp, $resetData['otp_hash'])) {
            $resetData['attempts'] = ($resetData['attempts'] ?? 0) + 1;
            $request->session()->put('sms_password_reset', $resetData);

            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 2)
                ->with('sms_error', 'Invalid 6-digit verification code. Please check your SMS and try again.');
        }

        $user = User::find($resetData['user_id']);

        if (!$user) {
            $request->session()->forget('sms_password_reset');

            return back()
                ->with('sms_modal_open', true)
                ->with('sms_step', 1)
                ->with('sms_error', 'Account not found. Please contact the administrator.');
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $request->session()->forget('sms_password_reset');

        return redirect()
            ->route('login')
            ->with('status', 'Password updated successfully via SMS verification! You can now sign in.');
    }

    /**
     * Find an active User (Employee or Admin) matching the normalized Philippine mobile number.
     *
     * @return array{0: ?User, 1: bool} [User|null, isArchived]
     */
    private function findAccountByPhone(string $normalizedPhone): array
    {
        // 1. Check active Employees first (employees.contact_number -> user)
        $activeEmployee = Employee::whereNotNull('contact_number')
            ->get()
            ->first(fn ($emp) => SmsService::normalizePhNumber($emp->contact_number) === $normalizedPhone);

        if ($activeEmployee && $activeEmployee->user_id) {
            $user = User::find($activeEmployee->user_id);
            if ($user) {
                return [$user, false];
            }
        }

        // 2. Check Users directly (covers Admin contact_number / phone)
        $phoneCols = array_filter(['contact_number', 'phone'], fn ($col) => Schema::hasColumn('users', $col));

        if (!empty($phoneCols)) {
            $activeUser = User::all()->first(function ($u) use ($phoneCols, $normalizedPhone) {
                foreach ($phoneCols as $col) {
                    if (!empty($u->{$col}) && SmsService::normalizePhNumber($u->{$col}) === $normalizedPhone) {
                        return true;
                    }
                }
                return false;
            });

            if ($activeUser) {
                return [$activeUser, false];
            }
        }

        // 3. Check if the number belongs to an archived Employee
        if (Schema::hasColumn('employees', 'deleted_at')) {
            $archivedEmployee = Employee::onlyTrashed()
                ->whereNotNull('contact_number')
                ->get()
                ->first(fn ($emp) => SmsService::normalizePhNumber($emp->contact_number) === $normalizedPhone);

            if ($archivedEmployee) {
                return [null, true];
            }
        }

        return [null, false];
    }

    private function redirectByRole(User $user)
    {
        return $user->isAdmin()
            ? redirect()->route('admin.dashboard')
            : redirect()->route('employee.dashboard');
    }
}