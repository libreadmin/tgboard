<template>
    <DashboardLayout>
        <Head title="List"/>

        <div :style="{ margin: '16px', padding: '24px', background: '#fff'}">

            <a-page-header
                class="demo-page-header"
                style="border: 1px solid rgb(235, 237, 240)"
                :title="task.name"
                :sub-title="task.group"
                @back="back"
            >
                <a-descriptions size="small" :column="3">
                    <a-descriptions-item label="总条数">{{task.records_count}}</a-descriptions-item>
                    <a-descriptions-item label="成功条数">
                        <a-typography-text type="success">{{task.send_count}}</a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="失败条数">
                        <a-typography-text type="danger">{{task.fail_count}}</a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="执行时段">{{task.start_hour}}:00 - {{task.end_hour}}:00</a-descriptions-item>
                    <a-descriptions-item label="执行间隔">{{task.interval_start}} - {{task.interval_end}} 秒</a-descriptions-item>
                </a-descriptions>

                <template #extra>
                    <a-button type="link" :disabled="!(task.process_status === 0 || task.process_status === 3)" :loading="starting" size="small" @click="startTask(task.id)">启动</a-button>

                    <a-button type="link" :disabled="!(task.process_status === 0 || task.process_status === 3)" size="small" @click="editTask">编辑</a-button>

                    <a-button type="link" :disabled="task.process_status !== 1" :loading="stopping" danger size="small" @click="stopTask(task.id)">停止</a-button>
                </template>

            </a-page-header>

            <a-form
                name="form_context"
                :model="formState"
                :style="{marginBottom: '16px', marginTop: '16px'}"
                @finish="onSearch"
            >
                <a-row :gutter="[4,4]">
                    <a-col>
                        <a-input name="account_id"
                                 v-model:value="formState.account_id"
                                 placeholder="Account Id"
                                 allow-clear/>
                    </a-col>
                    <a-col :span="4">
                        <a-select
                            name="is_send"
                            allow-clear
                            v-model:value="formState.is_send"
                            placeholder="状态"
                            style="width: 100%"
                        >
                            <a-select-option value="0">未发送</a-select-option>
                            <a-select-option value="1">已发送</a-select-option>
                            <a-select-option value="99">发送失败</a-select-option>
                        </a-select>
                    </a-col>
                    <a-col :span="4">
                        <a-select
                            name="message_type"
                            allow-clear
                            v-model:value="formState.message_type"
                            placeholder="类型"
                            style="width: 100%"
                        >
                            <a-select-option value="0">文本</a-select-option>
                            <a-select-option value="1">文件</a-select-option>
                            <a-select-option value="2">照片</a-select-option>
                            <a-select-option value="3">视频</a-select-option>
                            <a-select-option value="4">Gif</a-select-option>
                            <a-select-option value="5">音频</a-select-option>
                        </a-select>
                    </a-col>
                    <a-col>
                        <a-button html-type="submit">
                            搜索
                        </a-button>
                    </a-col>
                </a-row>
            </a-form>

            <a-table
                :dataSource="items"
                :columns="columns"
                :pagination="false"
            >
                <template #bodyCell="{ column, text, index, record }">
                    <template v-if="column.key === 'message_type'">
                        <span v-if="record.message_type == 0">文本</span>
                        <span v-if="record.message_type == 1">文件</span>
                        <span v-if="record.message_type == 2">照片</span>
                        <span v-if="record.message_type == 3">视频</span>
                        <span v-if="record.message_type == 4">Gif</span>
                        <span v-if="record.message_type == 5">音频</span>
                    </template>

                    <template v-if="column.key === 'is_send'">
                        <span v-if="record.is_send == 0"></span>
                        <span v-if="record.is_send == 1">发送成功</span>
                        <span v-if="record.is_send == 99">
                            <a-tooltip :title="record.error">
                            发送失败
                            </a-tooltip>
                        </span>
                    </template>
                </template>
            </a-table>

            <a-pagination
                :style="{margin: '16px 0'}"
                v-model:current="data.current_page"
                :total="data.total"
                :show-size-changer="false"
                :page-size="data.per_page"
                :show-total="total => `总共 ${total} 条数据`"
                @change="onPageChange"
                show-less-items/>
        </div>

        <a-modal
            width="800px"
            v-model:open="openEditModal"
            title="编辑"
            @ok="saveTask"
            :maskClosable="false"
        >
            <template #footer>
                <a-button key="back"  @click="openEditModal=false">取消</a-button>
                <a-button key="submit" type="primary"  @click="saveTask">确定</a-button>
            </template>
            <a-form ref="editFormRef" layout="vertical"  :model="editFormState">
                <a-form-item label="执行时间段" name="time_range"  :rules="[{ required: true, 'message': '必填'}]">
                    <a-slider dots range max="24" v-model:value="editFormState.time_range" :marks="{ 0: '0:00', 24: '24:00'}" :tip-formatter="(value) => `${value}:00`" tooltip-placement="bottom" />
                </a-form-item>
                <div>
                    <div style="margin-bottom: 8px">发送间隔</div>
                    <a-space>
                        <a-form-item name="interval_start"  :rules="[{ required: true, 'message': '必填'}]">
                            <a-input-number v-model:value="editFormState.interval_start" :min="1">
                            <template #addonAfter>秒</template>
                            </a-input-number>
                        </a-form-item>

                        <a-form-item>
                            -
                        </a-form-item>

                        <a-form-item  name="interval_end"  :rules="[{ required: true, 'message': '必填'}]">
                            <a-input-number v-model:value="editFormState.interval_end" :min="1" >
                                <template #addonAfter>秒</template>
                            </a-input-number>
                        </a-form-item>
                    </a-space>
                </div>

                <div>
                    <div style="margin-bottom: 8px">账号</div>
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
                </div>
            </a-form>
        </a-modal>

    </DashboardLayout>
