<?php

namespace App\Console\Commands;

use App\Models\AcademicResource;
use App\Models\HelpRequest;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('konekta:storage-info')]
#[Description('Report configured upload storage, missing references, and orphan files')]
class KonektaStorageInfo extends Command
{
    /** @var array<int, array{disk:string,directory:string,label:string,model:class-string,column:string}> */
    private const AREAS = [
        ['disk' => 'private', 'directory' => 'academic-resources', 'label' => 'Academic resources', 'model' => AcademicResource::class, 'column' => 'file_path'],
        ['disk' => 'private', 'directory' => 'request-attachments', 'label' => 'Help request attachments', 'model' => HelpRequest::class, 'column' => 'attachment'],
        ['disk' => 'public', 'directory' => 'avatars', 'label' => 'Profile avatars', 'model' => User::class, 'column' => 'profile_picture'],
    ];

    public function handle(): int
    {
        $summaries = [];
        $missingRows = [];
        $orphanRows = [];

        foreach (self::AREAS as $area) {
            $disk = Storage::disk($area['disk']);
            $folder = $this->location($disk, $area['disk'], $area['directory']);
            $files = collect($disk->allFiles($area['directory']))
                ->map(fn (string $path) => $this->normalize($path));
            $records = $area['model']::query()
                ->whereNotNull($area['column'])
                ->get(['id', $area['column']]);
            $referenced = $records->pluck($area['column'])
                ->filter()
                ->map(fn (string $path) => $this->normalize($path))
                ->all();
            $missing = $records->filter(fn ($record) => blank($record->{$area['column']}) || !$disk->exists($record->{$area['column']}));
            $orphans = $files->filter(fn (string $path) => !in_array($path, $referenced, true));
            $bytes = $files->sum(fn (string $path) => $disk->size($path));

            $summaries[] = [
                $area['label'],
                $area['disk'],
                $folder,
                $files->count(),
                $this->formatBytes($bytes),
                $missing->count(),
                $orphans->count(),
            ];

            foreach ($missing as $record) {
                $missingRows[] = [$area['label'], $record->id, $record->{$area['column']} ?: '(empty)'];
            }

            foreach ($orphans as $path) {
                $orphanRows[] = [$area['label'], $path, $this->formatBytes($disk->size($path))];
            }
        }

        $this->table(['Area', 'Disk', 'Location', 'Files', 'Total size', 'Missing refs', 'Orphan files'], $summaries);

        $this->line('Missing database references:');
        $this->table(['Area', 'Record ID', 'Stored path'], $missingRows);

        $this->line('Orphan files on disk:');
        $this->table(['Area', 'Relative path', 'Size'], $orphanRows);

        return self::SUCCESS;
    }

    private function location($disk, string $diskName, string $directory): string
    {
        if (config("filesystems.disks.{$diskName}.driver") === 'local') {
            return $disk->path($directory);
        }

        $bucket = config("filesystems.disks.{$diskName}.bucket");

        return $bucket ? "s3://{$bucket}/{$directory}" : "{$diskName}:{$directory}";
    }

    private function normalize(string $path): string
    {
        return ltrim(str_replace('\\', '/', $path), '/');
    }

    private function formatBytes(int|float $bytes): string
    {
        if ($bytes < 1024) return $bytes.' B';

        $units = ['KB', 'MB', 'GB', 'TB'];
        $size = $bytes / 1024;
        foreach ($units as $unit) {
            if ($size < 1024 || $unit === 'TB') return number_format($size, 1).' '.$unit;
            $size /= 1024;
        }

        return number_format($size, 1).' TB';
    }
}
