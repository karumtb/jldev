<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Otp;
use App\Models\Cart;
use App\Models\Order;
use App\Mail\OtpVerificationMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\QueryException;

class AuthController extends Controller
{
    /**
     * SIGNUP
     */
    public function signup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone_number' => [
                'required',
                'string',
                'max:20',
                'unique:users,phone_number',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'confirmed', // Automatically looks for a 'password_confirmation' field
                'string',
                'min:8',
                'regex:/[A-Z]/',
                'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[^A-Za-z0-9]/',
            ],
            'password_confirmation' => [
                'required',
            ]
        ], [
            // Custom friendly validation messages (optional)
            'phone_number.unique' => 'This phone number is already registered.',
            'email.unique' => 'This email address is already registered.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(), // Returns the first specific error directly
                'errors' => $validator->errors(),
            ], 200);
        }


        try {
            $user = User::create([
                'name' => $request->name,
                'company_name' => $request->company_name,
                'phone_number' => $request->phone_number,
                'email' => $request->email,
                'password' => $request->password, // Ensure 'password' => 'hashed' is in User model $casts
            ]);

            $otp = (string) random_int(100000, 999999);

            $this->generateOtp($user, $otp, 'email_verification');
            $this->sendOtpEmail($user, $otp);


            return response()->json([
                'status' => true,
                'message' => 'Registration successful. OTP sent to your email.',
                'data' => [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'otp_type' => 'email_verification',
                    'otp_required' => true,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Signup Database Error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'A database error occurred while creating your account. Please try again.',
                // Remove 'error' in production for security
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Signup Error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Unable to complete registration or send verification email. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 200);
        }
    }

    /**
     * GENERATE OTP
     */
    private function generateOtp(
        User $user,
        string $otp,
        string $otpType
    ): Otp {

        // Remove previous OTP of the same type
        Otp::where('user_id', $user->id)
            ->where('otp_type', $otpType)
            ->delete();

        return Otp::create([
            'user_id' => $user->id,
            'otp' => Hash::make($otp),
            'otp_type' => $otpType,
            'expires_at' => now()->addMinutes(5),
        ]);
    }


    /**
     * SEND OTP EMAIL
     */
    private function sendOtpEmail(User $user, string $otp): bool
    {
        try {

            Log::info('JLDEV OTP Email: Sending started', [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            Mail::to($user->email)->send(
                new OtpVerificationMail($user, $otp)
            );

            Log::info('JLDEV OTP Email: Sent successfully to mail transport', [
                'user_id' => $user->id,
                'email' => $user->email,
            ]);

            return true;
        } catch (\Throwable $e) {

            Log::error('JLDEV OTP Email: Sending failed', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return false;
        }
    }


    /**
     * VERIFY OTP
     */
    public function verifyOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'otp' => ['required', 'digits:6'],
            'otp_type' => [
                'required',
                'string',
                Rule::in(['email_verification']),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 200);
        }

        $user = User::find($request->user_id);

        if ($user->email_verified_at) {
            return response()->json([
                'status' => true,
                'message' => 'Email already verified.',
            ]);
        }

        $otpRecord = Otp::where('user_id', $user->id)
            ->where('otp_type', $request->otp_type)
            ->latest('id')
            ->first();

        if (!$otpRecord) {
            return response()->json([
                'status' => false,
                'message' => 'OTP not found. Please request a new OTP.',
            ], 400);
        }

        if (now()->greaterThan($otpRecord->expires_at)) {
            $otpRecord->delete();
            $data = [];

            return response()->json([
                'status' => false,
                'message' => 'OTP expired. Please request a new OTP.',
            ], 400);
        }

        if (!Hash::check($request->otp, $otpRecord->otp)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid OTP.',
            ], 400);
        }

        $user->update([
            'email_verified_at' => now(),
        ]);

        $otpRecord->delete();
        $data = [];
        if ($request->otp_type == 'email_verification') {
            $total_pending_order = Order::where('user_id', $user->id)->where('status', 'pending')->count();
            $user->total_pending_order = $total_pending_order;
            $token = $user->createToken('auth_token')->plainTextToken;
            $data = [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ];
            $this->mergeGuestCart($request, $user->id);
        }

        return response()->json([
            'status' => true,
            'message' => 'Email verified successfully. You can now login.',
            'data' => $data
        ]);
    }

    /**
     * RESEND OTP
     */
    public function resendOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'otp_type' => [
                'required',
                'string',
                Rule::in(['email_verification']),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 200);
        }

        $user = User::find($request->user_id);

        if (
            $request->otp_type === 'email_verification' &&
            $user->email_verified_at
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Email is already verified.',
            ], 400);
        }

        $otp = (string) random_int(100000, 999999);

        try {
            $this->generateOtp(
                $user,
                $otp,
                $request->otp_type
            );

            if (!$this->sendOtpEmail($user, $otp)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Unable to send OTP. Please try again.',
                ], 200);
            }
        } catch (\Throwable $e) {

            Log::error('JLDEV Resend OTP Error', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Unable to send OTP. Please try again.',
            ], 200);
        }

        return response()->json([
            'status' => true,
            'message' => 'New OTP sent successfully.',
            'data' => [
                'user_id' => $user->id,
                'otp_type' => $request->otp_type,
            ],
        ]);
    }



    /**
     * LOGIN
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 200);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'Invalid email or password.',
            ], 200);
        }

        if (!$user->email_verified_at) {
            return response()->json([
                'status' => false,
                'message' => 'Please verify your email before login.',
                'otp_required' => true,
                'email' => $user->email,
                'otp_type' => 'email_verification',
            ], 200);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        $total_pending_order = Order::where('user_id', $user->id)->where('status', 'pending')->count();
        $user->total_pending_order = $total_pending_order;
        $this->mergeGuestCart($request, $user->id);
        return response()->json([
            'status' => true,
            'message' => 'Login successful.',
            'data' => [
                'user' => $user,
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }


    /**
     * LOGOUT
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'Logout successful.',
        ]);
    }


    /**
     * LOGGED IN USER
     */
    public function profile(Request $request)
    {
        return response()->json([
            'status' => true,
            'data' => $request->user(),
        ]);
    }
    private function mergeGuestCart(Request $request, $userId)
    {
        try {

            $sessionId = $request->session()->getId();

            Cart::where('session_id', $sessionId)
                ->whereNull('user_id')
                ->update([
                    'user_id' => $userId,
                    'session_id' => null
                ]);
        } catch (\Throwable $e) {

            Log::error('Guest cart merge failed', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
        }
    }
    public function updateProfile(Request $request)
    {
        // Get authenticated user
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Validation
        $validator = Validator::make($request->all(), [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'company_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],

            'phone_number' => [
                'required',
                'string',
                'digits:10',
                Rule::unique('users', 'phone_number')->ignore($user->id),
            ],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 200);
        }

        try {

            // Update user details
            $user->name = $request->name;
            $user->company_name = $request->company_name;
            $user->email = $request->email;
            $user->phone_number = $request->phone_number;

            $user->save();

            // Generate new authentication token
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully.',
                'data' => [
                    'user' => $user->fresh(),
                    'token' => $token,
                    'token_type' => 'Bearer',
                ],
            ]);
        } catch (\Exception $e) {

            Log::error('Profile Update Error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Unable to update profile. Please try again.',
            ], 500);
        }
    }
    public function updatePassword(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        // Password validation
        $validator = Validator::make($request->all(), [

            'current_password' => [
                'required',
                'string',
            ],

            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,}$/',
                'confirmed',
                'different:current_password',
            ],

        ], [
            'current_password.required' => 'Current password is required.',

            'password.required' => 'New password is required.',
            'password.min' => 'Password must contain at least 8 characters.',
            'password.regex' => 'Password must include uppercase, lowercase, number and special character.',
            'password.confirmed' => 'New password and confirm password do not match.',
            'password.different' => 'New password must be different from current password.',
        ]);

        // Check current password
        $validator->after(function ($validator) use ($request, $user) {

            if (
                $request->filled('current_password') &&
                !Hash::check($request->current_password, $user->password)
            ) {
                $validator->errors()->add(
                    'current_password',
                    'Current password is incorrect.'
                );
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {

            // Update password
            $user->password = Hash::make($request->password);
            $user->save();

            return response()->json([
                'status' => true,
                'message' => 'Password updated successfully.',
            ]);
        } catch (\Exception $e) {

            Log::error('Password Update Error: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Unable to update password. Please try again.',
            ], 500);
        }
    }
}
