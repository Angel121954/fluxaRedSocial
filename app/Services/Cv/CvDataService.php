<?php

declare(strict_types=1);

namespace App\Services\Cv;

use App\Models\User;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CvDataService
{
    public const DEFAULT_CV_SETTINGS = [
        'format' => 'pdf',
        'show_photo' => true,
        'show_location' => true,
        'show_email' => false,
        'show_phone' => false,
        'show_projects' => true,
        'show_experience' => true,
        'show_education' => true,
        'show_credentials' => true,
        'allow_download' => true,
        'section_order' => ['experience', 'projects', 'education', 'credentials', 'skills'],
    ];

    public function defaultSettings(User $user): array
    {
        return array_merge(self::DEFAULT_CV_SETTINGS, [
            'show_email' => (bool) $user->profile?->show_email,
        ]);
    }

    public function settingsFor(User $user, ?array $cvSettings = null): array
    {
        $settings = array_merge(
            $this->defaultSettings($user),
            $cvSettings ?? $user->profile?->cv_settings ?? [],
        );

        if (! $user->profile?->show_email) {
            $settings['show_email'] = false;
        }

        $defaultOrder = self::DEFAULT_CV_SETTINGS['section_order'];
        $savedOrder = is_array($settings['section_order'] ?? null)
            ? $settings['section_order']
            : $defaultOrder;
        $existing = array_intersect($savedOrder, $defaultOrder);
        $missing = array_diff($defaultOrder, $existing);
        $settings['section_order'] = array_values(array_merge($existing, $missing));

        return $settings;
    }

    public function prepare(User $user, ?array $cvSettings = null, ?User $viewer = null): array
    {
        $profile = $user->profile;
        $cvSettings = $this->settingsFor($user, $cvSettings);

        $urlPerfil = request()->getHost() === 'localhost'
            ? 'profile/'.$user->username
            : request()->getHost().'/profile/'.$user->username;
        $urlQrExterno = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data='
            .urlencode('https://'.$urlPerfil)
            .'&color=0d9488&bgcolor=ffffff&margin=6';

        $technologies = $this->loadTechnologyIcons($user);

        $projects = collect();
        $isOwner = $viewer === null || $viewer->id === $user->id;

        if ($cvSettings['show_projects'] ?? true) {
            $query = $user->projects()->with('technologies');

            $selectedIds = $cvSettings['selected_project_ids'] ?? [];

            if (! empty($selectedIds)) {
                $query->whereIn('id', $selectedIds);

                if (! $isOwner) {
                    $query->where('privacy', 'public');
                }
            } else {
                $query->where('privacy', 'public')->latest();
            }

            $projects = $query->get();

            if (! empty($selectedIds)) {
                $projects = collect($selectedIds)
                    ->map(fn (int $id) => $projects->firstWhere('id', $id))
                    ->filter()
                    ->values();
            }
        }

        // with('technologies') evita N+1 al pintar la sección de experiencia del CV.
        $workExperiences = $user->workExperiences()
            ->with('technologies:id,name')
            ->orderBy('started_at', 'desc')
            ->get();
        $educations = $user->educations()->orderBy('graduated_year', 'desc')->get();

        $credentials = collect();

        if ($cvSettings['show_credentials'] ?? true) {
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
                ->get()
                ->values()
                ->map(function ($credential, int $index) {
                    $credential->imageBase64 = $index < 5
                        ? $this->credentialImageToBase64($credential->image_url)
                        : null;

                    return $credential;
                });
        }

        $avatarBase64 = Cache::remember('cv_avatar_'.$user->id, 3600, fn () => $this->urlToBase64($profile->avatar)
        );

        $logoBase64 = Cache::rememberForever('cv_logo_base64_v2', fn () => 'data:image/png;base64,'.base64_encode(
            file_get_contents(public_path('img/logo-cv.png'))
        )
        );

        $qrBase64 = Cache::remember('cv_qr_'.$user->id, 86400, fn () => $this->generateQrCode('https://'.$urlPerfil)
        );

        $rolProfesional = $profile->specialty
            ? ucfirst($profile->specialty).' Developer'
            : 'Software Developer';

        $srcAvatar = $avatarBase64 ?? ($profile->avatar ? str_replace('type=normal', 'type=large', $profile->avatar) : '');

        return [
            'profile' => $profile,
            'user' => $user,
            'technologies' => $technologies,
            'projects' => $projects,
            'workExperiences' => $workExperiences,
            'educations' => $educations,
            'credentials' => $credentials,
            'avatarBase64' => $avatarBase64,
            'logoBase64' => $logoBase64,
            'qrBase64' => $qrBase64,
            'cvSettings' => $cvSettings,
            'urlPerfil' => $urlPerfil,
            'urlQrExterno' => $urlQrExterno,
            'rolProfesional' => $rolProfesional,
            'srcAvatar' => $srcAvatar,
            'srcLogo' => $logoBase64,
            'srcQr' => $qrBase64 ?? $urlQrExterno,
        ];
    }

    private function credentialImageToBase64(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $cacheKey = 'cv_credential_img_'.md5($url);
        $cached = Cache::get($cacheKey);

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $base64 = $this->urlToBase64($url);

        if ($base64 !== null) {
            Cache::put($cacheKey, $base64, 3600);
        }

        return $base64;
    }

    public function urlToBase64(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        try {
            $content = str_starts_with($url, 'http')
                ? Http::connectTimeout(2)->timeout(5)->get($url)->throw()->body()
                : file_get_contents(public_path('storage/'.$url));

            $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content);

            return "data:{$mime};base64,".base64_encode($content);
        } catch (Exception $e) {
            Log::warning('CV: no se pudo convertir imagen a base64', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function generateQrCode(string $data): ?string
    {
        try {
            $qrCode = new QrCode(
                data: $data,
                size: 150,
                margin: 0,
            );

            $writer = new SvgWriter;
            $svg = $writer->write($qrCode)->getString();

            return 'data:image/svg+xml;base64,'.base64_encode($svg);
        } catch (Exception $e) {
            Log::warning('CV: error generando QR', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function loadTechnologyIcons(User $user): Collection
    {
        return $user->technologies()->orderBy('name')->get()
            ->map(function ($tech) {
                $tech->iconoB64 = Cache::rememberForever('cv_tech_icon_'.$tech->id, function () use ($tech) {
                    try {
                        $url = $tech->iconUrl();

                        return 'data:image/svg+xml;base64,'.base64_encode(
                            Http::connectTimeout(2)->timeout(5)->get($url)->throw()->body()
                        );
                    } catch (Exception $e) {
                        return null;
                    }
                });

                return $tech;
            });
    }
}
