<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('resources:prune-missing {--dry-run : Print rows and orphan files without deleting them}')] 
#[Description('Find and optionally prune academic resource rows with missing files and unreferenced resource files')]
class ResourcesPruneMissing extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $disk = \Illuminate\Support\Facades\Storage::disk('private');
        $missingRows = \App\Models\AcademicResource::query()->with('user')->get()->filter(function ($resource) use ($disk) {
            return blank($resource->file_path) || !$disk->exists($resource->file_path);
        });

        $this->line('Missing/invalid database rows:');
        $this->table(['ID','Title','Uploader','Reason','Path'], $missingRows->map(function ($resource) use ($disk) {
            $reason = blank($resource->file_path) ? 'empty file_path' : 'file not found';
            return [$resource->id,$resource->title,$resource->user?->name ?? 'Unknown',$reason,$resource->file_path ?: '(empty)'];
        })->all());

        $referenced = \App\Models\AcademicResource::query()->whereNotNull('file_path')->pluck('file_path')->filter()->map(fn($path)=>ltrim($path,'/'))->all();
        $orphanFiles = collect($disk->files('academic-resources'))->filter(fn($path)=>!in_array(ltrim($path,'/'),$referenced,true));
        $this->line('Orphan files:');
        $this->table(['Path','Size'], $orphanFiles->map(fn($path)=>[$path,$disk->size($path)])->all());

        if ($this->option('dry-run')) {
            $this->info('Dry run only: no database rows or files were deleted.');
            return self::SUCCESS;
        }

        if (!$this->confirm('DELETE the listed rows and orphan files?')) {
            $this->info('Cleanup cancelled.');
            return self::SUCCESS;
        }

        foreach ($missingRows as $resource) {
            $resource->delete();
        }
        foreach ($orphanFiles as $path) {
            $disk->delete($path);
        }

        $this->info('Deleted missing rows and orphan files.');
        return self::SUCCESS;
    }
}
