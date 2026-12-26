<?php

namespace App\Http\Requests;

use App\Models\Material;
use App\Services\TeacherScope;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rules\File;

class StoreMaterialRequest extends FormRequest
{
    public function authorize(TeacherScope $scopes): bool
    {
        return $scopes->allows($this->user(), $this->integer('subject_id'));
    }

    public function rules(): array
    {
        $extensions = array_diff(array_keys(Material::MIME_TYPES), ['mp4']);
        $valid = implode(',', $extensions).',jpeg';

        return [
            'subject_id' => ['required', 'integer', 'exists:subjects,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required_without:file', 'nullable', 'string', 'max:5000'],
            'week' => ['nullable', 'integer', 'between:1,52'],
            'year_only' => ['sometimes', 'boolean'],
            'file' => ['nullable', 'extensions:'.$valid, File::types(explode(',', $valid))->max(config('salashare.document_max_kb'))],
        ];
    }

    public function hasUpload(): bool
    {
        return $this->hasFile('file');
    }

    public function materialType(): string
    {
        if (! $this->hasUpload()) {
            return 'text';
        }

        /** @var UploadedFile $upload */
        $upload = $this->file('file');
        $extension = strtolower($upload->getClientOriginalExtension());

        return $extension === 'jpeg' ? 'jpg' : $extension;
    }

    public function after(): array
    {
        return [function ($validator): void {
            if (! $this->hasUpload() || $validator->errors()->has('file')) {
                return;
            }
            if ($this->file('file')->getMimeType() !== Material::MIME_TYPES[$this->materialType()]) {
                $validator->errors()->add('file', __('ui.file_type_mismatch'));
            }
        }];
    }
}