</template>


<script setup>
import {Head, usePage, router} from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';
import {reactive, ref, createVNode, onMounted} from 'vue';
import {Modal, message, notification} from 'ant-design-vue';
import { ArrowLeftOutlined } from '@ant-design/icons-vue';
defineProps({data: Object, task: Object})

const page = usePage();
const items = ref(page.props.data.data);
const task = page.props.task;

const columns = [
    {
        title: 'ID',
        dataIndex: 'id',
        key: 'id',
    },
    {
        title: 'Account ID',
        dataIndex: 'account_id',
        key: 'account_id',
    },
    {
        title: '消息类型',
        dataIndex: 'message_type',
        key: 'message_type',
    },
    {
        title: '消息内容',
        dataIndex: 'content',
        key: 'content',
    },
    {
        title: '发送时间',
        dataIndex: 'send_time',
        key: 'send_time',
    },
    {
        title: '状态',
        dataIndex: 'is_send',
        key: 'is_send',
    },
    {
        title: '导入时间',
        dataIndex: 'created_at',
        key: 'created_at',
    },
];

const onPageChange = (pageNumber) => {
    console.log(task)
    router.visit(route('admin.task.group_chat.record_list', {...objectFilter(formState), 'id': task.id, page: pageNumber}))
};

const formState = reactive({
    account_id: page.props.query.account_id ? page.props.query.account_id : null,
    message_type: page.props.query.message_type ? page.props.query.message_type : null,
    is_send: page.props.query.is_send ? page.props.query.is_send : null,
});
const objectFilter = (v) => Object.entries({...v}).reduce((a, [k, v]) => (v === '' ? a : (a[k] = v, a)), {});
const onSearch = () => {
    router.visit(route('admin.task.group_chat.record_list', {...objectFilter(formState), 'id': task.id}))
};


const back = () => {
    window.history.back();
}


const starting = ref(false);
const startTask = async (id) => {
    try {
        starting.value = true;
        let response = await axios.post(route('admin.task.group_chat.start', {id}));
        starting.value = false;
        if (response.data.code === 0) {
            notification.success({
                message: '操作成功',
            });
            window.location.reload();
        } else {
            notification.error({
                message: '操作失败',
                description: response.data.msg,
            });
        }
        return false;
    } catch (e) {
        starting.value = false;
        console.error(e);
    }
}

const stopping = ref(false);
const stopTask = async (id) => {
    try {
        stopping.value = true;
        let response = await axios.post(route('admin.task.group_chat.stop', {id}));
        stopping.value = false;
        if (response.data.code === 0) {
            notification.success({
                message: '操作成功',
            });
            window.location.reload();
        } else {
            notification.error({
                message: '操作失败',
                description: response.data.msg,
            });
        }
        return false;
    } catch (e) {
        stopping.value = false;
        console.error(e);
    }
}

let accounts = ref(page.props.accounts.map(item => {
    return {
        key: item.account_id.toString(),
        title: item.first_name,
        description: item.username,
        disabled: item.status == 0,
    }
}));

const targetKeys = ref([]);
const selectedKeys = ref([]);
const openEditModal = ref(false);
const editFormRef = ref();
let editFormState = ref({
    id: task.id,
    time_range: [task.start_hour, task.end_hour],
    interval_start: task.interval_start,
    interval_end: task.interval_end,
});
const editTask = () => {
    openEditModal.value = true;
    targetKeys.value = task.account_ids;
}
const saveTask = async () => {
    try {
        await editFormRef.value.validateFields();
        let response = await axios.patch(route('admin.task.group_chat.update'), {...editFormState.value, accounts: targetKeys.value});
        if (response.data.code === 0) {
            openEditModal.value = false
            notification.success({
                message: '保存成功',
            });
            window.location.reload();
        } else {
            notification.error({
                message: '保存失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

</script>

