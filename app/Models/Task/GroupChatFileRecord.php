<?php
/**
 * Created by PhpStorm.
 */

namespace App\Models\Task;

use Illuminate\Database\Eloquent\Model;

class GroupChatFileRecord extends Model
{
    protected $table = 'task_group_chat_record';

    const MESSAGE_TXT = 0;
    const MESSAGE_DOCUMENT = 1;
    const MESSAGE_PHOTO = 2;
    const MESSAGE_VIDEO = 3;
    const MESSAGE_GIF = 4;
    const MESSAGE_AUDIO = 5;
    const MESSAGE_STICKER = 6;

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
