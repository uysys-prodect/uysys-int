<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Connection extends Model
{
    use HasFactory;
    protected $table = 'connections';
    protected $fillable = ['user_id','provider','provider_account_id','label','encrypted_token','meta','last_synced_at'];
    protected $casts = ['meta' => 'array'];
}
