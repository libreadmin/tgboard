<?php
/**
 * Created by PhpStorm.
 */

namespace App\Models\Task;

use Illuminate\Database\Eloquent\Model;

class GroupInviteFileRecord extends Model
{
    protected $table = 'task_group_invite_file_item';

    protected $casts = [
        'file_id' => 'integer',
        'account_id' => 'integer',
        'is_send' => 'integer',
    ];

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
