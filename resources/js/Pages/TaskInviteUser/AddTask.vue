<template>
    <DashboardLayout>
        <Head title="Add Task"/>
        <div :style="{ margin: '16px', padding: '24px', background: '#fff'}">
            <a-steps :current="step"
                     :items="[
                         { title: '输入目标群组' },
                         { title: '选择发言账号' },
                         { title: '上传文件内容' },
                     ]"
            >
            </a-steps>
            <div class="steps-content" :style="{marginTop: '16px', paddingTop: '16px'}">
                <div v-if="step==0">
                    <a-row>
                        <a-col :span="12">
                            <a-form-item label="群组">
                                <a-input v-model:value="groupPeer" placeholder="@" allow-clear/>
                            </a-form-item>
                        </a-col>
                    </a-row>
                    <a-row>
                        <a-col :span="12">
                            <a-form-item label="执行时间段">
                                <a-slider dots range max="24" v-model:value="time_range" :marks="{ 0: '0:00', 24: '24:00'}" :tip-formatter="(value) => `${value}:00`" tooltip-placement="bottom" />
                            </a-form-item>
                        </a-col>
                    </a-row>
                    <a-row>
                        <a-col :span="12">
                            <a-form-item label="邀请间隔">
                                <a-space>
                                    <a-input-number v-model:value="interval_start" :min="1" />秒
                                    <span> - </span>
                                    <a-input-number v-model:value="interval_end" :min="2" />秒
                                </a-space>
                            </a-form-item>
                        </a-col>
                    </a-row>
                    <a-row>
                        <a-col :span="12">
                            <a-form-item>
                                <a-button type="primary" :disabled="groupPeer.length<=0" @click="step=1">下一步
                                </a-button>
                            </a-form-item>
                        </a-col>
                    </a-row>
                </div>

                <div v-if="step==1">
                    <a-transfer
                        listStyle="width: 100%"
                        v-model:target-keys="targetKeys"
                        v-model:selected-keys="selectedKeys"
                        show-search
                        pagination
                        :render="item => `${item.title}(${item.key})`"
                        :data-source="accounts"
                    >
                    </a-transfer>

                    <a-row :style="{marginTop: '16px'}">
                        <a-col :span="12">
                            <a-space>
                                <a-form-item>
                                    <a-button type="primary" ghost @click="step=0">上一步</a-button>
                                </a-form-item>

                                <a-form-item>
                                    <a-button type="primary" :disabled="targetKeys.length<=0" @click="step=2">下一步
                                    </a-button>
                                </a-form-item>
                            </a-space>
                        </a-col>
                    </a-row>
                </div>

                <div v-if="step==2">
                    <div :style="{textAlign:'center', backgroundColor: '#ededed', padding: '16px'}">
                        <a-upload
                            name="file"
                            accept=".xls,.xlsx"
                            :action="route('admin.task.group_invite.upload')"
                            :headers="headers"
                            :data="{group: groupPeer, accounts: targetKeys, time_range: time_range, interval_start: interval_start, interval_end: interval_end}"
                            @change="handleFileChange"
                            :before-upload="beforeUpload"
                            :style="{width: '100%'}"
                        >
                            <inbox-outlined
                                style="font-size: 5em; padding-bottom: 16px; color: #afafaf"></inbox-outlined>
                            <a-typography-title :level="5" type="secondary">点击上传文件</a-typography-title>
                        </a-upload>
                    </div>

                    <a-row :style="{marginTop: '16px'}">
                        <a-col :span="12">
                            <a-space>
                                <a-form-item>
                                    <a-button type="primary" ghost @click="step=1">上一步</a-button>
                                </a-form-item>

                                <a-form-item>
                                    <a-button type="primary" ghost :href="route('admin.task.group_invite.template')">模版下载
                                        <template #icon>
                                            <DownloadOutlined/>
                                        </template>
                                    </a-button>
                                </a-form-item>

                                <a-form-item v-if="id">
                                    <a-button type="primary" @click="importRecord(id)" :loading="loading">导入</a-button>
                                </a-form-item>
                            </a-space>
                        </a-col>
                    </a-row>
                </div>
            </div>
        </div>
    </DashboardLayout>
</template>


<script setup>
import {Head, usePage, router} from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';
import {reactive, ref, createVNode, onMounted} from 'vue';
import {InboxOutlined, DownloadOutlined} from '@ant-design/icons-vue';
import {message, notification} from "ant-design-vue";

const step = ref(0);
const groupPeer = ref('');
const interval_start = ref(1);
const interval_end = ref(2);
const time_range = ref([0, 24]);
const targetKeys = ref([]);
const selectedKeys = ref([]);


const page = usePage()
let accounts = ref(page.props.accounts.map(item => {
    return {
        key: item.account_id,
        title: item.first_name,
        description: item.username,
        disabled: item.status == 0,
    }
}));

const beforeUpload = file => {
    const isExcel = file.type === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' ||
        file.type === 'application/vnd.ms-excel';
    if (!isExcel) {
        message.error(`${file.name}不是excel文件`);
        return false;
    }

    if (!groupPeer.value.length) {
        message.error(`请填写群组名称`);
        return false;
    }

    if (!targetKeys.value.length) {
        message.error(`请选择发送账号`);
        return false;
    }

    return isExcel;
};

const id = ref(0);

const handleFileChange = info => {
    if (info.file.status !== 'uploading') {}

    if (info.file.status === 'done') {
        message.success(`${info.file.name} 上传成功`);
        if (info.file.response && info.file.response.data.id) {
            id.value = info.file.response.data.id
        }
    } else if (info.file.status === 'error') {
        if (info.file.response && info.file.response.message) {
            message.error(`上传失败: ${info.file.response.message} `);
        } else {
            message.error(`${info.file.name} 上传失败`);
        }
    }
};

const getXSRFToken = () => {
    const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : null;
};
const headers = {
    'X-Xsrf-Token': getXSRFToken()
}


const loading = ref(false);
const importRecord = async (id) => {
    try {
        loading.value = true;
        let response = await axios.get(route('admin.task.group_invite.import_record', {id}));
        loading.value = false;
        if (response.data.code === 0) {
            message.success(response.data.msg);
            router.visit(route('admin.task.group_invite'))
        } else {
            notification.error({
                message: '操作失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        loading.value = false;
        console.error(e);
    }
}
</script>

