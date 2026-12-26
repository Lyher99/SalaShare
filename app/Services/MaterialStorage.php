<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Material;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class MaterialStorage
{
    public function diskName(): string
    {
        return (string) config('salashare.materials_disk', 'local');
    }

    public function disk(): Filesystem
    {
        return Storage::disk($this->diskName());
    }

    public function isLocalDisk(): bool
    {
        return config("filesystems.disks.{$this->diskName()}.driver") === 'local';
    }

    public function store(UploadedFile $file, array $metadata, string $type): Material
    {
        $filename = Str::uuid().'.'.$type;
        $disk = $this->disk();
        $options = $this->isLocalDisk() ? ['visibility' => 'private'] : [];
        $path = $disk->putFileAs('materials', $file, $filename, $options);

        if ($path === false) {
            throw new RuntimeException('Unable to write the uploaded material.');
        }

        try {
            return Material::create($metadata + [
                'type' => $type,
                'path' => $path,
                'size' => $file->getSize(),
                'original_name' => $file->getClientOriginalName(),
                'status' => 'published',
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }
    }

    public function currentYearId(bool $yearOnly): ?int
    {
        if (! $yearOnly) {
            return null;
        }

        return AcademicYear::where('is_current', true)->value('id')
            ?? throw ValidationException::withMessages(['year_only' => __('ui.no_year')]);
    }
}
