<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::withoutMiddleware(['auth:admin'])->group(function () {
    Route::get('/login', 'AuthController@login')->name("login");
    Route::post('/login', 'AuthController@doLogin')->name("auth");
    Route::get('/logout', 'AuthController@logout')->name("logout");
    Route::get('/noauth', 'AuthController@noauth')->name("noauth");
});
Route::get('/', 'DashboardController@index')->name('dashboard');

Route::get('/bot', 'BotController@index')->name('bot');
Route::post('/bot', 'BotController@save')->name('bot.save');
Route::get('/bot/login', 'BotController@login')->name('bot.login');
Route::post('/bot/logout', 'BotController@logout')->name('bot.logout');
Route::get('/bot/is-login/{bot_id}', 'BotController@isLogin')->name('bot.is_login');
Route::post('/bot/reset_account', 'BotController@resetBot')->name('bot.reset');
Route::delete('/bot/{id}', 'BotController@delete')->name('bot.delete');

Route::get('/account', 'AccountController@index')->name('account');
Route::get('/account/qr_login', 'AccountController@qrLogin')->name('account.qr_login');
Route::post('/account/logout', 'AccountController@logout')->name('account.logout');
Route::post('/account/complete2falogin', 'AccountController@complete2falogin')->name('account.complete2falogin');
Route::get('/account/info', 'AccountController@info')->name('account.info');
Route::get('/account/is-login', 'AccountController@isLogin')->name('account.is_login');
Route::post('/account', 'AccountController@save')->name('account.save');
Route::post('/account/reset_account', 'AccountController@resetAccount')->name('account.reset_account');
Route::delete('/account/{id}', 'AccountController@delete')->name('account.delete');

Route::get('/dialog/{type}/{id}/chats', 'DialogController@chats')->name('dialog')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/setting', 'DialogController@setting')->name('dialog.setting')->whereIn('type', ['bot', 'user']);
Route::post('/dialog/{type}/{id}/setting', 'DialogController@saveSetting')->name('dialog.setting.save')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/room/{dialog_id}', 'DialogController@room')->name('dialog.room')->whereIn('type', ['bot', 'user']);
Route::post('/dialog/{type}/{id}/invite/{dialog_id}', 'DialogController@inviteUsers')->name('dialog.invite')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/message-export/{dialog_id}', 'DialogController@exportMessage')->name('dialog.export_message')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/message-check-export/{dialog_id}', 'DialogController@checkExportProcess')->name('dialog.check_export')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/message-stop-export/{dialog_id}', 'DialogController@stopExportMessage')->name('dialog.stop_export')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/members-export/{dialog_id}', 'DialogController@exportMembers')->name('dialog.export_members')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/members-check-export/{dialog_id}', 'DialogController@checkExportMemberProcess')->name('dialog.check_member_export')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/members-stop-export/{dialog_id}', 'DialogController@stopExportMembers')->name('dialog.stop_member_export')->whereIn('type', ['bot', 'user']);
Route::post('/dialog/{type}/{id}/message/send', 'DialogController@sendMessage')->name('dialog.send_message');
Route::post('/dialog/{type}/{id}/join', 'DialogController@join')->name('dialog.join');
Route::get('/dialog/{type}/{id}/process/start', 'DialogController@start')->name('dialog.process.start')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/process/stop', 'DialogController@stop')->name('dialog.process.stop')->whereIn('type', ['bot', 'user']);
Route::get('/dialog/{type}/{id}/process/running', 'DialogController@isRunning')->name('dialog.process.running')->whereIn('type', ['bot', 'user']);

Route::get('/task/group-chat', 'TaskGroupChatController@index')->name('task.group_chat');
Route::post('/task/group-chat', 'TaskGroupChatController@uploadFile')->name('task.group_chat.upload');
Route::get('/task/group-chat/template', 'TaskGroupChatController@template')->name('task.group_chat.template');
Route::get('/task/group-chat/add','TaskGroupChatController@addTask')->name('task.group_chat.add');
Route::get('/task/group-chat/import-record/{id}','TaskGroupChatController@importRecord')->name('task.group_chat.import_record');
Route::post('/task/group-chat/start/{id}','TaskGroupChatController@startTask')->name('task.group_chat.start');
Route::post('/task/group-chat/stop/{id}','TaskGroupChatController@stopTask')->name('task.group_chat.stop');
Route::get('/task/group-chat/detail/{id}/record','TaskGroupChatController@recordList')->name('task.group_chat.record_list');
Route::delete('/task/group-chat/{id}', 'TaskGroupChatController@delete')->name('task.group_chat.delete');
Route::patch('/task/group-chat', 'TaskGroupChatController@updateTask')->name('task.group_chat.update');

Route::get('/task/group-invite', 'TaskGroupInviteController@index')->name('task.group_invite');
Route::post('/task/group-invite', 'TaskGroupInviteController@uploadFile')->name('task.group_invite.upload');
Route::get('/task/group-invite/template', 'TaskGroupInviteController@template')->name('task.group_invite.template');
Route::get('/task/group-invite/add','TaskGroupInviteController@addTask')->name('task.group_invite.add');
Route::get('/task/group-invite/import-record/{id}','TaskGroupInviteController@importRecord')->name('task.group_invite.import_record');
Route::post('/task/group-invite/start/{id}','TaskGroupInviteController@startTask')->name('task.group_invite.start');
Route::post('/task/group-invite/stop/{id}','TaskGroupInviteController@stopTask')->name('task.group_invite.stop');
Route::get('/task/group-invite/detail/{id}/record','TaskGroupInviteController@recordList')->name('task.group_invite.record_list');
Route::delete('/task/group-invite/{id}', 'TaskGroupInviteController@delete')->name('task.group_invite.delete');
Route::patch('/task/group-invite', 'TaskGroupInviteController@updateTask')->name('task.group_invite.update');

Route::get('/twitter', 'TwitterController@index')->name('twitter.index');
Route::post('/twitter', 'TwitterController@helloWorld')->name('twitter.helloworld');
