<?php

namespace App\Http\Controllers\Admin;


use App\Models\Account;
use App\Models\Task\GroupInviteFile;
use App\Models\Task\GroupInviteFileRecord;
use App\Process\GroupInviteTaskProcess;
use danog\MadelineProto\API;
use danog\MadelineProto\Settings;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Illuminate\Database\Eloquent\Builder;

class TaskGroupInviteController extends BaseController
{
    private $excelHeader = ['用户ID或昵称'];

    public function index(Request $request)
    {
        $query = GroupInviteFile::withCount([
            'records',
            'records as invite_count' => function (Builder $query) {
                $query->where('status', 1);
            },])->orderBy('id', 'DESC');

        $name = $request->input('name');
        if (!is_null($name)) {
            $query->where('name', 'like', "%{$name}%");
        }

        $group = $request->input('group');
        if (!is_null($group)) {
            $query->where('group', 'like', "%{$group}%");
        }

        return Inertia::render('TaskInviteUser/Index', [
            'data' => $query->paginate(5),
        ]);
    }

    /**
     * 上传文件
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function uploadFile(Request $request)
    {
        $file = $request->file('file');

        // Check if the uploaded file is an Excel file
        if (!$file->isValid() || !in_array($file->getClientOriginalExtension(), ['xls', 'xlsx'])) {
            return response()->json(['message' => '文件格式不正确'], 400);
        }

        if (empty($request->group)) {
            return response()->json(['message' => '目标群组不能为空'], 400);
        }

        if (empty($request->accounts)) {
            return response()->json(['message' => '发言账号不能为空'], 400);
        }

        // Get file details
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType();
        $fileSize = $file->getSize();

        $path = $file->store("projects");
        $md5Hash = md5_file(Storage::path($path));

        $model = new GroupInviteFile();
        $model->name = $originalName;
        $model->path = $path;
        $model->md5 = $md5Hash;
        $model->size = $fileSize;
        $model->mime = $mimeType;
        $model->account_ids = $request->accounts;
        $model->group = $request->group;
        $model->interval_start = $request->interval_start ?? 1;
        $model->interval_end = $request->interval_end ?? 2;
        $model->start_hour = $request->time_range ? $request->time_range[0] : 0;
        $model->end_hour = $request->time_range ? $request->time_range[1] : 24;

        // Load the spreadsheet and parse data
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load(Storage::path($path));
        $sheetData = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        // Check if the header matches the expected template
        if (array_values(array_filter($sheetData[1])) !== $this->excelHeader) { // Use the private variable
            return response()->json(['message' => '文件格式不正确，请按模版进行填写', 'data'=> [
                'upload' => array_values(array_filter($sheetData[1])),
                'required' => $this->excelHeader,
            ]], 400);
        }

        $model->save();

        // Return a response or redirect as needed
        return response()->json(['data' => $model]);
    }

    /**
     * 模版
     */
    public function template()
    {
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        // Create a new sheet and set some data
        $sheet = $spreadsheet->getActiveSheet();

        // Set the expected header
        $sheet->fromArray($this->excelHeader, NULL, 'A1'); // Set the headers in the first row

        // Set the response headers for downloading the file
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $filename = sprintf('模版_%s.xlsx', time());

        // Send the file to the browser
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit; // Ensure no further output is sent
    }


    /**
     * 添加任务
     *
     * @return \Inertia\Response
     */
    public function addTask()
    {
        return Inertia::render('TaskInviteUser/AddTask', [
            'accounts' => Account::all(),
        ]);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function startTask(Request $request, Settings $settings)
    {
        $inviteFile = GroupInviteFile::find($request->id);
        if (empty($inviteFile)) {
            return response()->json(['code' => 400, 'msg' => '任务不存在']);
        }

        if ($inviteFile->process_status == GroupInviteFile::STATUS_RUNNING) {
            return response()->json(['code' => 400, 'msg' => '任务运行中']);
        }

        foreach ($inviteFile->account_ids as $v) {
            $account = Account::where('account_id', $v)->first();
            if ($account->status == 0) {
                return response()->json(['code' => 400, 'msg' => sprintf("账号已经被停用: %s", $v)]);
            }
            $api = build_user_api($v);
            if ($api->getAuthorization() === API::LOGGED_IN) {
                $api->start();
            } else {
                return response()->json(['code' => 400, 'msg' => sprintf("account is not login: %s", $v)]);
            }
        }

        try {
            GroupInviteTaskProcess::start($request->id);
            $inviteFile->process_status = GroupInviteFile::STATUS_RUNNING;
            $inviteFile->save();
            return response()->json(['code' => 0, 'msg' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 0, 'msg' => '启动失败']);
        }
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function stopTask(Request $request)
    {
        $inviteFile = GroupInviteFile::find($request->id);
        if (empty($inviteFile)) {
            response()->json(['code' => 400, 'msg' => '任务不存在']);
        }

        try {
            $inviteFile->process_status = GroupInviteFile::STATUS_STOP;
            $inviteFile->save();
            GroupInviteTaskProcess::remove($request->id);
            return response()->json(['code' => 0, 'msg' => 'ok']);
        } catch (\Throwable $e) {
            return response()->json(['code' => 0, 'msg' => '停止失败']);
        }
    }


    /**
     * 导入数据
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function importRecord($id)
    {
        $groupChatFile = GroupInviteFile::find($id);
        if (empty($groupChatFile)) {
            response()->json(['code' => 400, 'msg' => '任务不存在']);
        }

        Artisan::call('telegram:task:import-invite', ['id' => $id]);
        return response()->json(['code' => 0, 'msg' => 'ok']);
    }


    /**
     * @param Request $request
     * @param $id
     * @return \Inertia\Response
     */
    public function recordList(Request $request, $id) {
        $query = GroupInviteFileRecord::where('file_id', $id)->orderBy('id', 'DESC');

        if ($account_id = $request->input('account_id')) {
            $query->where('account_id', $account_id);
        }

        $status = $request->input('status');
        if (!is_null($status)) {
            $query->where('status', $status);
        }

        return Inertia::render('TaskInviteUser/RecordList', [
            'data' => $query->paginate(5),
            'accounts' => Account::all(),
            'task' => GroupInviteFile::withCount([
                'records',
                'records as success_count' => function (Builder $query) {
                    $query->where('status', 1);
                },
                'records as fail_count' => function (Builder $query) {
                    $query->where('status', 99);
                }
            ])->find($id)
        ]);
    }

    /**
     * @param $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function delete($id) {
        GroupInviteFile::destroy($id);
        try {
            GroupInviteTaskProcess::remove($id);
        } catch (\Throwable $e) {

        }
        return response()->json(['code' => 0, 'msg' => 'ok']);
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateTask(Request $request) {
        $model = GroupInviteFile::find($request->id);
        if (empty($model)) {
            return response()->json(['code' => 400, 'msg' => "数据不存在"]);
        }

        if (empty($request->accounts)) {
            return response()->json(['code' => 400, 'msg' => "操作账号不能为空"]);
        }

        $model->account_ids = $request->accounts;
        $model->interval_start = $request->interval_start ?? 10;
        $model->interval_end = $request->interval_end ?? 30;
        $model->start_hour = $request->time_range ? $request->time_range[0] : 0;
        $model->end_hour = $request->time_range ? $request->time_range[1] : 24;

        if ($model->save()) {
            return response()->json(['code' => 0, 'msg' => 'ok', 'data' => $model]);
        } else {
            return response()->json(['code' => 400, 'msg' => 'fail', 'data' => null]);
        }
    }
}
