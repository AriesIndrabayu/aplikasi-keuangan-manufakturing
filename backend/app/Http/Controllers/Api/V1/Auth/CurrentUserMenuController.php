<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Resources\Api\V1\Menu\CurrentUserMenuResource;
use App\Services\Menu\Contracts\CurrentUserMenuServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class CurrentUserMenuController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        private readonly CurrentUserMenuServiceInterface $currentUserMenuService
    ) {
        parent::__construct($apiResponse);
    }

    /**
     * Get menus accessible by the authenticated user.
     */
    public function index(): JsonResponse
    {
        $user = auth('api')->user();

        $menus = $this->currentUserMenuService->getMenus($user);

        return $this->success(
            CurrentUserMenuResource::collection($menus)
        );
    }
}
