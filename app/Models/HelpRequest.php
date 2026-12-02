<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpRequest extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'title', 'subject', 'description', 'status', 'attachment', 'attachment_original_name', 'attachment_mime', 'attachment_size'];

    public function user() { return $this->belongsTo(User::class); }
    public function responses() { return $this->hasMany(HelpResponse::class); }
    public function appreciations() { return $this->hasMany(Appreciation::class); }
}
