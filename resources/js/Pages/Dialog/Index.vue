<template>
    <DashboardLayout>
        <Head title="Dialog"/>

        <div :style="{ margin: '16px', padding: '24px', background: '#fff'}">
            <a-page-header :title="info.first_name" :subTitle="info.id" @back="back">
                <template #extra>
                    <a-button v-if="type == 'bot'" type="primary" size="small" :href="route('admin.dialog.setting', {type, id})">
                        <SettingOutlined/> 群设置
                    </a-button>


                    <a-button v-if="type == 'user'" type="primary" size="small" @click="openJoinModal = true">
                        <UsergroupAddOutlined /> 进群
                    </a-button>

                    <a-button v-if="message_export" size="small" type="link" :href="route('admin.dialog.room', {'id': id, 'type': type, 'dialog_id': message_export})">
                        <LoadingOutlined />聊天记录
                    </a-button>

                    <a-button v-if="member_export" size="small" type="link" :href="route('admin.dialog.room', {'id': id, 'type': type, 'dialog_id': member_export})">
                        <LoadingOutlined />成员
                    </a-button>
                </template>
                <template #footer>
                    <a-tabs @change="changeTab" :active-key="key" style="margin-bottom: 16px">
                        <a-tab-pane v-if="type == 'bot'" key="setting" tab="Setting"/>
                        <a-tab-pane key="chats" :tab="total > 0 ? `Chats(${total})` : 'Chats'"/>
                    </a-tabs>
                </template>
                <div class="content">
                    <div class="main">
                        <a-descriptions size="small" :column="3">
                            <a-descriptions-item v-if="info.username" label="Username">@{{ info.username }}
                            </a-descriptions-item>
                            <a-descriptions-item label="Deleted">{{ info.deleted }}</a-descriptions-item>
                            <a-descriptions-item label="Verified">{{ info.verified }}</a-descriptions-item>
                            <a-descriptions-item label="Business">{{ info.bot_business }}</a-descriptions-item>
                            <a-descriptions-item label="Premium">{{ info.premium }}</a-descriptions-item>
                            <a-descriptions-item label="Scam">{{ info.scam }}</a-descriptions-item>
                        </a-descriptions>
                    </div>
                </div>
            </a-page-header>

            <div style="padding: 0 24px">
                <slot></slot>
            </div>
        </div>


        <a-modal
            v-model:open="openJoinModal"
            title="进群"
            @ok="sendJoinRequest"
            :maskClosable="false"
        >
            <template #footer>
                <a-button key="back"  @click="openJoinModal=false">取消</a-button>
                <a-button key="submit" type="primary"  @click="sendJoinRequest">确定</a-button>
            </template>
            <a-divider :style="{marginBottom: '0'}"/>
            <a-row>
                <a-col :span="24" :style="{marginTop: '8px'}">
                    <a-form ref="joinFormRef" layout="vertical" :model="joinFormState">
                        <a-form-item label="群名或ID" name="peer"
                                     :rules="[{ required: true, 'message': '必填'}]">
                            <a-input v-model:value="joinFormState.peer" placeholder=""/>
                        </a-form-item>
                    </a-form>
                </a-col>
            </a-row>
        </a-modal>

    </DashboardLayout>
</template>


<script setup>
import {Head, usePage, router} from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';
import {UsergroupAddOutlined, LoadingOutlined} from '@ant-design/icons-vue';
import {onMounted, ref} from "vue";
import {notification} from "ant-design-vue";

const page = usePage();
const info = page.props.info;
const type = page.props.type;
const id = page.props.id;
const key = page.props.active;
const total = page.props.total_chat;
const member_export = page.props.member_export;
const message_export = page.props.message_export;


const back = () => history.back();

const changeTab = (activeKey) => {
    switch (activeKey) {
        case '':
        case 'setting':
            router.visit(route('admin.dialog.setting', {type, id}));
            break;
        case 'chats':
            router.visit(route('admin.dialog', {type, id}));
            break;
        default:
            router.visit(route('admin.dialog', {type, id}));
            break;
    }
}

const openJoinModal = ref(false);
const joinFormRef = ref();
let joinFormState = ref({
    peer: ''
});
const sendJoinRequest = async () => {
    try {
        await joinFormRef.value.validateFields();
        let response = await axios.post(route('admin.dialog.join', { id,  type}), {...joinFormState.value});
        if (response.data.code === 0) {
            joinFormState.value.peer = '';
            openJoinModal.value = false
            notification.success({
                message: '请求成功',
            });
            window.location.reload();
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
</script>

