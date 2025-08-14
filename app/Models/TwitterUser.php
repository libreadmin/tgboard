<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TwitterUser extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'twitter_id',
        'name',
        'email',
        'nickname',
        'avatar',
        'token',
        'refresh_token',
        'expires_in',
    ];

    protected $table = 'twitter_user';
}
