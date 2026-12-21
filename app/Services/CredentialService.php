<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Credential;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Throwable;

class CredentialService
{
    public function __construct(
        protected CloudinaryService $cloudinaryService,
    ) {}

    public function create(array $data, int $userId, ?UploadedFile $image = null): Credential
    {
        $uploaded = $image ? $this->cloudinaryService->uploadCredentialImage($image) : null;

        try {
            $credential = Credential::create(array_merge($data, [
                'user_id' => $userId,
                'image_url' => $uploaded['secure_url'] ?? null,
                'image_public_id' => $uploaded['public_id'] ?? null,
            ]));
        } catch (Throwable $e) {
            if ($uploaded) {
                $this->cloudinaryService->delete($uploaded['public_id'], 'image');
            }

            throw $e;
        }

        Log::info('Certificación creada', [
            'credential_id' => $credential->id,
            'user_id' => $userId,
        ]);

        return $credential;
    }

    public function update(
        Credential $credential,
        array $data,
        ?UploadedFile $image = null,
        bool $removeImage = false,
    ): Credential {
        $previousPublicId = $credential->image_public_id;
        $uploaded = $image ? $this->cloudinaryService->uploadCredentialImage($image) : null;

        if ($uploaded) {
            $data['image_url'] = $uploaded['secure_url'];
            $data['image_public_id'] = $uploaded['public_id'];
        } elseif ($removeImage && $previousPublicId) {
            $data['image_url'] = null;
            $data['image_public_id'] = null;
        }

        try {
            $credential->update($data);
        } catch (Throwable $e) {
            if ($uploaded) {
                $this->cloudinaryService->delete($uploaded['public_id'], 'image');
            }

            throw $e;
        }

        if ($previousPublicId && ($uploaded || $removeImage)) {
            $this->cloudinaryService->delete($previousPublicId, 'image');
        }

        Log::info('Certificación actualizada', [
            'credential_id' => $credential->id,
            'user_id' => $credential->user_id,
        ]);

        return $credential;
    }

    public function delete(Credential $credential): void
    {
        if ($credential->image_public_id) {
            $this->cloudinaryService->delete($credential->image_public_id, 'image');
        }

        $credential->delete();

        Log::info('Certificación eliminada', [
            'credential_id' => $credential->id,
            'user_id' => $credential->user_id,
        ]);
    }
}
