<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class MediaUploadService
{
    public function storePublic(UploadedFile $file, string $directory): string
    {
        return $this->store($file, $directory, 'public', true);
    }

    public function storePrivate(UploadedFile $file, string $directory): string
    {
        return $this->store($file, $directory, 'local');
    }

    public function deletePublic(?string $path): void
    {
        $this->delete($path, 'public');
    }

    public function deletePrivate(?string $path): void
    {
        $this->delete($path, 'local');
    }

    public function deletePublicMany(array $paths): void
    {
        $this->deleteMany($paths, 'public');
    }

    public function deletePrivateMany(array $paths): void
    {
        $this->deleteMany($paths, 'local');
    }

    private function store(
        UploadedFile $file,
        string $directory,
        string $disk,
        bool $public = false,
    ): string {
        $path = $public
            ? $file->storePublicly($directory, $disk)
            : $file->store($directory, $disk);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Berkas tidak berhasil disimpan.');
        }

        return $path;
    }

    private function delete(?string $path, string $disk): void
    {
        if ($path !== null && $path !== '' && ! Storage::disk($disk)->delete($path)) {
            throw new RuntimeException('Berkas lama tidak berhasil dihapus dari penyimpanan.');
        }
    }

    private function deleteMany(array $paths, string $disk): void
    {
        $paths = array_values(array_unique(array_filter($paths)));

        if ($paths !== [] && ! Storage::disk($disk)->delete($paths)) {
            throw new RuntimeException('Berkas media periode tidak seluruhnya berhasil dihapus.');
        }
    }
}
