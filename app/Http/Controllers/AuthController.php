<?php
namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\PasswordResetRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\VerifyOTPRequest;
use App\Http\Resources\UserResource;
use App\Notifications\ResetPasswordNotification;
use App\Repositories\AuthRepository;
use App\Repositories\UserRepository;
use App\Services\OTPService;
use Auth;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    public function __construct(
        protected UserRepository $userRepository,
        protected AuthRepository $authRepository,
        protected OTPService $otpService,
    ) {}

    public function redirectToProvider($provider): JsonResponse
    {
        return $this->successResponse([
            'url' => Socialite::driver($provider)->stateless()->redirect()->getTargetUrl(),
        ], 'Redirecting to ' . $provider);
    }

    public function handleProviderCallback($provider): JsonResponse
    {
        try {
            $providerUser = Socialite::driver($provider)->stateless()->user();

            [$user, $wasRecentlyCreated] = $this->userRepository->findOrCreateUser($providerUser, $provider);

            if ($user && $wasRecentlyCreated) {
                $user = $this->authRepository->create($user);
            }

            $token = $this->authRepository->generateTokenForUser($user);

            return $this->successResponse([
                'user'  => new UserResource($user),
                'token' => [
                    'accessToken' => $token,
                    'tokenType'   => 'bearer',
                    'expiresIn'   => auth()->factory()->getTTL() * 60,
                ],
            ], 'Login successful');
        } catch (\Exception $exception) {
            return $this->errorResponse('Authentication Failed', $exception->getMessage(), 500);
        }
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $this->userRepository->create($request->validated());

            return $this->successResponse([], 'Registration successful', 201);
        } catch (\Exception $exception) {
            return $this->errorResponse('Failed to register', $exception->getMessage(), 500);
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            if (! $this->authRepository->validateCredentials($request->validated())) {
                return $this->errorResponse('The provided credentials are incorrect.', [], 422);
            }
            $user = $this->userRepository->findByEmail($request->validated()['email']);

            if ($user->status === "In_Active") {
                return $this->errorResponse("Your account is inactive. Please contact admin.", [], 403);
            }

            if ($user->is_verified) {
                $token = $this->authRepository->generateTokenForUser($user);

                return $this->successResponse([
                    'user'  => new UserResource($user),
                    'token' => [
                        'accessToken' => $token,
                        'tokenType'   => 'bearer',
                        'expiresIn'   => auth()->factory()->getTTL() * 60,
                    ],
                ], 'Login successful');
            }

            $otp = $this->otpService->sendOTP($user);

            return $this->successResponse([
                'otp'             => $otp,
                'otp_expiry_time' => $this->otpService->getExpiry(),
            ], 'Verification code sent successfully');
        } catch (\Exception $exception) {
            return $this->errorResponse('Failed to login', $exception->getMessage(), 500);
        }
    }

    public function verifyOTP(VerifyOTPRequest $request): JsonResponse
    {
        try {
            if (! $this->otpService->verify($request->input('email'), $request->input('otp'))) {
                return $this->errorResponse('The provided verification code is invalid or expired', [], 422);
            }
            if (! $user = $this->userRepository->findByEmail($request->input('email'))) {
                return $this->errorResponse('The provided verification code is invalid or expired.', [], 422);
            }

            if ($user->is_verified) {
                return $this->errorResponse('Email already verified.', [], 422);
            }

            $user->is_verified = true;
            $user->save();

            $token = $this->authRepository->generateTokenForUser($user);

            return $this->successResponse([
                'user'  => new UserResource($user),
                'token' => [
                    'accessToken' => $token,
                    'tokenType'   => 'bearer',
                    'expiresIn'   => auth()->factory()->getTTL() * 60,
                ],
            ], 'Login successful');
        } catch (\Exception $exception) {
            return $this->errorResponse('Failed to verify OTP', $exception->getMessage(), 500);
        }
    }

    public function logout(): JsonResponse
    {
        try {
            auth()->logout();

            return $this->successResponse(null, 'Logged out successfully');
        } catch (\Exception $exception) {
            return $this->errorResponse('Logout failed! ', $exception->getMessage(), 500);
        }
    }

    public function refresh(): JsonResponse
    {
        try {
            $token = JWTAuth::parseToken()->refresh();

            return $this->successResponse([
                'token' => $token,
            ], 'Token refreshed successfully');
        } catch (TokenInvalidException $e) {
            return $this->errorResponse('Invalid token', null, 401);
        } catch (TokenExpiredException $e) {
            return $this->errorResponse('Token expired', null, 401);
        } catch (JWTException $e) {
            return $this->errorResponse('Token absent', null, 401);
        }
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            $email = $request->validated()['email'];
            $user  = $this->userRepository->findByEmail($email);
            if (! $user) {
                return $this->errorResponse('User not found', [], 404);
            }
            $token = Password::createToken($user);
            $url   = config('app.frontend_url') . '/reset-password?token=' . $token . '&email=' . $email;
            $user->notify(new ResetPasswordNotification($url));
            return $this->successResponse([$user], 'Password reset link sent successfully');
        } catch (\Throwable $e) {
            \Log::error($e->getMessage());
            return $this->errorResponse('Failed to send reset link', [$token, $user], 500);
        }
    }

    public function resetPassword(PasswordResetRequest $request): JsonResponse
    {
        if ($request->has('email')) {
            $status = Password::reset(
                $request->only('email', 'password', 'password_confirmation', 'token'),
                function ($user) use ($request) {
                    if (Hash::check($request->input('password'), $user->password)) {
                        throw ValidationException::withMessages([
                            'password' => ['New password cannot be the same as the old password.'],
                        ]);
                    }
                    $user->password = Hash::make($request->input('password'));
                    $user->save();
                }
            );

            if ($status === Password::PASSWORD_RESET) {
                return $this->successResponse([], 'Password has been reset successfully');
            }

            return $this->errorResponse("Your password reset link has expired. Please request a new one by clicking 'Forgot Password' again.", [], 400);
        }

        $user = auth()->user();

        if (! $user) {
            return $this->errorResponse('Unauthorized', [], 401);
        }

        $request->validate([
            'current_password' => 'required',
            'password'         => 'required|min:8|confirmed',
        ]);

        if (! Hash::check($request->input('current_password'), $user->password)) {
            return $this->errorResponse('Current password is incorrect', [], 400);
        }

        if (Hash::check($request->input('password'), $user->password)) {
            return $this->errorResponse('New password cannot be the same as the old password.', [], 400);
        }

        $user->password = Hash::make($request->input('password'));
        $user->save();

        return $this->successResponse([], 'Password has been updated successfully');
    }

}
