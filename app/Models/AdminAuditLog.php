<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdminAuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;
    protected $fillable = ['admin_id', 'action', 'subject_type', 'subject_id', 'meta', 'created_at'];
    protected function casts(): array { return ['meta'=>'array','created_at'=>'datetime']; }
    public function admin() { return $this->belongsTo(User::class, 'admin_id'); }
}
