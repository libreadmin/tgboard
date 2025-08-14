<?php
/**
 * Created by PhpStorm.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bot extends Model
{
    use SoftDeletes;

    protected $table = 'bot';

    protected $casts = [
        'status' => 'integer'
    ];
}
