<template>
    <DashboardLayout>
        <Head title="Chat"/>

        <div
            :style="{textAlign:'center',
             borderTop: '1px solid #f5f5f5',
             zIndex: 1,
             background:'white',
             position:'sticky',
             top: '0',
             left:'200px',
             right: '0'}"
        >
            <a-page-header @back="back">
                <template #title>
                    <span v-if="room.type === 'supergroup' || room.type === 'channel' || room.type === 'chat'"  >
                        <span style="margin-right: 4px">{{room.Chat.title}}</span>
                        <a-tag color="#2db7f5" v-if="room.Chat.participants_count">{{room.Chat.participants_count}} </a-tag>
                        <a-tag color="#55acee">{{room.type}}</a-tag>
                    </span>
                    <span v-else>
                         {{room.User.first_name}}
                    </span>
                </template>

                <template #extra>
                    <a-button type="link"  size="small" v-if="invite_users(room)" @click="openInviteModal = true">
                         邀请
                    </a-button>

                    <template v-if="type == 'user'">
                        <a-space-compact block>
                            <a-tooltip title="停止">
                                <a-button v-if="exporting" shape="circle" size="small"  type="link" danger  :style="{paddingRight: 0}" @click="stopExportMessage">  <PauseOutlined /> </a-button>
                            </a-tooltip>
                            <a-button size="small" type="link" @click="exportMessage" :loading="exporting"  :style="{paddingRight: 0, paddingLeft: 0}">
                                 导出聊天记录
                                <span v-if="exportingCount">({{exportingCount}})</span>
                            </a-button>
                            <a-tooltip title="下载聊天记录">
                                <a-button  size="small" type="link" v-if="exportingFilelink" target="_blank" :href="exportingFilelink" :style="{paddingLeft: 0}">
                                    <DownloadOutlined />
                                </a-button>
                            </a-tooltip>
                        </a-space-compact>
                    </template>

                    <template v-if="room.type === 'supergroup' || room.type === 'channel'">
                        <a-space-compact block>
                            <a-tooltip title="停止">
                                <a-button v-if="exportingMember"  shape="circle" size="small"  type="link" danger :style="{paddingRight: 0}" @click="stopExportMembers">  <PauseOutlined /> </a-button>
                            </a-tooltip>
                            <a-button size="small" type="link" @click="exportMember" :loading="exportingMember" :style="{paddingRight: 0, paddingLeft: 0}">
                                导出成员
                                <span v-if="exportingMemberCount">({{exportingMemberCount}})</span>
                            </a-button>
                            <a-tooltip title="下载成员列表">
                                <a-button  size="small" type="link" v-if="exportingMemberFilelink" target="_blank"  :style="{paddingLeft: 0}" :href="exportingMemberFilelink">
                                    <DownloadOutlined />
                                </a-button>
                            </a-tooltip>
                        </a-space-compact>
                    </template>

                    <a-tag  color="#87d068" :bordered="false" > @{{info.first_name}} </a-tag>
                </template>

                <a-descriptions size="small">
                    <a-space>
                        <template  v-if="room.type === 'supergroup' || room.type === 'channel' || room.type === 'chat'" >
                            <span v-if="room.Chat.id">
                                <a-typography-text  type="secondary" copyable>{{ room.Chat.id }}</a-typography-text>
                            </span>
                            <span v-if="room.Chat.username">
                                <a-divider type="vertical" />
                                <a-typography-text type="secondary" copyable>@{{ room.Chat.username }}</a-typography-text>
                            </span>
                        </template>
                        <template v-else>
                            <template v-if="room.User.id">
                                <a-typography-text  type="secondary" copyable>{{ room.User.id }}</a-typography-text>
                            </template>
                            <template v-if="room.User.username">
                                <a-divider type="vertical" />
                                <a-typography-text type="secondary" copyable>@{{ room.User.username }}</a-typography-text>
                            </template>
                        </template>
                    </a-space>
                </a-descriptions>

            </a-page-header>
        </div>

        <div class="main" :style="{padding: '32px 16px 72px 16px'}" ref="chatContainer">

            <template v-for="(item) in chatHistory">
                <a-comment v-if="item.sender_id !== item.account_id">
                    <template #author>{{ item.sender_name ?? '' }} {{item.sender_id}} {{item.date ?? ''}}</template>
                    <template #avatar>
                        <a-avatar shape="square" size="large"
                                  :style="{ backgroundColor: '#1976d2', verticalAlign: 'middle' }">
                            {{ item.sender_name ? item.sender_name : item.sender_id }}


                        </a-avatar>
                    </template>
                    <template #content>
                        {{ item.message }}
                    </template>
                </a-comment>

                <div v-else class="ant-comment css-kqecok css-dev-only-do-not-override-kqecok">
                    <div class="ant-comment-inner" :style="{flexDirection:'row-reverse', display:'flex', padding: '20px 0'}">
                        <div class="ant-comment-avatar">
                            <a-avatar shape="square" size="large"
                                      :style="{ backgroundColor: '#4caf50', verticalAlign: 'middle' }">
                                {{ item.sender_name ? item.sender_name : item.sender_id }}
                            </a-avatar>
                        </div>
                        <div class="ant-comment-content" :style="{paddingRight: '8px',}">
                            <div class="ant-comment-content-author" :style="{flexDirection:'row-reverse'}">
                                <div class="ant-comment-content-author-name" :style="{textAlign:'right', paddingBottom: '4px', color: 'rgba(0, 0, 0, 0.45)'}">
                                    {{ item.sender_name ?? '' }} {{item.sender_id}} {{item.date ?? ''}}
                                </div>
                            </div>
                            <div class="ant-comment-content-detail" :style="{textAlign:'right'}">
                                {{ item.message }}
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <div
            :style="{minHeight:'60px', backgroundColor:'white', padding: '16px', position:'fixed', bottom: '0', left:'200px', right: '0'}">
            <a-row>
                <a-col flex="auto">
                    <a-textarea v-model:value="messageInput" :rows="1"></a-textarea>
                </a-col>
                <a-col style="margin-left: 8px">
                    <a-button type="primary" block @click="sendMessage" :loading="sending">发送</a-button>
                </a-col>
                <a-col style="margin-left: 8px">
                    <a-button @click="openMessageModalAction()">
                        多媒体消息
                    </a-button>
                </a-col>
            </a-row>
        </div>

        <a-modal
            v-model:open="openMessageModal"
            title="发消息"
            @ok="sendMultiMessage"
            :maskClosable="false"
        >
            <template #footer>
                <a-button key="back"  @click="openMessageModal=false">取消</a-button>
                <a-button key="submit" type="primary"  @click="sendMultiMessage">确定</a-button>
            </template>
            <a-divider :style="{marginBottom: '0'}"/>
            <a-row>
                <a-col :span="24" :style="{marginTop: '8px'}">
                    <a-form ref="messageFormRef" layout="vertical" :model="messageFormState">
                        <a-form-item label="消息类型" name="type"
                                     :rules="[{ required: true, 'message': '必填'}]">
                            <a-select v-model:value="messageFormState.type">
                                <a-select-option value="2">照片</a-select-option>
                                <a-select-option value="3">视频</a-select-option>
                                <a-select-option value="1">文件</a-select-option>
                                <a-select-option value="4">Gif</a-select-option>
                                <a-select-option value="5">音频</a-select-option>
                                <a-select-option value="6">Sticker</a-select-option>
                            </a-select>
                        </a-form-item>
                        <a-form-item label="媒体链接" name="body"
                                     :rules="[{ required: true, 'message': '必填'}]">
                            <a-input v-model:value="messageFormState.body" placeholder="http(s)://"/>
                        </a-form-item>
                    </a-form>
                </a-col>
            </a-row>
        </a-modal>

        <a-modal
            v-model:open="openInviteModal"
            title="邀请用户"
            @ok="sendInviteRequest"
            :maskClosable="false"
        >
            <template #footer>
                <a-button key="back"  @click="openInviteModal=false">取消</a-button>
                <a-button key="submit" type="primary"  @click="sendInviteRequest">确定</a-button>
            </template>
            <a-divider :style="{marginBottom: '0'}"/>
            <a-row>
                <a-col :span="24" :style="{marginTop: '8px'}">
                    <a-form ref="inviteFormRef" layout="vertical" :model="inviteFormState">
                        <a-form-item label="对方昵称或ID" name="peer"
                                     :rules="[{ required: true, 'message': '必填'}]">
                            <a-input v-model:value="inviteFormState.peer" placeholder=""/>
                        </a-form-item>
                    </a-form>
                </a-col>
            </a-row>
        </a-modal>
    </DashboardLayout>
