<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Technology;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InferredStackService
{
    private const LIMIT = 8;

    /**
     * Tecnologías usadas en proyectos y experiencias del usuario que aún no declaró en su stack.
     *
     * @return Collection<int, Technology>
     */
    public function suggestFor(User $user, int $limit = self::LIMIT): Collection
    {
        $projectCounts = DB::table('project_technology')
            ->join('projects', 'projects.id', '=', 'project_technology.project_id')
            ->where('projects.user_id', $user->id)
            ->whereNull('projects.deleted_at')
            ->groupBy('project_technology.technology_id')
            ->selectRaw('project_technology.technology_id, COUNT(*) as total')
            ->pluck('total', 'technology_id');

        $workCounts = DB::table('technology_work_experience')
            ->join('work_experiences', 'work_experiences.id', '=', 'technology_work_experience.work_experience_id')
            ->where('work_experiences.user_id', $user->id)
            ->groupBy('technology_work_experience.technology_id')
            ->selectRaw('technology_work_experience.technology_id, COUNT(*) as total')
            ->pluck('total', 'technology_id');

        $scores = [];

        foreach ([$projectCounts, $workCounts] as $counts) {
            foreach ($counts as $technologyId => $total) {
                $scores[(int) $technologyId] = ($scores[(int) $technologyId] ?? 0) + (int) $total;
            }
        }

        foreach ($user->technologies()->pluck('technologies.id') as $declaredId) {
            unset($scores[(int) $declaredId]);
        }

        if ($scores === []) {
            return collect();
        }

        arsort($scores);
        $topIds = array_slice(array_keys($scores), 0, $limit);

        $technologies = Technology::query()
            ->whereIn('id', $topIds)
            ->get(['id', 'name', 'slug', 'icon', 'category', 'website_url'])
            ->keyBy('id');

        return collect($topIds)
            ->map(fn (int $id) => $technologies->get($id))
            ->filter()
            ->values();
    }
}
