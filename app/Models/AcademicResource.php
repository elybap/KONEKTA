<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicResource extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'description', 'category', 'file_path', 'original_file_name', 'mime_type', 'file_size'];

    public function user() { return $this->belongsTo(User::class); }

    protected static function booted(): void
    {
        static::deleting(function (AcademicResource $resource) {
            \Illuminate\Support\Facades\Storage::disk('private')->delete($resource->file_path);
        });
    }
}
