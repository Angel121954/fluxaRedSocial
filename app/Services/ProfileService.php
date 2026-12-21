<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Badge;
use App\Models\Profile;
use App\Models\Technology;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProfileService
{
    protected CloudinaryService $cloudinaryService;

    public function __construct(CloudinaryService $cloudinaryService)
    {
        $this->cloudinaryService = $cloudinaryService;
    }

    public function loadProfileData(User $user, ?User $viewer = null, bool $showFavorites = true): array
    {
        $viewerId = $viewer?->id;
        $isOwner = $viewerId === $user->id;

        $projects = $user->projects()
            ->select('id', 'user_id', 'title', 'slug', 'content', 'privacy', 'created_at', 'updated_at')
            ->with([
                'user:id,username,email,name',
                'media',
                'technologies',
                'likes' => fn ($q) => $q->where('user_id', $viewerId),
                'bookmarks' => fn ($q) => $q->where('user_id', $viewerId),
                'skillEndorsements',
            ])
            ->withCount(['media', 'likes', 'comments']);

        if (! $isOwner) {
            $projects->where('privacy', 'public');
        }

        $projects = $projects->latest()->get();

        $technologies = $user->technologies()
            ->orderBy('category')->orderBy('name')->get()
            ->sortByDesc(fn ($t) => (bool) ($t->pivot->is_favorite ?? false))
            ->values();
        $favoriteTechIds = $technologies->filter(fn ($t) => (bool) ($t->pivot->is_favorite ?? false))
            ->pluck('id')
            ->toArray();
        $allTechnologies = Cache::remember('all_technologies', 3600, fn () => Technology::select('id', 'name', 'slug', 'category', 'icon')
            ->orderBy('category')->orderBy('name')->get()
        );

        $workExperiences = $user->workExperiences()
            ->select(
                'id',
                'user_id',
                'type',
                'employment_type',
                'company',
                'position',
                'location',
                'work_mode',
                'description',
                'learnings',
                'started_at',
                'ended_at',
                'current',
                'created_at',
            )
            ->with('technologies:id,name,slug')
            ->orderBy('started_at', 'desc')->get();
        $educations = $user->educations()
            ->select('id', 'user_id', 'institution', 'degree', 'field', 'graduated_year', 'current', 'created_at')
            ->orderBy('graduated_year', 'desc')->get();

        $credentials = $user->credentials()
            ->select(
                'id',
                'user_id',
                'title',
                'issuer',
                'type',
                'issued_at',
                'expires_at',
                'credential_id',
                'credential_url',
                'image_url',
                'description',
                'privacy',
            )
            ->when(! $isOwner, fn ($query) => $query->where('privacy', 'public'))
            ->get();

        $hasCareerData = $workExperiences->isNotEmpty()
            || $educations->isNotEmpty()
            || $credentials->isNotEmpty();
        $careerCount = $workExperiences->count() + $educations->count() + $credentials->count();

        $favoriteProjects = collect();
        if ($showFavorites) {
            $favoriteProjects = $user->bookmarkedProjects()
                ->when(! $isOwner, fn ($q) => $q->where('projects.privacy', 'public'))
                ->withCount(['media', 'likes', 'comments'])
                ->get();

            $projectsById = $projects->keyBy('id');

            $favoriteProjects->each(function ($project) use ($projectsById, $user) {
                if ($existing = $projectsById->get($project->id)) {
                    $existing->user?->setRelation('profile', $user->profile);
                    $project->setRelation('user', $existing->user);
                    $project->setRelation('media', $existing->media);
                    $project->setRelation('technologies', $existing->technologies);
                    $project->setRelation('likes', $existing->likes);
                    $project->setRelation('bookmarks', $existing->bookmarks);
                }
            });

            $needsLoad = $favoriteProjects->reject(fn ($p) => $projectsById->has($p->id));

            if ($needsLoad->isNotEmpty()) {
                $needsLoad->load([
                    'user:id,username,name',
                    'user.profile:id,user_id,avatar',
                    'media',
                    'technologies',
                    'likes' => fn ($q) => $q->where('user_id', $viewerId),
                    'bookmarks' => fn ($q) => $q->where('user_id', $viewerId),
                ]);
            }
        }

        $badges = $user->badges()->get();
        $allBadges = Cache::remember('all_badges', 3600, fn () => Badge::select('id', 'name', 'slug', 'description', 'icon', 'category', 'tier', 'order')
            ->orderBy('order')->get()
        );

        $timeline = $this->getTimeline($projects, $workExperiences, $educations, $badges);

        $groupedTechnologies = $technologies->groupBy(fn ($tech) => $tech->category ?? 'other');
        $categoryLabels = Technology::categoryLabels();
        $categoryOrder = Technology::categoryOrder();

        $badgeCategories = [
            'proyectos' => 'Proyectos',
            'comunidad' => 'Comunidad',
            'social' => 'Social',
            'transparencia' => 'Transparencia salarial',
            'perfil' => 'Perfil',
            'especial' => 'Especiales',
        ];

        $tierLabels = [1 => 'Bronce', 2 => 'Plata', 3 => 'Oro'];

        $headerMeta = $this->buildHeaderMeta($user);

        return compact(
            'projects',
            'technologies',
            'allTechnologies',
            'workExperiences',
            'educations',
            'credentials',
            'hasCareerData',
            'careerCount',
            'favoriteProjects',
            'badges',
            'allBadges',
            'timeline',
            'groupedTechnologies',
            'categoryLabels',
            'categoryOrder',
            'badgeCategories',
            'tierLabels',
            'favoriteTechIds',
        ) + $headerMeta + ['userTechnologies' => $technologies];
    }

    /**
     * @return array{
     *     specialtyLabel: ?string,
     *     intentLabel: ?string,
     *     locationLabel: ?string,
     *     publicEmail: ?string,
     *     websiteUrl: ?string,
     *     websiteLabel: ?string,
     *     socialLinks: array<int, array{key: string, label: string, url: string}>,
     *     hasProfileDetails: bool
     * }
     */
    protected function buildHeaderMeta(User $user): array
    {
        $profile = $user->profile;

        $specialtyLabel = $profile?->specialty
            ? (Profile::SPECIALTY_LABELS[$profile->specialty] ?? ucfirst($profile->specialty))
            : null;

        $intentLabel = $profile?->intent
            ? (Profile::INTENTS[$profile->intent] ?? null)
            : null;

        $locationParts = array_filter([$profile?->city, $profile?->country]);
        $locationLabel = $locationParts !== [] ? implode(', ', $locationParts) : null;

        $publicEmail = ($profile?->show_email && filled($user->email))
            ? $user->email
            : null;

        $websiteUrl = ($profile?->website_url && preg_match('#^https?://#i', $profile->website_url))
            ? $profile->website_url
            : null;
        $websiteLabel = $websiteUrl
            ? (string) preg_replace('#^https?://(www\.)?#i', '', rtrim($websiteUrl, '/'))
            : null;

        $socialCandidates = [
            ['key' => 'github', 'label' => 'GitHub', 'url' => $profile?->github_url],
            ['key' => 'linkedin', 'label' => 'LinkedIn', 'url' => $profile?->linkedin_url],
            ['key' => 'twitter', 'label' => 'X / Twitter', 'url' => $profile?->twitter_url],
        ];

        $socialLinks = [];
        foreach ($socialCandidates as $candidate) {
            if ($candidate['url'] && preg_match('#^https?://#i', $candidate['url'])) {
                $socialLinks[] = [
                    'key' => $candidate['key'],
                    'label' => $candidate['label'],
                    'url' => $candidate['url'],
                ];
            }
        }

        $hasProfileDetails = $locationLabel !== null
            || $websiteUrl !== null
            || $publicEmail !== null
            || $socialLinks !== [];

        return compact(
            'specialtyLabel',
            'intentLabel',
            'locationLabel',
            'publicEmail',
            'websiteUrl',
            'websiteLabel',
            'socialLinks',
            'hasProfileDetails',
        );
    }

    public function updateAvatar(int $userId, UploadedFile $file): string
    {
        $result = $this->cloudinaryService->uploadAvatar($file, (string) $userId);

        $profile = Profile::firstOrCreate(
            ['user_id' => $userId],
            ['avatar' => null, 'phone_code' => null, 'phone_number' => null, 'language' => 'es']
        );

        $profile->update(['avatar' => $result['secure_url']]);

        Log::info('Avatar actualizado', ['user_id' => $userId, 'avatar' => $result['secure_url']]);

        return $result['secure_url'];
    }

    public function deleteAvatar(int $userId): bool
    {
        $profile = Profile::where('user_id', $userId)->first();

        if (! $profile || ! $profile->avatar) {
            return false;
        }

        $publicId = $this->extractPublicId($profile->avatar);

        if ($publicId) {
            $this->cloudinaryService->delete($publicId);
        }

        $profile->update(['avatar' => null]);

        Log::info('Avatar eliminado', ['user_id' => $userId]);

        return true;
    }

    public function getTimeline(
        Collection $projects,
        Collection $workExperiences,
        Collection $educations,
        Collection $badges,
    ): Collection {
        $activities = collect();

        foreach ($projects as $project) {
            $activities->push([
                'type' => 'project',
                'date' => $project->created_at,
                'label' => 'Publicó un nuevo proyecto',
                'data' => $project,
            ]);
        }

        foreach ($workExperiences as $work) {
            $activities->push([
                'type' => 'work',
                'date' => $work->created_at,
                'label' => 'Agregó experiencia laboral',
                'data' => $work,
            ]);
        }

        foreach ($educations as $education) {
            $activities->push([
                'type' => 'education',
                'date' => $education->created_at,
                'label' => 'Agregó educación',
                'data' => $education,
            ]);
        }

        foreach ($badges as $badge) {
            $date = $badge->pivot?->earned_at ?? $badge->pivot?->created_at;
            if (! $date) {
                continue;
            }

            $activities->push([
                'type' => 'badge',
                'date' => Carbon::parse($date),
                'label' => 'Ganó una nueva insignia',
                'data' => $badge,
            ]);
        }

        return $activities->sortByDesc('date')->values();
    }

    protected function extractPublicId(string $url): ?string
    {
        if (! str_contains($url, 'cloudinary.com')) {
            return null;
        }

        $parts = explode('/upload/', $url);
        if (count($parts) !== 2) {
            return null;
        }

        $path = pathinfo($parts[1], PATHINFO_FILENAME);
        $publicId = 'fluxa/avatares/'.pathinfo($path, PATHINFO_BASENAME);

        return $publicId;
    }
}
