<?php

namespace App\Http\Controllers\Api\V1\Master;

use App\Http\Controllers\Api\V1\Controller;
use App\Http\Requests\Api\V1\Master\StoreProductRequest;

class ProductController extends Controller
{
    public function store(StoreProductRequest $request)
    {
        $rules = [];
        $params = [];
        $data = $request->validate($rules, $params);
        // Service akan digunakan pada implementasi Product API
    }
}
