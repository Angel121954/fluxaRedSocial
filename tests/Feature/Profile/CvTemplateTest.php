<?php

declare(strict_types=1);

use App\Models\Credential;
use App\Models\Profile;
use App\Models\User;

describe('Plantilla del CV', function () {
    it('no incluye métricas sociales del perfil', function () {
        $user = new User([
            'name' => 'Ana Dev',
            'username' => 'ana-dev',
            'email' => 'ana@example.com',
        ]);
        $profile = new Profile([
            'specialty' => 'backend',
            'city' => 'Bogotá',
            'country' => 'Colombia',
        ]);
        $user->setRelation('profile', $profile);

        $html = view('components.cv-template', [
            'profile' => $profile,
            'user' => $user,
            'technologies' => collect(),
            'projects' => collect(),
            'workExperiences' => collect(),
            'educations' => collect(),
            'cvSettings' => [
                'show_photo' => false,
                'show_location' => true,
                'show_email' => false,
                'show_phone' => false,
                'show_projects' => false,
                'show_experience' => false,
                'show_education' => false,
                'section_order' => [],
            ],
        ])->render();

        expect($html)->not->toContain('seguidores')
            ->and($html)->not->toContain('siguiendo')
            ->and($html)->not->toContain('Miembro desde');
    });

    it('renderiza las certificaciones con imagen base64 en el CV visual y sin imagen incrustada en ATS', function () {
        $user = new User([
            'name' => 'Ana Dev',
            'username' => 'ana-dev',
        ]);
        $profile = new Profile(['specialty' => 'backend']);
        $user->setRelation('profile', $profile);

        $credential = new Credential([
            'title' => 'AWS Certified Developer',
            'issuer' => 'Amazon Web Services',
            'type' => 'certification',
            'issued_at' => '2026-03-01',
            'expires_at' => '2029-03-01',
            'credential_id' => 'AWS-9988',
            'credential_url' => 'https://aws.amazon.com/verify/AWS-9988',
            'image_url' => 'https://res.cloudinary.com/demo/image/upload/diploma.jpg',
            'description' => 'Arquitectura serverless y despliegue continuo.',
            'privacy' => 'public',
        ]);
        $credential->imageBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $viewData = [
            'profile' => $profile,
            'user' => $user,
            'technologies' => collect(),
            'projects' => collect(),
            'workExperiences' => collect(),
            'educations' => collect(),
            'credentials' => collect([$credential]),
            'cvSettings' => [
                'show_photo' => false,
                'show_credentials' => true,
                'section_order' => ['credentials'],
            ],
        ];

        $visualHtml = view('components.cv-template', $viewData)->render();
        $atsHtml = view('components.cv-templates.ats', $viewData)->render();

        expect($visualHtml)
            ->toContain('Certificaciones')
            ->toContain('AWS Certified Developer')
            ->toContain('Amazon Web Services')
            ->toContain('AWS-9988')
            ->toContain('https://aws.amazon.com/verify/AWS-9988')
            ->toContain('cv-item__cert-img')
            ->toContain($credential->imageBase64);

        expect($atsHtml)
            ->toContain('Certificaciones')
            ->toContain('AWS Certified Developer')
            ->toContain('Amazon Web Services')
            ->toContain('AWS-9988')
            ->toContain('https://aws.amazon.com/verify/AWS-9988')
            ->not->toContain($credential->imageBase64);
    });
});
