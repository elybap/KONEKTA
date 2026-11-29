<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpResponse extends Model
{
    use HasFactory;

    protected $fillable = ['help_request_id', 'user_id', 'response'];

    public function request() { return $this->belongsTo(HelpRequest::class, 'help_request_id'); }
    public function user() { return $this->belongsTo(User::class); }
}