</template>


<script setup>
import DashboardLayout from '../../Layouts/DashboardLayout.vue';
import {Head, usePage, router} from '@inertiajs/vue3';
import {useStore} from "vuex";
import {computed, ref, nextTick, onMounted, onBeforeUnmount, watch, createVNode} from "vue";
import {message, Modal, notification} from 'ant-design-vue';
import {UserAddOutlined, PauseOutlined, DownloadOutlined, ExclamationCircleOutlined} from '@ant-design/icons-vue';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const page = usePage();
const info = ref(page.props.account);
const room = ref(page.props.room);
const type = page.props.type;
const id = page.props.id;
const dialog_id = page.props.dialog_id;
const back = () => history.back();

const invite_users = (item) => {
    if (!item.type) return false;

    if (type === 'bot') return false;

    if (item.type !== 'channel' && item.type !== 'supergroup' && item.type !== 'chat') return false;

    if (item.banned_rights && item.banned_rights.invite_users === true) return false;

    if (item.default_banned_rights && item.default_banned_rights.invite_users === true) return false;

    return true;
}

const chatHistory = ref(page.props.history);
const chatContainer = ref(null);

watch(chatHistory, ()  => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
}, { deep: true });

onMounted(() => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }

    });
});

const messageInput = ref('');
const sending = ref(false);
const sendMessage = async () => {
    if (messageInput.value.length <= 0) return;
    try {
        let response = await axios.post(route('admin.dialog.send_message', {id, type}), {body:messageInput.value, contact: dialog_id});
        if (response.data.code === 0) {
            messageInput.value = '';
        } else {
            notification.error({
                message: '发送失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: REVERB_APP_KEY,
    wsHost: REVERB_HOST,
    wsPort: REVERB_PORT,
    wssPort: REVERB_PORT,
    forceTLS: (REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
    auth: {
        headers: {
            'X-CSRF-TOKEN':  document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        }
    },
});
window.Echo.private(`chat.${id}.${dialog_id}`).listen(`.message`, (data) => {
    chatHistory.value.push(data);
});

onMounted(() => {
    if (exporting.value) {
        startCheckExport();
    }
    if (exportingMember.value) {
        startCheckMemberExport();
    }
});

const openMessageModal = ref(false);
const messageFormRef = ref();
let messageFormState = ref({
    body: '',
    type: '',
    contact: dialog_id
});
const openMessageModalAction = () => {
    openMessageModal.value = true;
}

const sendMultiMessage = async () => {
    try {
        await messageFormRef.value.validateFields();
        let response = await axios.post(route('admin.dialog.send_message', {id, type}), {...messageFormState.value});
        if (response.data.code === 0) {
            openMessageModal.value = false;
        } else {
            notification.error({
                message: '请求失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

const openInviteModal = ref(false);
const inviteFormRef = ref();
let inviteFormState = ref({
    peer: ''
});
const sendInviteRequest = async () => {
    try {
        await inviteFormRef.value.validateFields();
        let response = await axios.post(route('admin.dialog.invite', { id,  type, dialog_id}), {...inviteFormState.value});
        if (response.data.code === 0) {
            inviteFormState.value.peer = '';
            openInviteModal.value = false
            notification.success({
                message: '请求成功',
            });
        } else {
            notification.error({
                message: '请求失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

const exportMessage = async () => {
    try {
        let response = await axios.get(route('admin.dialog.export_message', { id,  type, dialog_id}));
        if (response.data.code === 0) {
            exporting.value = true;
            startCheckExport();
        } else {
            notification.error({
                message: '请求失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

let interval_message_export;
const startCheckExport = () => {
    interval_message_export = setInterval(checkExport, 3000);
    onBeforeUnmount(() => {
        clearInterval(interval_message_export);
    });
}

const exportingCount = ref(0);
const exporting = ref(page.props.export_process.status === 'running');
const exportingFilelink = ref(page.props.export_process.download_link);
const checkExport= async () => {
    try {
        let response = await axios.get(route('admin.dialog.check_export', { id,  type, dialog_id}));
        if (response.data.code === 0) {
            if (response.data.data.status === 'running') {
                exporting.value = true
                exportingCount.value = response.data.data.lines ?? 0
                exportingFilelink.value = response.data.data.download_link
            } else {
                exporting.value = false
            }
            if (response.data.data.status === 'finished') {
                exportingFilelink.value = response.data.data.download_link
                clearInterval(interval_message_export);
            }
        } else {
        notification.error({
            message: '请求失败',
            description: response.data.msg,
        });
    }
    } catch (e) {
        console.error(e);
    }
}



const exportingMemberCount = ref(0);
const exportingMember = ref(page.props.export_member_process.status === 'running');
const exportingMemberFilelink = ref(page.props.export_member_process.download_link);
const exportMember = async () => {
    try {
        let response = await axios.get(route('admin.dialog.export_members', { id,  type, dialog_id}));
        if (response.data.code === 0) {
            exportingMember.value = true;
            startCheckMemberExport();
        } else {
            notification.error({
                message: '请求失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

let interval_member_export;
const startCheckMemberExport = () => {
    interval_member_export = setInterval(checkMemberExport, 3000);
    onBeforeUnmount(() => {
        clearInterval(interval_member_export);
    });
}


const checkMemberExport= async () => {
    try {
        let response = await axios.get(route('admin.dialog.check_member_export', {id,  type, dialog_id}));
        if (response.data.code === 0) {
            if (response.data.data.status === 'running') {
                exportingMemberCount.value = response.data.data.lines ?? 0
                exportingFilelink.value = response.data.data.download_link
                exportingMember.value = true
            } else {
                exportingMember.value = false
            }
            if (response.data.data.status === 'finished') {
                exportingMemberFilelink.value = response.data.data.download_link;
                clearInterval(interval_member_export);
            }
        } else {
            notification.error({
                message: '请求失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}



const stopExportMembers = () => {
    Modal.confirm({
        title: '停止导出成员?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '停止导出成员后，再次导出会重新开始',
        async onOk() {
            let response = await axios.get(route('admin.dialog.stop_member_export', {id,  type, dialog_id}));
            if (response.data.code === 0) {
                message.success(response.data.msg);
                window.location.reload();
            } else {
                notification.error({
                    message: response.data.msg,
                    description: response.data.msg,
                });
            }
        },
        onCancel() {
        },
    });
};

const stopExportMessage = () => {
    Modal.confirm({
        title: '停止导出历史消息?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '停止导出历史消息后，再次导出会重新开始',
        async onOk() {
            let response = await axios.get(route('admin.dialog.stop_export', {id, type, dialog_id}));
            if (response.data.code === 0) {
                message.success(response.data.msg);
                window.location.reload();
            } else {
                notification.error({
                    message: response.data.msg,
                    description: response.data.msg,
                });
            }
        },
        onCancel() {
        },
    });
};


</script>

<style scoped>
.main {
    max-height: 79vh;
    overflow-y: auto;
}
</style>
