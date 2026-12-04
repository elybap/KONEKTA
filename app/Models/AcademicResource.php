<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicResource extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'description', 'category', 'file_path', 'original_file_name', 'mime_type', 'file_size'];

    public function user() { return $this->belongsTo(User::class); }
    public function loves() { return $this->morphMany(Love::class, 'lovable'); }

    protected static function booted(): void
    {
        static::creating(function (AcademicResource $resource) {
            if (blank($resource->file_path)) throw new \InvalidArgumentException('Academic resources require a stored file.');
        });
        static::updating(function (AcademicResource $resource) {
            if (blank($resource->file_path)) throw new \InvalidArgumentException('Academic resources require a stored file.');
        });
        static::deleting(function (AcademicResource $resource) {
            \Illuminate\Support\Facades\Storage::disk('private')->delete($resource->file_path);
        });
    }
}
