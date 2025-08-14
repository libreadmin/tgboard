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
                    <a-descriptions-item label="总数">{{task.records_count}}</a-descriptions-item>
                    <a-descriptions-item label="成功数">
                        <a-typography-text type="success">{{task.success_count}}</a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="失败数">
                        <a-typography-text type="danger">{{task.fail_count}}</a-typography-text>
                    </a-descriptions-item>
                    <a-descriptions-item label="执行时间段">{{task.start_hour}}:00 - {{task.end_hour}}:00</a-descriptions-item>
                    <a-descriptions-item label="执行间隔">{{task.interval_start}} - {{task.interval_end}}</a-descriptions-item>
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
                            name="status"
                            allow-clear
                            v-model:value="formState.status"
                            placeholder="状态"
                            style="width: 100%"
                        >
                            <a-select-option value="0">未执行</a-select-option>
                            <a-select-option value="1">成功</a-select-option>
                            <a-select-option value="99">失败</a-select-option>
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
                    <template v-if="column.key === 'status'">
                        <span v-if="record.status == 0"></span>
                        <span v-if="record.status == 1">成功</span>
                        <span v-if="record.status == 99">
                            <a-tooltip :title="record.error">
                            失败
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
        title: '邀请账号',
        dataIndex: 'account_id',
        key: 'account_id',
    },
    {
        title: '被邀请账号',
        dataIndex: 'invite_account',
        key: 'invite_account',
    },
    {
        title: '邀请时间',
        dataIndex: 'run_time',
        key: 'run_time',
    },
    {
        title: '状态',
        dataIndex: 'status',
        key: 'status',
    },
    {
        title: '导入时间',
        dataIndex: 'created_at',
        key: 'created_at',
    },
];

const onPageChange = (pageNumber) => {
    router.visit(route('admin.task.group_invite.record_list', {...objectFilter(formState), 'id': task.id, page: pageNumber}))
};

const formState = reactive({
    account_id: page.props.query.account_id ? page.props.query.account_id : null,
    status: page.props.query.status ? page.props.query.status : null,
});
const objectFilter = (v) => Object.entries({...v}).reduce((a, [k, v]) => (v === '' ? a : (a[k] = v, a)), {});
const onSearch = () => {
    router.visit(route('admin.task.group_invite.record_list', {...objectFilter(formState), 'id': task.id}))
};

const back = () => {
    window.history.back();
}

const starting = ref(false);
const startTask = async (id) => {
    try {
        starting.value = true;
        let response = await axios.post(route('admin.task.group_invite.start', {id}));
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
        let response = await axios.post(route('admin.task.group_invite.stop', {id}));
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
        let response = await axios.patch(route('admin.task.group_invite.update'), {...editFormState.value, accounts: targetKeys.value});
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

