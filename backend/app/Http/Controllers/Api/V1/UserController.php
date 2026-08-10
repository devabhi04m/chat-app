<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Look up other users by exact email match (used to start a new
     * conversation). Only returns users other than the requester.
     */
    public function index(Request $request)
    {
        $emails = collect(explode(',', (string) $request->query('emails', '')))
            ->map(fn ($email) => trim($email))
            ->filter();

        if ($emails->isEmpty()) {
            return UserResource::collection(collect());
        }

        $users = User::whereIn('email', $emails)
            ->where('id', '!=', $request->user()->id)
            ->get();

        return UserResource::collection($users);
    }
}
