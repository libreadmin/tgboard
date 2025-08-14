<template>
    <DashboardLayout>
        <Head title="Task"/>

        <div :style="{ margin: '16px', padding: '24px', background: '#fff'}">
            <a-form
                name="form_context"
                :model="queryFormState"
                :style="{marginBottom: '16px', marginTop: '16px'}"
                @finish="onSearch"
            >
                <a-row :gutter="[4,4]">
                    <a-col>
                        <a-input name="group"
                                 v-model:value="queryFormState.group"
                                 placeholder="群组"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-input name="Name"
                                 v-model:value="queryFormState.name"
                                 placeholder="任务名称"
                                 allow-clear/>
                    </a-col>

                    <a-col>
                        <a-button type="primary" html-type="submit">
                            搜索
                        </a-button>
                    </a-col>
                    <a-col>
                        <a-button type="primary" ghost :href="route('admin.task.group_invite.add')">新增
                            <template #icon>
                                <PlusOutlined />
                            </template>
                        </a-button>
                    </a-col>

                    <a-col>
                        <a-button type="primary" ghost :href="route('admin.task.group_invite.template')">模版下载
                            <template #icon>
                                <DownloadOutlined />
                            </template>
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

                    <template v-if="column.key === 'interval'">
                        <a-space>
                            {{record.interval_start}} - {{record.interval_end}}
                        </a-space>
                    </template>

                    <template v-if="column.key === 'records_count'">
                        <a-space>
                        {{ text }} / {{record.invite_count}}
                        <a-progress type="circle" :status="record.process_status === 3 ? 'exception' : '' " :percent="record.process_status === 2 ? 100 : 100 * record.send_count/record.records_count" :size="15" />
                        </a-space>
                    </template>

                    <template v-if="column.key === 'time_range'">
                        <a-space>
                            {{ record.start_hour }}:00 - {{record.end_hour}}:00
                        </a-space>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-button type="link" :disabled="!(record.process_status === 0 || record.process_status === 3)" :loading="record.starting" size="small" @click="startTask(record.id, index)">启动</a-button>
                        <a-button type="link" :disabled="record.process_status !== 1" :loading="record.stopping" danger size="small" @click="stopTask(record.id, index)">停止</a-button>
                        <a-button type="link" :href="route('admin.task.group_invite.record_list', {'id': record.id})">详细</a-button>
                        <a-button type="link" :disabled="record.process_status === 1" @click="deleteTask(record)" danger>删除</a-button>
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
    </DashboardLayout>
</template>


<script setup>
import {Head, usePage, router} from '@inertiajs/vue3';
import DashboardLayout from '../../Layouts/DashboardLayout.vue';
import {reactive, ref, createVNode, onMounted} from 'vue';
import {Modal, message, notification} from 'ant-design-vue';
import { DownloadOutlined, PlusOutlined,ExclamationCircleOutlined} from '@ant-design/icons-vue';
defineProps({data: Object})

const page = usePage();
const items = ref(page.props.data.data.map(item => {return {...item, login_state: -1, logining: false}}));

const columns = [
    {
        title: 'ID',
        dataIndex: 'id',
        key: 'id',
    },
    {
        title: '群组',
        dataIndex: 'group',
        key: 'group',
    },
    {
        title: '任务名称',
        dataIndex: 'name',
        key: 'name',
    },
    {
        title: '执行时间段',
        dataIndex: 'time_range',
        key: 'time_range',
    },
    {
        title: '邀请总数',
        dataIndex: 'records_count',
        key: 'records_count',
    },
    {
        title: '任务实际开始时间',
        dataIndex: 'start_time',
        key: 'start_time',
    },
    {
        title: '导入时间',
        dataIndex: 'created_at',
        key: 'created_at',
    },
    {
        title: '操作',
        key: 'action',
    },
];


const startTask = async (id, idx) => {
    try {
        items.value[idx].starting = true;
        let response = await axios.post(route('admin.task.group_invite.start', {id}));
        items.value[idx].starting = false;
        if (response.data.code === 0) {
            items.value[idx].process_status = 1;
        } else {
            notification.error({
                message: '操作失败',
                description: response.data.msg,
            });
        }
        return false;
    } catch (e) {
        items.value[idx].starting = false;
        console.error(e);
    }
}

const stopTask = async (id, idx) => {
    try {
        items.value[idx].stopping = true;
        let response = await axios.post(route('admin.task.group_invite.stop', {id}));
        items.value[idx].stopping = false;
        if (response.data.code === 0) {
            items.value[idx].process_status = 0;
        } else {
            notification.error({
                message: '操作失败',
                description: response.data.msg,
            });
        }
        return false;
    } catch (e) {
        items.value[idx].stopping = false;
        console.error(e);
    }
}


const onPageChange = (pageNumber) => {
    router.visit(route('admin.task.group_invite', {...objectFilter(queryFormState), page: pageNumber}))
};

const queryFormState = reactive({
    name: page.props.query.name ? page.props.query.name : null,
    group: page.props.query.group ? page.props.query.group : null,
});
const objectFilter = (v) => Object.entries({...v}).reduce((a, [k, v]) => (v === '' ? a : (a[k] = v, a)), {});
const onSearch = () => {
    router.visit(route('admin.task.group_invite', {...objectFilter(queryFormState)}))
};

const deleteTask = (record) => {
    Modal.confirm({
        title: '删除任务?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '是否要删除任务',
        async onOk() {
            let response = await axios.delete(route('admin.task.group_invite.delete', {id: record.id}));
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

