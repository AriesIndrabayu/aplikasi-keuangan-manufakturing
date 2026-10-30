<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Menu;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Api\V1\Menu\StoreMenuRequest;
use App\Http\Requests\Api\V1\Menu\UpdateMenuRequest;
use App\Http\Resources\Api\V1\Menu\MenuResource;
use App\Services\Menu\Contracts\MenuServiceInterface;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MenuController extends ApiController
{
    public function __construct(
        ApiResponse $apiResponse,
        protected MenuServiceInterface $service
    ) {
        parent::__construct($apiResponse);
    }

    public function index(Request $request): JsonResponse
    {
        $menus = $this->service->paginate(
            (int) $request->integer('per_page', 15),
            $request->string('search')->trim()->value()
        );

        return $this->collection(
            MenuResource::collection($menus)
        );
    }

    public function store(StoreMenuRequest $request): JsonResponse
    {
        $menu = $this->service->create(
            $request->validated()
        );

        return $this->created(
            new MenuResource($menu)
        );
    }

    public function show(int $menu): JsonResponse
    {
        $menuModel = $this->service->findById($menu);

        if ($menuModel === null) {
            abort(404);
        }

        return $this->success(
            new MenuResource($menuModel)
        );
    }

    public function update(
        UpdateMenuRequest $request,
        int $menu
    ): JsonResponse {
        $menuModel = $this->service->findById($menu);

        if ($menuModel === null) {
            abort(404);
        }

        $menuModel = $this->service->update(
            $menuModel,
            $request->validated()
        );

        return $this->success(
            new MenuResource($menuModel)
        );
    }

    public function destroy(int $menu): Response
    {
        $menuModel = $this->service->findById($menu);

        if ($menuModel === null) {
            abort(404);
        }

        $this->service->delete($menuModel);

        return $this->noContent();
    }
}
