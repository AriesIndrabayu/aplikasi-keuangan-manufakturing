<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\Api\BusinessException;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Auth\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\ResetPasswordRequest;
use App\Http\Requests\Api\V1\Auth\VerifyResetPasswordRequest;
use App\Http\Resources\Api\V1\User\UserResource;
use App\Services\Authentication\Contracts\AuthenticationServiceInterface;
use App\Services\Authentication\Contracts\PasswordResetServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class AuthController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected AuthenticationServiceInterface $service,
        protected PasswordResetServiceInterface $passwordResetService,
    ) {
        parent::__construct($apiResponse);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->service->login(
            identifier: $request->validated('identifier'),
            password: $request->validated('password'),
        );

        return $this->success([
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
            'expires_in' => $result['expires_in'],
            'user' => [
                'id' => $result['user']->id,
                'name' => $result['user']->name,
                'email' => $result['user']->email,
                'nip' => $result['user']->nip,
            ],
        ]);
    }

    public function refresh(): JsonResponse
    {
        $result = $this->service->refresh();

        return $this->success([
            'access_token' => $result['token'],
            'token_type' => 'Bearer',
            'expires_in' => $result['expires_in'],
        ]);
    }

    public function logout(): JsonResponse
    {
        $this->service->logout();

        return $this->success(null);
    }

    public function me(): JsonResponse
    {
        $user = auth('api')->user();

        return $this->success(
            new UserResource($user)
        );
    }

    public function changePassword(
        ChangePasswordRequest $request
    ): JsonResponse {
        $this->service->changePassword(
            currentPassword: $request->validated('current_password'),
            newPassword: $request->validated('new_password'),
        );

        return $this->success([
            'message' => 'Password berhasil diubah.',
        ]);
    }

    public function forgotPassword(
        ForgotPasswordRequest $request
    ): JsonResponse {
        $origin = $request->header('Origin');

        if (
            $origin === null
            || ! in_array($origin, config('frontend.urls', []), true)
        ) {
            throw new BusinessException(
                'INVALID_FRONTEND_ORIGIN',
                403
            );
        }

        $this->passwordResetService->requestReset(
            identifier: $request->validated('identifier'),
            frontendOrigin: $origin,
        );

        return $this->success([
            'message' => 'Jika akun ditemukan, instruksi reset password telah dikirim ke email terdaftar.',
        ]);
    }

    public function verifyResetPassword(
        VerifyResetPasswordRequest $request
    ): JsonResponse {
        $result = $this->passwordResetService->verifyOtp(
            resetToken: $request->validated('reset_token'),
            otp: $request->validated('otp'),
        );

        return $this->success([
            'message' => 'OTP berhasil diverifikasi.',
            'reset_token' => $result['reset_token'],
        ]);
    }

    public function resetPassword(
        ResetPasswordRequest $request
    ): JsonResponse {
        $this->passwordResetService->resetPassword(
            resetToken: $request->validated('reset_token'),
            otp: $request->validated('otp'),
            newPassword: $request->validated('new_password'),
        );

        return $this->success([
            'message' => 'Password berhasil direset. Silakan login menggunakan password baru.',
        ]);
    }
}
