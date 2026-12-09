<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class UserController extends Controller
{
    use ApiResponse;

    public function index(): JsonResponse
    {
        $users = User::query()
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return $this->successResponse(
            UserResource::collection($users),
            'Users retrieved successfully.'
        );
    }
}
