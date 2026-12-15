<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GiphySearchRequest;
use App\Http\Requests\Api\GiphyTrendingRequest;
use App\Services\GiphyService;
use Illuminate\Http\JsonResponse;

class GiphyController extends Controller
{
    public function __construct(
        protected GiphyService $giphy,
    ) {}

    public function search(GiphySearchRequest $request): JsonResponse
    {
        $result = $this->giphy->search(
            $request->string('q')->toString(),
            $request->integer('offset', 0),
        );

        return response()->json($result);
    }

    public function trending(GiphyTrendingRequest $request): JsonResponse
    {
        $result = $this->giphy->trending($request->integer('offset', 0));

        return response()->json($result);
    }
}
