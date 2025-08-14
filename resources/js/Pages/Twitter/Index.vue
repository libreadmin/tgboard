<template>
    <DashboardLayout>
        <Head title="Bot"/>

        <div :style="{ margin: '16px', padding: '24px', background: '#fff'}">
            <a-form
                name="form_context"
                :model="queryFormState"
                :style="{marginBottom: '16px', marginTop: '16px'}"
                @finish="onSearch"
            >
                <a-row :gutter="[4,4]">
                    <a-col>
                        <a-input name="twitter_id"
                                 v-model:value="queryFormState.twitter_id"
                                 placeholder="twitter id"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-input name="name"
                                 v-model:value="queryFormState.name"
                                 placeholder="Name"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-input name="nickname"
                                 v-model:value="queryFormState.nickname"
                                 placeholder="Nickname"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-button type="primary" html-type="submit">
                            搜索
                        </a-button>
                    </a-col>
                    <a-col>
                        <a-button type="primary" target="_blank" :href="route('auth.x')">新增</a-button>
                    </a-col>
                </a-row>
            </a-form>


            <a-table
                :dataSource="items"
                :columns="columns"
                :pagination="false"
            >
                <template #bodyCell="{ column, text, index, record }">
                    <template v-if="column.key === 'nickname'">
                        @{{ text }}
                    </template>

                    <template v-if="column.key === 'avatar'">
                        <a-avatar :src="record.avatar" />
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-button type="link" @click="postTestTweet(record)">发送测试推文</a-button>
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
import {reactive, ref, createVNode, onMounted, h} from 'vue';
import {Modal, message, notification} from 'ant-design-vue';
import {ExclamationCircleOutlined, PauseCircleOutlined, PlayCircleOutlined} from '@ant-design/icons-vue';

defineProps({data: Object})

const page = usePage();
const items = ref(page.props.data.data.map(item => {
    return {...item, login_state: -1, logining: false}
}));

const columns = [
    {
        title: 'ID',
        dataIndex: 'id',
        key: 'id',
    },
    {
        title: 'Avatar',
        dataIndex: 'avatar',
        key: 'avatar',
    },
    {
        title: 'Twitter Id',
        dataIndex: 'twitter_id',
        key: 'twitter_id',
    },
    {
        title: 'Nickname',
        dataIndex: 'nickname',
        key: 'nickname',
    },
    {
        title: 'Name',
        dataIndex: 'name',
        key: 'name',
    },
    {
        title: '操作',
        key: 'action',
    },
];

const onPageChange = (pageNumber) => {
    router.visit(route('admin.twitter.index', {...objectFilter(queryFormState), page: pageNumber}))
};

const queryFormState = reactive({
    twitter_id: page.props.query.twitter_id ? page.props.query.twitter_id : null,
    name: page.props.query.name ? page.props.query.name : null,
    nickname: page.props.query.nickname ? page.props.query.nickname : null,
    email: page.props.query.email ? page.props.query.email : null,
});
const objectFilter = (v) => Object.entries({...v}).reduce((a, [k, v]) => (v === '' ? a : (a[k] = v, a)), {});
const onSearch = () => {
    router.visit(route('admin.twitter.index', {...objectFilter(queryFormState)}))
};

const postTestTweet = (record) => {
    Modal.confirm({
        title: '发送测试推文?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '发送测试推文',
        async onOk() {
            let response = await axios.post(route('admin.twitter.helloworld'), {...record});
            if (response.data.code === 0) {
                message.success(response.data.msg);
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

