<?php

declare(strict_types=1);

namespace App\Http\Controllers\Feed;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Services\DiaryService;
use App\Services\PeopleDirectoryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class FeedController extends Controller
{
    public function index(
        Request $request,
        DiaryService $diaryService,
        PeopleDirectoryService $peopleDirectory,
    ) {
        $user = Auth::user();
        $hasNoFollows = $user->follows()->doesntExist();
        $tab = $this->resolveTab($request);
        $isFallback = $tab === 'following' && $hasNoFollows;

        $projects = $tab === 'following' && ! $isFallback
            ? $this->followingProjects()
            : $this->forYouProjects();

        if ($request->ajax()) {
            return view('components.project-list', compact('projects'))->render();
        }

        $suggestedPeople = $hasNoFollows && $user->role !== 'guest'
            ? $peopleDirectory->suggestedFor($user)
            : collect();

        return view('feed.index', [
            'projects' => $projects,
            'tab' => $tab,
            'isFallback' => $isFallback,
            'suggestedPeople' => $suggestedPeople,
            'diary' => $diaryService->getActiveDiary(),
        ]);
    }

    private function resolveTab(Request $request): string
    {
        return $request->query('tab') === 'following' ? 'following' : 'for-you';
    }

    private function forYouProjects(): LengthAwarePaginator
    {
        $user = Auth::user();
        $blockedIds = $user->blockedUserIds();
        $technologyIds = $user->technologies()->pluck('technologies.id');
        $specialty = $user->profile?->specialty;

        $query = $this->baseQuery($blockedIds)
            ->excludingBlocked($blockedIds)
            ->where('projects.user_id', '!=', $user->id);

        if ($technologyIds->isNotEmpty()) {
            $query->withCount([
                'technologies as affinity_count' => fn ($query) => $query->whereIn('technologies.id', $technologyIds),
            ])->orderByDesc('affinity_count');
        }

        if ($specialty) {
            $query->orderByRaw(
                'CASE WHEN EXISTS (SELECT 1 FROM profiles WHERE profiles.user_id = projects.user_id AND profiles.specialty = ?) THEN 0 ELSE 1 END',
                [$specialty],
            );
        }

        return $query
            ->orderByTrending()
            ->paginate(15);
    }

    private function followingProjects(): LengthAwarePaginator
    {
        $user = Auth::user();
        $blockedIds = $user->blockedUserIds();
        $followingIds = $user->follows()->pluck('followed_id')->diff($blockedIds);

        if ($followingIds->isEmpty()) {
            return new LengthAwarePaginator([], 0, 15);
        }

        return $this->baseQuery($blockedIds)
            ->whereIn('projects.user_id', $followingIds)
            ->orderByDesc('projects.created_at')
            ->paginate(15);
    }

    private function baseQuery(Collection $blockedIds): Builder
    {
        $userId = Auth::id();

        return Project::with([
            'user.profile',
            'media',
            'technologies',
            'likes' => fn ($query) => $query->where('user_id', $userId),
            'bookmarks' => fn ($query) => $query->where('user_id', $userId),
            'skillEndorsements',
            'recentLikes' => fn ($query) => $query
                ->with('user.profile')
                ->when($blockedIds->isNotEmpty(), fn ($query) => $query->whereNotIn('user_id', $blockedIds))
                ->limit(3),
        ])->discoverable();
    }
}
