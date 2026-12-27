<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCVSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'format' => 'nullable|string|in:pdf,ats,json',
            'show_photo' => 'nullable|in:on,1,0,true,false',
            'show_location' => 'nullable|in:on,1,0,true,false',
            'show_email' => 'nullable|in:on,1,0,true,false',
            'show_phone' => 'nullable|in:on,1,0,true,false',
            'show_projects' => 'nullable|in:on,1,0,true,false',
            'show_experience' => 'nullable|in:on,1,0,true,false',
            'show_education' => 'nullable|in:on,1,0,true,false',
            'show_credentials' => 'nullable|in:on,1,0,true,false',
            'allow_download' => 'nullable|in:on,1,0,true,false',
            'section_order' => 'nullable|array',
            'section_order.*' => 'string|in:experience,projects,education,credentials,skills',
            'selected_project_ids' => 'nullable|array|max:3',
            'selected_project_ids.*' => [
                'integer',
                Rule::exists('projects', 'id')->where('user_id', $this->user()->id),
            ],
        ];
    }
}
