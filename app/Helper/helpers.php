<?php

use App\Models\WebConfig;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * build a tree structure
 * @param $data
 * @param int $parentId
 * @return array
 */
function build_tree($data, int $parentId = 0): array
{
    $tree = [];

    foreach ($data as $item) {
        if ($item['pid'] == $parentId) {
            $children = build_tree($data, $item['id']);
            if ($children) $item['children'] = $children;
            $tree[] = $item;
        }
    }

    return $tree;
}

/**
 * @param $account_id
 * @return API
 * @throws \Illuminate\Contracts\Container\BindingResolutionException
 * @throws \danog\MadelineProto\Exception
 */
function build_user_api($account_id) {
    $settings = app()->make(Settings::class);
    $session_path = "telegram.session/user/{$account_id}";
    Storage::disk('local')->makeDirectory($session_path);
    return new API(Storage::disk('local')->path($session_path), $settings);
}

/**
 * @param $bot_id
 * @return API
 * @throws \Illuminate\Contracts\Container\BindingResolutionException
 * @throws \danog\MadelineProto\Exception
 */
function build_bot_api($bot_id) {
    $settings = app()->make(Settings::class);
    $session_path = "telegram.session/bot/{$bot_id}";
    Storage::disk('local')->makeDirectory($session_path);
    return new API(Storage::disk('local')->path($session_path), $settings);
}


/**
 * run parallel, if process stuck, kill process. and the process will auto restart
 * @param $id
 * @return void
 */
function wait_and_stop_madeline_worker($id) {
    $command = [
        'sh',
        '-c',
        "sleep 10 && ps -ef | grep -E 'MadelineProto worker .*/$id' | grep -v grep | awk '{print \$2}' | xargs kill -9"
    ];

    Log::info(sprintf("Run command: %s", join(" ", $command)));
    $process = new Process($command);
    $process->setWorkingDirectory(base_path());
    $process->start();
}

/**
 * try stop MadelineProto multi times
 * @param $id
 * @return void
 */
function stop_madeline_worker_force($id) {
    while (!empty(check_madeline_worker($id))) {
        // when first killed, client will restart the process
        stop_madeline_worker($id);
        sleep(1);
    };
}

/**
 * try stop MadelineProto only once
 * @param $id
 * @return void
 */
function stop_madeline_worker($id) {
    while (!empty(check_madeline_worker($id))) {
        $command = [
            'sh',
            '-c',
            "ps -ef | grep -E 'MadelineProto worker .*/$id' | grep -v grep | awk '{print \$2}' | xargs kill -9"
        ];
        Log::info(sprintf("Run command: %s", join(" ", $command)));

        $process = new Process($command);
        $process->setWorkingDirectory(base_path());
        $process->run();
        break;
    }
}

/**
 * check current process
 * @param $id
 * @return array|false|string[]
 */
function check_madeline_worker($id) {
    $command = [
        'sh',
        '-c',
        "ps -ef | grep -E 'MadelineProto worker .*/$id' | grep -v grep | awk '{print \$2}'"
    ];
    Log::info(sprintf("Run command: %s", join(" ", $command)));

    $process = new Process($command);
    $process->setWorkingDirectory(base_path());
    $process->run();

    $result = $process->getOutput();
    if (empty($result)) {
        return false;
    } else {
        return array_map(function ($v) {
            return trim($v);
        }, explode("\n", $result));
    }
}


function filterTelegramHtml($input) {
    // 允许的 HTML 标签
    $allowed_tags = '<br><b><i><strong><em><u><s><del><strike><code><pre><blockquote><a><emoji><tg-emoji><spoiler><tg-spoiler>';

    // 使用 strip_tags 过滤掉不允许的标签
    return strip_tags($input, $allowed_tags);
}


/**
 * @param $url
 * @return mixed|null
 */
function mime($url) {
    $headers = get_headers($url, 1);
    if (isset($headers['Content-Type'])) {
        return $headers['Content-Type'];
    } else {
        return null;
    }
}

