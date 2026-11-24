<?php

declare(strict_types=1);

use App\Models\Diary;
use App\Models\Profile;
use App\Models\Project;
use App\Models\ProjectLike;
use App\Models\Technology;
use App\Models\User;
use App\Services\PeopleDirectoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function feedHighlightUser(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'onboarding_completed' => true,
        'account_type' => 'developer',
    ], $overrides));

    Profile::factory()->for($user)->create([
        'visibility' => 'public',
        'avatar' => null,
    ]);

    return $user->load('profile');
}

describe('Sugerencias de personas en el feed', function () {
    it('sugiere usuarios visibles que comparten tecnologías y excluye bloqueados y seguidos', function () {
        $viewer = feedHighlightUser();
        $technology = Technology::factory()->create();

        $candidate = feedHighlightUser();
        $candidate->technologies()->attach($technology->id);
        $viewer->technologies()->attach($technology->id);

        $blocked = feedHighlightUser();
        $blocked->technologies()->attach($technology->id);
        $viewer->blockedUsers()->attach($blocked->id);

        $followed = feedHighlightUser();
        $followed->technologies()->attach($technology->id);
        $viewer->follows()->attach($followed->id);

        $suggestions = app(PeopleDirectoryService::class)->suggestedFor($viewer);

        expect($suggestions->pluck('id')->all())
            ->toContain($candidate->id)
            ->not->toContain($blocked->id, $followed->id, $viewer->id);
    });

    it('muestra el bloque de personas para seguir en el feed cuando el usuario no sigue a nadie', function () {
        $viewer = feedHighlightUser();
        $candidate = feedHighlightUser(['name' => 'Candidata del Feed']);

        $this->actingAs($viewer)
            ->get(route('feed.index'))
            ->assertOk()
            ->assertSee('Personas para seguir')
            ->assertSee($candidate->name);
    });
});

describe('Diario en el feed', function () {
    it('muestra la pregunta activa del Diario', function () {
        $viewer = feedHighlightUser();

        Diary::create([
            'question' => '¿Qué aprendiste hoy en Fluxa?',
            'status' => 'active',
        ]);

        $this->actingAs($viewer)
            ->get(route('feed.index'))
            ->assertOk()
            ->assertSee('Diario de hoy')
            ->assertSee('¿Qué aprendiste hoy en Fluxa?');
    });

    it('no muestra la tarjeta del Diario cuando no hay uno activo', function () {
        $viewer = feedHighlightUser();

        $this->actingAs($viewer)
            ->get(route('feed.index'))
            ->assertOk()
            ->assertDontSee('Diario de hoy');
    });
});

describe('Prueba social y menciones en el feed', function () {
    it('limita a tres los avatares de personas que dieron like', function () {
        $viewer = feedHighlightUser();
        $author = feedHighlightUser();
        $project = Project::factory()->public()->for($author)->create();

        foreach (range(1, 4) as $index) {
            $liker = feedHighlightUser();
            ProjectLike::create([
                'user_id' => $liker->id,
                'project_id' => $project->id,
            ]);
        }

        $response = $this->actingAs($viewer)->get(route('feed.index'))->assertOk();

        $projectInFeed = $response->viewData('projects')->firstWhere('id', $project->id);

        expect($projectInFeed)->not->toBeNull()
            ->and($projectInFeed->relationLoaded('recentLikes'))->toBeTrue()
            ->and($projectInFeed->recentLikes)->toHaveCount(3);
    });

    it('carga los avatares recientes de cada proyecto por separado', function () {
        $viewer = feedHighlightUser();
        $firstProject = Project::factory()->public()->for(feedHighlightUser())->create();
        $secondProject = Project::factory()->public()->for(feedHighlightUser())->create();

        foreach ([$firstProject, $secondProject] as $project) {
            foreach (range(1, 2) as $index) {
                ProjectLike::create([
                    'user_id' => feedHighlightUser()->id,
                    'project_id' => $project->id,
                ]);
            }
        }

        $response = $this->actingAs($viewer)->get(route('feed.index'))->assertOk();
        $projects = $response->viewData('projects');

        expect($projects->firstWhere('id', $firstProject->id)->recentLikes)->toHaveCount(2)
            ->and($projects->firstWhere('id', $secondProject->id)->recentLikes)->toHaveCount(2);
    });

    it('convierte las menciones en enlaces y escapa el contenido', function () {
        $viewer = feedHighlightUser();
        $author = feedHighlightUser();
        $mentioned = feedHighlightUser(['username' => 'angel_dev']);

        Project::factory()->public()->for($author)->create([
            'content' => 'Hola @angel_dev, mira <script>alert(1)</script>',
        ]);

        $this->actingAs($viewer)
            ->get(route('feed.index'))
            ->assertOk()
            ->assertSee('href="'.route('profile.show', $mentioned->username).'"', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    });
});
