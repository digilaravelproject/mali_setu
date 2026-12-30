<?php

namespace App\Http\Controllers;

use App\Mail\SendOtpMail;
use App\Mail\WelcomeMail;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Services\ReferralService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class WebAuthController extends Controller
{
    /**
     * Show Web Login Form
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Handle Web Login Request
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $credentials = $request->only('email', 'password');
        $remember = $request->has('remember');

        if (Auth::attempt($credentials, $remember)) {
            $user = Auth::user();

            if ($user->status !== 'active') {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Your account is inactive. Please wait for administrator activation.',
                ])->withInput($request->only('email'));
            }

            // Mirror API check: block pending/rejected cast certs
            if ($user->caste_verification_status === 'pending' || $user->caste_verification_status === 'rejected') {
                Auth::logout();

                return back()->withErrors([
                    'email' => 'Your caste verification status is not approved yet.',
                ])->withInput($request->only('email'));
            }

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'))->with('success', 'Welcome back, '.$user->name.'!');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ])->withInput($request->only('email'));
    }

    /**
     * Show Web Registration Form
     */
    public function showRegister(Request $request)
    {
        $referralCode = trim((string) $request->query('referral_code', $request->query('ref')));
        if ($referralCode !== '' && ! User::whereRaw('LOWER(reffral_code) = ?', [Str::lower($referralCode)])->exists()) {
            $referralCode = '';
        }

        return view('auth.register', [
            'referralCode' => $referralCode,
            'referralCodeLocked' => $referralCode !== '',
        ]);
    }

    /**
     * Handle Web Registration Request
     */
    public function register(Request $request, ReferralService $referrals)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|in:Mr.,Mrs.,Ms.,Dr.',
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|string|email|max:255|unique:users,email',
            'phone' => 'required|string|max:15|unique:users,phone',
            'dob' => 'required|date',
            'respected_person_name' => 'nullable|string|max:255',
            'respected_person_mobile_number' => 'nullable|digits:10',
            'address' => 'required|string|max:500',
            'pincode' => 'required|digits:6',
            'state' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'country' => 'required|string|max:100',
            'taluka' => 'nullable|string|max:100',
            'village' => 'required|string|max:100',
            'user_type' => 'required|in:general,business,matrimony,volunteer',
            'occupation' => 'nullable|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'dept_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'referral_code' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $code = trim((string) $value);
                    if ($code !== '' && ! User::whereRaw('LOWER(reffral_code) = ?', [Str::lower($code)])->exists()) {
                        $fail('The referral code is invalid.');
                    }
                },
            ],
            'password' => 'required|string|min:8|confirmed',
            'term_condition' => 'accepted',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        try {
            // Concatenate title, first, middle, last name into name
            $name = trim($request->title.' '.$request->first_name.' '.($request->middle_name ? $request->middle_name.' ' : '').$request->last_name);

            $user = User::create([
                'name' => $name,
                'first_name' => $request->first_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'dob' => $request->dob,
                'respected_person_name' => $request->respected_person_name,
                'respected_person_mobile_number' => $request->respected_person_mobile_number,
                'address' => $request->address,
                'pincode' => $request->pincode,
                'state' => $request->state,
                'city' => $request->city,
                'country' => $request->country,
                'taluka' => $request->taluka,
                'village' => $request->village,
                'occupation' => $request->occupation,
                'company_name' => $request->company_name,
                'dept_name' => $request->dept_name,
                'designation' => $request->designation,
                'password' => Hash::make($request->password),
                'user_type' => $request->user_type,
                'caste_verification_status' => 'approved',
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'status' => $request->user_type === 'volunteer' ? 'inactive' : 'active',
            ]);

            $referrals->record($request->referral_code, $user);

            if ($user->user_type === 'volunteer') {
                VolunteerProfile::firstOrCreate(['user_id' => $user->id], ['status' => 'inactive']);
                $referrals->activateVolunteer($user)->update(['is_active' => false]);
            }

            // Fire the Welcome Email (do not crash registration on fail)
            try {
                Mail::to($user->email)->send(new WelcomeMail($user));
            } catch (\Throwable $mailEx) {
                \Log::warning('Web welcome email failed to send', [
                    'user_id' => $user->id,
                    'error' => $mailEx->getMessage(),
                ]);
            }

            if ($user->status !== 'active') {
                return redirect()->route('login')->with('success', 'Volunteer registration submitted. An administrator must activate your account before you can log in.');
            }

            // Log active users in directly after registering
            Auth::login($user);
            $request->session()->regenerate();

            return redirect()->route('dashboard')
                ->with('success', 'Registration successful! Welcome to Mali Setu.')
                ->with('show_mobile_app_prompt', filled($request->referral_code));

        } catch (\Exception $e) {
            \Log::error('Web registration failure: '.$e->getMessage()."\n".$e->getTraceAsString());

            return back()->withErrors(['error' => 'Failed to register. Please try again. '.$e->getMessage()])->withInput();
        }
    }

    /**
     * Show Forgot Password Form (Unified Step-by-Step wizard)
     */
    public function showForgotPassword()
    {
        return view('auth.forgot_password');
    }

    /**
     * Step 1: Send OTP to User's Email (AJAX supported)
     */
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();

        if ($user) {
            $otp = random_int(100000, 999999);
            $user->otp = (string) $otp;
            $user->otp_expires_at = Carbon::now()->addMinutes(10);
            $user->save();

            try {
                Mail::to($user->email)->send(new SendOtpMail($otp));
            } catch (\Throwable $e) {
                $user->otp = null;
                $user->otp_expires_at = null;
                $user->save();

                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send OTP email: '.$e->getMessage(),
                ], 500);
            }
        } else {
            // Keep user experience safe but check existence internally
            return response()->json([
                'success' => false,
                'message' => 'No user account found with that email address.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'A 6-digit verification OTP has been sent to your email.',
        ]);
    }

    /**
     * Step 2: Verify OTP (AJAX supported)
     */
    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->otp || $user->otp !== $request->otp) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid OTP code.',
            ], 400);
        }

        if (! empty($user->otp_expires_at) && Carbon::parse($user->otp_expires_at)->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'This OTP has expired. Please request a new one.',
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully. You can now reset your password.',
        ]);
    }

    /**
     * Step 3: Reset Password (AJAX supported)
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->otp || $user->otp !== $request->otp) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired session. Please start over.',
            ], 400);
        }

        if (! empty($user->otp_expires_at) && Carbon::parse($user->otp_expires_at)->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'The OTP session has expired. Please start over.',
            ], 400);
        }

        $user->password = Hash::make($request->password);
        $user->otp = null;
        $user->otp_expires_at = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Password reset successful! You can now log in.',
        ]);
    }

    /**
     * Handle Web Logout
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Logged out successfully.');
    }

    /**
     * Redirect the user to the Google authentication page.
     */
    public function redirectToGoogle()
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            // Mock sandbox logic to allow local testing seamlessly
            return redirect()->route('auth.google.callback', ['sandbox' => 'true']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            if ($request->has('sandbox') || ! config('services.google.client_id')) {
                $email = 'sandbox.google@malisetu.com';
                $user = User::where('email', $email)->first();
                if (! $user) {
                    // Auto-register sandbox user with user type general
                    $user = User::create([
                        'name' => 'Sandbox Google User',
                        'email' => $email,
                        'google_id' => 'sandbox_google_id_12345',
                        'user_type' => 'general',
                        'password' => Hash::make('sandbox123'),
                        'caste_verification_status' => 'pending',
                    ]);
                    $this->sendWelcomeEmail($user);

                    return redirect()->route('register')->withErrors([
                        'email' => 'Account does not exist. Please complete your registration.',
                    ]);
                }
                Auth::login($user);

                return redirect()->intended(route('dashboard'))->with('success', 'Logged in via Google Sandbox!');
            }

            $googleUser = Socialite::driver('google')->user();
            $email = $googleUser->getEmail();
            $user = User::where('email', $email)->first();

            if (! $user) {
                // Auto-register user with user type general
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $email,
                    'google_id' => $googleUser->getId(),
                    'user_type' => 'general',
                    'password' => Hash::make(Str::random(16)),
                    'caste_verification_status' => 'pending',
                ]);
                $this->sendWelcomeEmail($user);

                return redirect()->route('register')->withErrors([
                    'email' => 'Account does not exist. Please complete your registration.',
                ]);
            }

            if (! $user->google_id) {
                $user->update(['google_id' => $googleUser->getId()]);
            }

            if ($user->caste_verification_status === 'pending' || $user->caste_verification_status === 'rejected') {
                return redirect()->route('login')->withErrors([
                    'email' => 'Your caste verification status is not approved yet.',
                ]);
            }

            Auth::login($user);

            return redirect()->intended(route('dashboard'))->with('success', 'Successfully logged in with Google!');
        } catch (\Exception $e) {
            return redirect()->route('login')->withErrors(['error' => 'Google Authentication failed: '.$e->getMessage()]);
        }
    }

    private function sendWelcomeEmail(User $user): void
    {
        try {
            Mail::to($user->email)->send(new WelcomeMail($user));
        } catch (\Throwable $exception) {
            \Log::warning('Social registration welcome email failed', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
