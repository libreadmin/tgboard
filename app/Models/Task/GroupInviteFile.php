<?php
/**
 * Created by PhpStorm.
 */

namespace App\Models\Task;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GroupInviteFile extends Model
{
    use SoftDeletes;

    protected $table = 'task_group_invite_file';

    const STATUS_STOP = 0;
    const STATUS_RUNNING = 1;
    const STATUS_END = 2;
    const STATUS_EXIT = 3;

    protected $casts = [
        'start_hour' => 'integer',
        'process_status' => 'integer',
        'end_hour' => 'integer',
        'process_id' => 'integer',
        'interval' => 'integer',
        'account_ids' => 'json'
    ];

    /**
     * Get the comments for the blog post.
     */
    public function records(): HasMany
    {
        return $this->hasMany(GroupInviteFileRecord::class, 'file_id');
    }

    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
