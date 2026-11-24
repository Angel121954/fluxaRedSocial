<?php

declare(strict_types=1);

namespace App\Http\Controllers\Explore;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Technology;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ExploreController extends Controller
{
    public function index(Request $request)
    {
        if ($request->filled('q')) {
            return redirect()->route('explore.search', ['q' => $request->query('q')]);
        }

        return view('explore.index', [
            'projects' => $this->getProjects('trending'),
        ]);
    }

    public function trending()
    {
        $projects = $this->getProjects('trending');

        if (request()->ajax()) {
            return view('components.project-list', compact('projects'))->render();
        }

        return view('explore.index', compact('projects'));
    }

    public function recent()
    {
        $projects = $this->getProjects('recent');

        if (request()->ajax()) {
            return view('components.project-list', compact('projects'))->render();
        }

        return view('explore.index', compact('projects'));
    }

    public function topic(string $slug)
    {
        $blockedIds = Auth::user()?->blockedUserIds() ?? collect();
        $technology = Technology::where('slug', $slug)->firstOrFail();

        $projects = $this->baseQuery($blockedIds)
            ->excludingBlocked($blockedIds)
            ->whereHas('technologies', fn (Builder $query) => $query->where('technologies.id', $technology->id));

        $projects = $projects->orderByTrending()->paginate(15);
        if (request()->ajax()) {
            return view('components.project-list', compact('projects'))->render();
        }

        return view('explore.index', compact('projects', 'technology'));
    }

    public function map()
    {
        return view('explore.index', ['projects' => collect()]);
    }

    public function search(Request $request)
    {
        $blockedIds = Auth::user()?->blockedUserIds() ?? collect();
        $query = trim((string) $request->get('q', ''));
        $like = "%{$query}%";

        $projectsQuery = $this->baseQuery($blockedIds)
            ->excludingBlocked($blockedIds)
            ->where(function (Builder $query) use ($like): void {
                $query->where('projects.title', 'like', $like)
                    ->orWhere('projects.content', 'like', $like)
                    ->orWhereHas('technologies', fn (Builder $query) => $query->where('name', 'like', $like));
            })
            ->orderByRaw('CASE WHEN projects.title LIKE ? THEN 0 ELSE 1 END', [$like]);

        $projects = $projectsQuery->orderByTrending()->paginate(15);

        if ($request->ajax()) {
            return view('components.project-list', compact('projects'))->render();
        }

        return view('explore.index', compact('projects'));
    }

    private function getProjects(string $type)
    {
        $blockedIds = Auth::user()?->blockedUserIds() ?? collect();

        $query = $this->baseQuery($blockedIds)->excludingBlocked($blockedIds);

        return match ($type) {
            'trending' => $query->orderByTrending()->paginate(15),
            'recent' => $query->orderByDesc('projects.created_at')->paginate(15),
            default => $query->orderByDesc('projects.created_at')->paginate(15),
        };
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
