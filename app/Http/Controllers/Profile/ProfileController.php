<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Exceptions\ContentModerationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Http\Requests\Profile\UpdateTechnologiesRequest;
use App\Models\Conversation;
use App\Models\Profile;
use App\Models\Technology;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\BadgeService;
use App\Services\CVService;
use App\Services\InferredStackService;
use App\Services\ProfileService;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(
        protected ProfileService $profileService,
        protected CVService $cvService,
        protected BadgeService $badgeService,
        protected InferredStackService $inferredStackService,
    ) {}

    public function index(): View
    {
        $user = Auth::user();
        $user->loadCount(['followers', 'follows'])->load('profile');
        $profile = $user->profile;

        $data = $this->profileService->loadProfileData($user, $user, true);

        return view('profile.index', [
            'user' => $user,
            'profile' => $profile,
            'isOwner' => true,
            'isBlocked' => false,
            'suggestedTechnologies' => $this->inferredStackService->suggestFor($user),
            ...$data,
        ]);
    }

    public function show(string $username)
    {
        $user = User::where('username', $username)
            ->select('id', 'username', 'email', 'name', 'role')
            ->with('profile')
            ->firstOrFail();
        $profile = $user->profile;

        if (Gate::denies('view', $profile)) {
            abort(Auth::guest() ? 404 : 403);
        }

        if (Auth::guest()) {
            AnalyticsService::track('page_viewed', properties: ['page' => 'profile']);
        }

        $user->loadCount(['followers', 'follows']);
        $isOwner = Auth::id() === $user->id;
        $isFollowing = Auth::check() && Auth::user()->follows()->where('followed_id', $user->id)->exists();
        $isFollowedBy = Auth::check() && $user->follows()->where('followed_id', Auth::id())->exists();
        $isBlocked = Auth::check() && ! $isOwner && Auth::user()->isBlockedWithId($user->id);

        $showFavorites = $isOwner || $profile->show_favorites;
        $data = $this->profileService->loadProfileData($user, Auth::user(), $showFavorites);

        $conversation = null;
        if (Auth::check() && ! $isOwner) {
            $conversation = Conversation::where(function ($q) use ($user) {
                $q->where('user_a_id', auth()->id())->where('user_b_id', $user->id);
            })->orWhere(function ($q) use ($user) {
                $q->where('user_a_id', $user->id)->where('user_b_id', auth()->id());
            })->first();
        }

        return view('profile.index', [
            'user' => $user,
            'profile' => $profile,
            'isOwner' => $isOwner,
            'isFollowing' => $isFollowing,
            'isFollowedBy' => $isFollowedBy,
            'isBlocked' => $isBlocked,
            'conversation' => $conversation,
            ...$data,
        ]);
    }

    public function projects(User $user): JsonResponse
    {
        $this->authorize('view', $user->profile);

        $isOwner = Auth::id() === $user->id;

        $query = $user->projects()
            ->select('id', 'user_id', 'title', 'slug', 'content', 'privacy', 'created_at', 'updated_at')
            ->withCount(['media', 'likes', 'comments']);

        if (! $isOwner) {
            $query->where('privacy', 'public');
        }

        $projects = $query->latest()->get()->map(fn ($p) => [
            'id' => $p->id,
            'slug' => $p->slug,
            'title' => $p->title,
            'content' => Str::limit($p->content, 120),
            'media_count' => $p->media_count,
            'likes_count' => $p->likes_count,
            'comments_count' => $p->comments_count,
            'created_at' => $p->created_at->diffForHumans(),
        ]);

        return response()->json(['projects' => $projects]);
    }

    public function previewInterno()
    {
        $usuario = Auth::user();
        $datos = $this->cvService->prepareCvData($usuario);

        return view('components.cv-template', $datos);
    }

    public function downloadCV(?string $username = null, ?string $format = null)
    {
        if ($username) {
            $usuario = User::where('username', $username)->firstOrFail();
            $profile = $usuario->profile;

            $isOwner = Auth::id() === $usuario->id;
            $this->authorize('view', $profile);
        } else {
            $usuario = Auth::user();
            $isOwner = true;
        }

        $settings = $this->cvService->settingsFor($usuario, $usuario->profile->cv_settings);

        if (! $isOwner && ! ($settings['allow_download'] ?? true)) {
            abort(403);
        }

        $format = $format ?? ($settings['format'] ?? 'pdf');

        if ($format === 'json' && ! $isOwner) {
            $format = 'pdf';
        }

        $viewer = Auth::user();

        try {
            return match ($format) {
                'ats' => $this->downloadAtsCv($usuario, $viewer),
                'json' => $this->downloadJsonCv($usuario, $viewer),
                default => $this->downloadPdfCv($usuario, $viewer),
            };
        } catch (Throwable $e) {
            Log::error('Error al descargar CV público', [
                'user_id' => $usuario->id,
                'username' => $username,
                'format' => $format,
                'error' => $e->getMessage(),
            ]);

            return redirect()
                ->back()
                ->with('error', 'Ocurrió un error al generar el CV. Intenta de nuevo.');
        }
    }

    protected function downloadPdfCv(User $usuario, ?User $viewer = null)
    {
        $datos = $this->cvService->prepareCvData($usuario, null, $viewer);
        $html = $this->cvService->wrapHtml(
            view('components.cv-template', $datos)->render()
        );

        $pdf = $this->cvService->generatePdf($html);

        $filename = 'cv-'.str($usuario->username)->slug().'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    protected function downloadAtsCv(User $usuario, ?User $viewer = null)
    {
        $pdf = $this->cvService->generateAtsPdf($usuario, null, $viewer);

        $filename = 'cv-ats-'.str($usuario->username)->slug().'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    protected function downloadJsonCv(User $usuario, ?User $viewer = null)
    {
        $json = $this->cvService->generateJson($usuario, null, $viewer);

        $filename = 'cv-'.str($usuario->username)->slug().'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function updateAvatar(UpdateAvatarRequest $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $avatarUrl = $this->profileService->updateAvatar($user->id, $request->file('avatar'));

            $this->badgeService->scanUser($user);
            Cache::forget('cv_avatar_'.$user->id);

            return response()->json(['success' => true, 'url' => $avatarUrl]);
        } catch (ContentModerationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (Exception $e) {
            Log::error('No se pudo actualizar la foto de perfil', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo actualizar la foto de perfil. Intenta de nuevo.',
            ], 500);
        }
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        try {
            $user = Auth::user();
            $profile = $user->profile;

            if (! $profile || ! $profile->avatar) {
                return response()->json(['success' => false, 'message' => 'No tienes foto de perfil'], 404);
            }

            $this->profileService->deleteAvatar($user->id);

            Profile::where('user_id', $user->id)->update([
                'avatar' => 'https://api.dicebear.com/7.x/initials/svg?seed='
                    .strtolower($user->username)
                    .'&backgroundColor=12b3b6',
            ]);

            Cache::forget('cv_avatar_'.$user->id);

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            Log::error('No se pudo eliminar la foto de perfil', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo eliminar la foto de perfil. Intenta de nuevo.',
            ], 500);
        }
    }

    public function updateTechnologies(UpdateTechnologiesRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->technologies()->sync($request->technologies ?? []);

        $this->badgeService->scanUser($user);

        return response()->json(['success' => true]);
    }

    public function addTechnologies(UpdateTechnologiesRequest $request): JsonResponse
    {
        $user = $request->user();
        $technologies = $request->validated('technologies', []);

        $user->technologies()->syncWithoutDetaching($technologies);
        $this->badgeService->scanUser($user);

        return response()->json(['success' => true]);
    }

    public function toggleFavoriteTechnology(Technology $technology): JsonResponse
    {
        $user = request()->user();

        $isCurrentlyFav = $user->technologies()
            ->wherePivot('is_favorite', true)
            ->where('technology_id', $technology->id)
            ->exists();

        $favoritesInCategory = $user->technologies()
            ->wherePivot('is_favorite', true)
            ->where('technologies.category', $technology->category)
            ->count();

        if (! $isCurrentlyFav && $favoritesInCategory >= 2 && $user->role != 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Solo puedes destacar hasta 2 tecnologías por categoría',
            ], 422);
        }

        $isFavorite = $user->toggleFavoriteTechnology((int) $technology->id);

        return response()->json([
            'success' => true,
            'is_favorite' => $isFavorite,
        ]);
    }
}
