<?php

declare(strict_types=1);

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\ImportGithubRepoRequest;
use App\Services\GitHubService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class GitHubController extends Controller
{
    public function __construct(
        protected GitHubService $gitHubService,
    ) {}

    public function redirectToGitHub(): RedirectResponse|SymfonyRedirectResponse
    {
        $user = Auth::user();

        if ($user->github_token) {
            return redirect()->route('profile.index', ['github_import' => '1']);
        }

        session(['github_import_redirect' => true]);

        return Socialite::driver('github')
            ->scopes(['repo', 'public_repo'])
            ->redirect();
    }

    public function listRepos(): JsonResponse
    {
        $user = Auth::user();

        if (! $user->github_token) {
            return response()->json([
                'success' => false,
                'message' => 'No has conectado tu cuenta de GitHub.',
            ], 401);
        }

        $repos = $this->gitHubService->getRepos($user);

        return response()->json([
            'success' => true,
            'repos' => $repos,
        ]);
    }

    public function importRepo(ImportGithubRepoRequest $request): JsonResponse
    {
        $user = Auth::user();

        if (! $user->github_token) {
            return response()->json([
                'success' => false,
                'message' => 'No has conectado tu cuenta de GitHub.',
            ], 401);
        }

        $fullName = $request->string('full_name')->toString();

        try {
            $result = $this->gitHubService->importRepo($user, $fullName);

            $result['project']->load(['user', 'media', 'technologies']);

            $message = 'Proyecto importado.';

            if (! empty($result['skipped_techs'])) {
                $message .= ' Tecnologías omitidas: '.implode(', ', $result['skipped_techs']).'.';
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'project' => $result['project'],
            ]);
        } catch (\Exception $e) {
            Log::error('Error al importar repo de GitHub', [
                'user_id' => $user->id,
                'repo' => $fullName,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se pudo importar el repositorio. Intenta de nuevo.',
            ], 500);
        }
    }

    public function disconnect(): JsonResponse
    {
        $user = Auth::user();

        if (! $user->github_token) {
            return response()->json([
                'success' => false,
                'message' => 'No hay cuenta de GitHub vinculada.',
            ], 404);
        }

        $this->gitHubService->disconnect($user);

        return response()->json([
            'success' => true,
            'message' => 'Cuenta de GitHub desconectada.',
        ]);
    }
}
