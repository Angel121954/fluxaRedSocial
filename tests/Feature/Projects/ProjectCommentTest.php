<?php

declare(strict_types=1);

use App\Models\Comment;
use App\Models\Profile;
use App\Models\Project;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function projectCommentUser(): User
{
    $user = User::factory()->create(['onboarding_completed' => true]);
    Profile::factory()->for($user)->create(['visibility' => 'public']);

    return $user;
}

function projectCommentProject(User $owner, string $privacy = 'public'): Project
{
    return Project::factory()->create([
        'user_id' => $owner->id,
        'privacy' => $privacy,
        'comments_count' => 0,
    ]);
}

describe('Comentarios en proyectos', function () {
    it('crea un comentario e incrementa el contador del proyecto', function () {
        $owner = projectCommentUser();
        $commenter = projectCommentUser();
        $project = projectCommentProject($owner);

        $response = $this->actingAs($commenter)
            ->postJson(route('comments.store', $project), [
                'content' => 'Excelente trabajo en este proyecto.',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('comment.content', 'Excelente trabajo en este proyecto.');

        expect(Comment::where('project_id', $project->id)->count())->toBe(1)
            ->and($project->fresh()->comments_count)->toBe(1);
    });

    it('permite responder a un comentario del mismo proyecto', function () {
        $owner = projectCommentUser();
        $commenter = projectCommentUser();
        $project = projectCommentProject($owner);
        $parent = Comment::create([
            'user_id' => $owner->id,
            'project_id' => $project->id,
            'content' => 'Comentario original',
        ]);
        $project->update(['comments_count' => 1]);

        $response = $this->actingAs($commenter)
            ->postJson(route('comments.store', $project), [
                'content' => 'Respuesta al comentario.',
                'parent_id' => $parent->id,
            ]);

        $response->assertOk()
            ->assertJsonPath('comment.parent_id', $parent->id)
            ->assertJsonPath('comment.content', 'Respuesta al comentario.');

        expect(Comment::where('parent_id', $parent->id)->count())->toBe(1)
            ->and($project->fresh()->comments_count)->toBe(2);
    });

    it('impide comentar un proyecto privado ajeno', function () {
        $owner = projectCommentUser();
        $commenter = projectCommentUser();
        $project = projectCommentProject($owner, 'private');

        $this->actingAs($commenter)
            ->postJson(route('comments.store', $project), [
                'content' => 'Intento de comentario no autorizado.',
            ])
            ->assertForbidden();

        expect(Comment::count())->toBe(0)
            ->and($project->fresh()->comments_count)->toBe(0);
    });

    it('permite al autor eliminar su comentario y sus respuestas', function () {
        $owner = projectCommentUser();
        $commenter = projectCommentUser();
        $replier = projectCommentUser();
        $project = projectCommentProject($owner);
        $parent = Comment::create([
            'user_id' => $commenter->id,
            'project_id' => $project->id,
            'content' => 'Comentario del autor',
        ]);
        $child = Comment::create([
            'user_id' => $replier->id,
            'project_id' => $project->id,
            'parent_id' => $parent->id,
            'content' => 'Respuesta de otro usuario',
        ]);
        $project->update(['comments_count' => 2]);

        $this->actingAs($commenter)
            ->deleteJson(route('comments.destroy', $parent))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('comments', ['id' => $parent->id]);
        $this->assertDatabaseMissing('comments', ['id' => $child->id]);
        expect($project->fresh()->comments_count)->toBe(0);
    });

    it('impide que otro usuario o el dueño del proyecto eliminen un comentario ajeno', function () {
        $owner = projectCommentUser();
        $commenter = projectCommentUser();
        $intruder = projectCommentUser();
        $project = projectCommentProject($owner);
        $comment = Comment::create([
            'user_id' => $commenter->id,
            'project_id' => $project->id,
            'content' => 'Comentario ajeno',
        ]);
        $project->update(['comments_count' => 1]);

        $this->actingAs($intruder)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->actingAs($owner)
            ->deleteJson(route('comments.destroy', $comment))
            ->assertForbidden();

        $this->assertDatabaseHas('comments', ['id' => $comment->id]);
        expect($project->fresh()->comments_count)->toBe(1);
    });

    it('oculta comentarios y respuestas de usuarios bloqueados', function () {
        $viewer = projectCommentUser();
        $blocked = projectCommentUser();
        $owner = projectCommentUser();
        $project = projectCommentProject($owner);

        Comment::create([
            'user_id' => $blocked->id,
            'project_id' => $project->id,
            'content' => 'Comentario bloqueado',
        ]);
        Comment::create([
            'user_id' => $owner->id,
            'project_id' => $project->id,
            'content' => 'Comentario visible',
        ]);
        $visibleParent = Comment::create([
            'user_id' => $owner->id,
            'project_id' => $project->id,
            'content' => 'Padre visible',
        ]);
        Comment::create([
            'user_id' => $blocked->id,
            'project_id' => $project->id,
            'parent_id' => $visibleParent->id,
            'content' => 'Respuesta bloqueada',
        ]);
        Comment::create([
            'user_id' => $owner->id,
            'project_id' => $project->id,
            'parent_id' => $visibleParent->id,
            'content' => 'Respuesta visible',
        ]);

        UserBlock::create([
            'blocker_id' => $viewer->id,
            'blocked_id' => $blocked->id,
        ]);

        $this->actingAs($viewer)
            ->getJson(route('comments.index', $project))
            ->assertOk()
            ->assertJsonMissing(['content' => 'Comentario bloqueado'])
            ->assertJsonMissing(['content' => 'Respuesta bloqueada'])
            ->assertJsonFragment(['content' => 'Comentario visible'])
            ->assertJsonFragment(['content' => 'Respuesta visible']);
    });
});
