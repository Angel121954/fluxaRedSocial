<?php

declare(strict_types=1);

use App\Models\Credential;
use App\Models\Profile;
use App\Models\User;
use App\Services\Cv\CvDataService;
use App\Services\CVService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function cvOwnerWithCredentials(array $cvSettings = []): array
{
    $owner = User::factory()->create(['onboarding_completed' => true]);

    $publicCredential = Credential::create([
        'user_id' => $owner->id,
        'title' => 'Certificación Pública Cloud',
        'issuer' => 'Google Cloud',
        'type' => 'certification',
        'issued_at' => '2026-02-01',
        'expires_at' => '2028-02-01',
        'credential_id' => 'GCP-101',
        'credential_url' => 'https://cloud.google.com/verify/GCP-101',
        'description' => 'Infraestructura cloud.',
        'privacy' => 'public',
    ]);

    $privateCredential = Credential::create([
        'user_id' => $owner->id,
        'title' => 'Certificación Interna Privada',
        'issuer' => 'Empresa Interna',
        'type' => 'course',
        'issued_at' => '2026-01-15',
        'privacy' => 'private',
    ]);

    Profile::factory()->for($owner)->create([
        'visibility' => 'public',
        'avatar' => null,
        'cv_settings' => array_merge([
            'show_credentials' => true,
            'section_order' => ['credentials'],
        ], $cvSettings),
    ]);

    return [$owner->load('profile'), $publicCredential, $privateCredential];
}

describe('Certificaciones en el CV', function () {
    it('excluye las certificaciones privadas cuando otro usuario consulta el CV', function () {
        [$owner, $publicCredential] = cvOwnerWithCredentials();
        $viewer = User::factory()->create();

        $data = app(CvDataService::class)->prepare($owner, null, $viewer);

        expect($data['credentials']->pluck('id')->all())->toBe([$publicCredential->id]);
    });

    it('incluye las certificaciones privadas en el CV del propietario', function () {
        [$owner, $publicCredential, $privateCredential] = cvOwnerWithCredentials();

        $data = app(CvDataService::class)->prepare($owner, null, $owner);

        expect($data['credentials']->pluck('id')->all())->toBe([
            $publicCredential->id,
            $privateCredential->id,
        ]);
    });

    it('omite las certificaciones cuando show_credentials está desactivado', function () {
        [$owner] = cvOwnerWithCredentials(['show_credentials' => false]);

        $data = app(CvDataService::class)->prepare($owner);
        $json = app(CVService::class)->generateJsonData($owner);

        expect($data['credentials'])->toBeEmpty()
            ->and($json['sections'])->toBeEmpty();
    });

    it('exporta las certificaciones estructuradas en el formato JSON', function () {
        [$owner] = cvOwnerWithCredentials();

        $json = app(CVService::class)->generateJsonData($owner);

        expect($json['sections'])->toHaveCount(1)
            ->and($json['sections'][0]['type'])->toBe('credentials')
            ->and($json['sections'][0]['title'])->toBe('Certificaciones')
            ->and($json['sections'][0]['items'])->toHaveCount(2)
            ->and($json['sections'][0]['items'][0])->toMatchArray([
                'title' => 'Certificación Pública Cloud',
                'issuer' => 'Google Cloud',
                'type' => 'Certificación',
                'issue_date' => '2026-02-01',
                'expiration_date' => '2028-02-01',
                'credential_id' => 'GCP-101',
                'credential_url' => 'https://cloud.google.com/verify/GCP-101',
            ]);
    });

    it('guarda la preferencia show_credentials y el orden con credentials', function () {
        [$owner] = cvOwnerWithCredentials();

        $this->actingAs($owner)
            ->put(route('cv.update'), [
                'format' => 'pdf',
                'show_credentials' => '1',
                'section_order' => ['credentials', 'skills'],
            ])
            ->assertRedirect();

        $settings = $owner->profile->fresh()->cv_settings;

        expect($settings['show_credentials'])->toBeTrue()
            ->and($settings['section_order'])->toBe(['credentials', 'skills']);
    });

    it('muestra la opción y la sección ordenable de certificaciones en la vista de configuración del CV', function () {
        [$owner] = cvOwnerWithCredentials();

        $this->actingAs($owner)
            ->get(route('cv.edit'))
            ->assertOk()
            ->assertSee('name="show_credentials"', false)
            ->assertSee('data-section="credentials"', false);
    });

    it('convierte la imagen de la certificación a base64 para el PDF visual', function () {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        Http::fake([
            'https://res.cloudinary.com/*' => Http::response($pngBytes, 200, ['Content-Type' => 'image/png']),
        ]);

        [$owner, $publicCredential] = cvOwnerWithCredentials();
        $publicCredential->update([
            'image_url' => 'https://res.cloudinary.com/demo/image/upload/certificado.png',
        ]);

        $data = app(CvDataService::class)->prepare($owner);

        expect($data['credentials']->first()->imageBase64)->toStartWith('data:image/png;base64,');
    });
});
