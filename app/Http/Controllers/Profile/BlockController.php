<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\BlockService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlockController extends Controller
{
    public function __construct(
        protected BlockService $blockService,
    ) {}

    public function store(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $currentUser = $request->user();

        if ($currentUser->id === $user->id) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No puedes bloquearte a ti mismo.'], 422);
            }

            return back()->with('error', 'No puedes bloquearte a ti mismo.');
        }

        $this->blockService->block($currentUser, $user);

        if ($request->expectsJson()) {
            return response()->json([
                'blocked' => true,
                'message' => 'Usuario bloqueado.',
            ]);
        }

        return back()->with('success', 'Usuario bloqueado.');
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $this->blockService->unblock($request->user(), $user);

        if ($request->expectsJson()) {
            return response()->json([
                'blocked' => false,
                'message' => 'Usuario desbloqueado.',
            ]);
        }

        return back()->with('success', 'Usuario desbloqueado.');
    }

    public function index(): View
    {
        $user = request()->user()->load('profile');

        return view('settings.blocked', [
            'profile' => $user->profile,
            'blockedUsers' => $this->blockService->blockedUsers($user),
        ]);
    }
}
