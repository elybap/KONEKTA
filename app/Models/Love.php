<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Love extends Model
{
    use HasFactory;

    protected $table = 'loves';

    protected $fillable = ['user_id', 'lovable_type', 'lovable_id'];

    public function user() { return $this->belongsTo(User::class); }
    public function lovable() { return $this->morphTo(); }
}
