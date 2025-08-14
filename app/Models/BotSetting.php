<?php
/**
 * Created by PhpStorm.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    protected $table = 'bot_setting';

    protected $casts = [
        'data' => 'array'
    ];
}
