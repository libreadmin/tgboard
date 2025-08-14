<template>
    <DashboardLayout>
        <Head title="Account"/>

        <div :style="{ margin: '16px', padding: '24px', background: '#fff'}">
            <a-form
                name="form_context"
                :model="queryFormState"
                :style="{marginBottom: '16px', marginTop: '16px'}"
                @finish="onSearch"
            >
                <a-row :gutter="[4,4]">
                    <a-col>
                        <a-input name="account_id"
                                 v-model:value="queryFormState.account_id"
                                 placeholder="Account Id"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-input name="first_name"
                                 v-model:value="queryFormState.first_name"
                                 placeholder="First Name"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-input name="username"
                                 v-model:value="queryFormState.username"
                                 placeholder="Username"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-input name="phone"
                                 v-model:value="queryFormState.phone"
                                 placeholder="Phone"
                                 allow-clear/>
                    </a-col>
                    <a-col>
                        <a-button type="primary" html-type="submit">
                            搜索
                        </a-button>
                    </a-col>
                    <a-col>
                        <a-button :loading="loading" @click="getQrCode()">新增普通账号</a-button>
                    </a-col>
                </a-row>
            </a-form>

            <a-table
                :dataSource="items"
                :columns="columns"
                :pagination="false"
            >
                <template #bodyCell="{ column, text, record, index }">
                    <template v-if="column.key === 'username'">
                        <template v-if="text">
                            @{{ text }}
                        </template>
                    </template>

                    <template v-if="column.key === 'status'">
                        <a-typography-text v-if="record.status == 0" type="danger">已停用</a-typography-text>
                        <a-typography-text v-else-if="record.status == 1">正常</a-typography-text>
                    </template>

                    <template v-if="column.key === 'login_state'">
                        <a-spin v-if="record.login_state === -1" />
                        <a-typography-text v-else-if="record.login_state === 1" >已登陆</a-typography-text>
                        <a-typography-text v-else type="danger">未登陆</a-typography-text>
                    </template>

                    <template v-if="column.key === 'running_state'">
                        <a-typography-text v-if="record.running_state === 1" >
                            在线
                            <a-button shape="circle" type="link" danger
                                      @click="stopProcess(record.account_id, index)"
                                      size="small" :icon="h(PauseCircleOutlined)" >
                                停止
                            </a-button>
                        </a-typography-text>
                        <a-typography-text v-else type="danger">
                            离线
                            <a-button shape="circle" type="link"
                                  @click="startProcess(record.account_id, index)"
                                  size="small" :icon="h(PlayCircleOutlined)" >
                                启动
                            </a-button>
                        </a-typography-text>
                    </template>

                    <template v-if="column.key === 'action'">
                        <a-button type="link" size="small" @click="edit(record, index)">编辑</a-button>
                        <a-button type="link" size="small" :disabled="record.login_state !== 1" :href="route('admin.dialog', {type: 'user', id: record.account_id})">详情</a-button>
                        <a-button type="link" size="small" :loading="record.logining" :disabled="record.login_state !== 0" @click="getQrCode(record.account_id, index)">登录</a-button>
                        <a-button type="link" size="small" :disabled="record.login_state !== 1" @click="logout(record, index)">退出</a-button>
                        <a-button type="link" size="small" @click="resetWorker(record, index)">重置服务</a-button>
                        <a-button type="link" :disabled="record.login_state === 1" @click="deleteAccount(record)" danger>删除</a-button>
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


        <a-modal v-model:open="openQrModal" :footer="null" :width="340" :maskClosable="false">
            <a-typography-paragraph >使用 TG APP 扫码登陆</a-typography-paragraph>
            <a-qrcode
                :size="300"
                error-level="Q"
                :value="qrcode.link"
            />
        </a-modal>


        <a-modal
            v-model:open="openEditModal"
            title="账号"
            @ok="saveAccount"
        >
            <template #footer>
                <a-button key="back" @click="openEditModal=false" :disabled="saving">取消</a-button>
                <a-button key="submit" type="primary" :loading="saving" @click="saveAccount">确定</a-button>
            </template>

            <a-divider :style="{marginBottom: '0'}"/>

            <a-row>
                <a-col :span="24" :style="{marginTop: '8px'}">
                    <a-form ref="formRef" layout="vertical" :model="formState">
                        <a-form-item label="状态" name="status">
                            <a-switch v-model:checked="formState.status" checked-children="启用"
                                      un-checked-children="停用"/>
                        </a-form-item>
                    </a-form>
                </a-col>
            </a-row>
        </a-modal>

        <a-modal
            v-model:open="open2FaModal"
            title="输入二次密码"
            @ok="send2Fa"
            :maskClosable="false"
        >
            <template #footer>
                <a-button key="back" :disabled="saving2Fa"  @click="open2FaModal=false">取消</a-button>
                <a-button key="submit" type="primary" :loading="saving2Fa" @click="send2Fa">确定</a-button>
            </template>
            <a-divider :style="{marginBottom: '0'}"/>
            <a-row>
                <a-col :span="24" :style="{marginTop: '8px'}">
                    <a-form ref="twoFaFormRef" layout="vertical" :model="twoFaFormState">
                        <a-form-item label="二次验证密码" name="password"
                                     :rules="[{ required: true, 'message': '必填'}]">
                            <a-input v-model:value="twoFaFormState.password" placeholder="二次验证密码"/>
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
import {reactive, ref, createVNode, onMounted, h} from 'vue';
import {ExclamationCircleOutlined, PauseCircleOutlined, PlayCircleOutlined} from '@ant-design/icons-vue';
import {Modal, message, notification} from 'ant-design-vue';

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
        title: 'Account ID',
        dataIndex: 'account_id',
        key: 'account_id',
    },
    {
        title: 'FirstName',
        dataIndex: 'first_name',
        key: 'first_name',
    },
    {
        title: 'Username',
        dataIndex: 'username',
        key: 'username',
    },
    {
        title: '手机号',
        dataIndex: 'phone',
        key: 'phone',
    },
    {
        title: '状态',
        dataIndex: 'status',
        key: 'status',
    },
    {
        title: '登陆状态',
        dataIndex: 'login_state',
        key: 'login_state',
    },
    {
        title: '运行状态',
        dataIndex: 'running_state',
        key: 'running_state',
    },
    {
        title: '操作',
        key: 'action',
    },
];

const onPageChange = (pageNumber) => {
    router.visit(route('admin.account', {...objectFilter(queryFormState), page: pageNumber}))
};

const queryFormState = reactive({
    account_id: page.props.query.account_id ? page.props.query.account_id : null,
    phone: page.props.query.phone ? page.props.query.phone : null,
    first_name: page.props.query.first_name ? page.props.query.first_name : null,
    username: page.props.query.username ? page.props.query.username : null,
    status: page.props.query.status ? page.props.query.status : null,
});
const objectFilter = (v) => Object.entries({...v}).reduce((a, [k, v]) => (v === '' ? a : (a[k] = v, a)), {});
const onSearch = () => {
    router.visit(route('admin.account', {...objectFilter(queryFormState)}))
};

const qrcode = ref({link: '', expiry: 0});
const openQrModal = ref(false);
const openEditModal = ref(false);
const saving = ref(false);
const editModel = ref({});
const formRef = ref();
let formState = ref({
    id: 0,
    status: false,
    _index: -1
});


const edit = (item, index) => {
    if (item) {
        editModel.value = item;
        formState.value = {...item, status: item.status == 1, _index: index}
    } else {
        editModel.value = {};
        formState.value = {
            id: 0,
            status: false,
            _index: -1
        }
    }
    openEditModal.value = true;
};

const saveAccount = async () => {
    try {
        let values = await formRef.value.validateFields();
        saving.value = true;
        let response = await axios.post(route('admin.account.save'), {...editModel.value, ...values});
        saving.value = false;
        if (response.data.code === 0) {
            message.success(response.data.msg);
            openEditModal.value = false;
            if (formState.value._index >= 0) {
                items.value[formState.value._index].status = formState.value.status;
            }
            window.location.reload();
        } else {
            notification.error({
                message: '保存失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        saving.value = false;
        console.error(e);
    }
}

const loading = ref(false);
const getQrCode = async (tg_id, idx) => {
    let account_id  = tg_id ? tg_id : 0;
    let is_new = !account_id;
    try {
        if (items.value[idx]) {
            items.value[idx].logining = true;
        } else {
            loading.value=true;
        }
        let response = await axios.get(route('admin.account.qr_login', {accountId: account_id, new: is_new}));
        if (items.value[idx]) {
            items.value[idx].logining = false;
        } else {
            loading.value=false;
        }
        if (response.data.code === 0) {
            if (response.data.data.logged_in) {
                queryInfo(account_id);
            } else {
                qrcode.value = response.data.data.qr;
                openQrModal.value = true;
                queryQrLoginState(account_id);
            }
        } else {
            notification.error({
                message: '获取失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        if (items.value[idx]) {
            items.value[idx].logining = false;
        } else {
            loading.value=false;
        }
        console.error(e);
    }
}

const queryQrLoginState = async (tg_id) => {
    let account_id  = tg_id ? tg_id : 0;
    try {
        let response = await axios.get(route('admin.account.qr_login', {
            waitQrCodeOrLogin: true,
            accountId: account_id
        }));
        if (response.data.code === 0) {
            if (response.data.data.logged_in) {
                if (!response.data.data.needs_2fa) {
                    // 登录成功
                    await queryInfo(account_id);
                    const i = items.value.findIndex(item => item.account_id == account_id);
                    if (i) {
                        items.value[i].login_state = 1;
                    }
                } else {
                    openQrModal.value = false;
                    open2FaModal.value = true;
                    twoFaAccount.value = account_id;
                }
            } else {
                // 超时
                qrcode.value = response.data.data.qr;
                if (openQrModal.value) {
                    queryQrLoginState(account_id);
                }
            }
        } else {
            notification.error({
                message: '获取失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}

const queryInfo = async (tg_id) => {
    let account_id  = tg_id ? tg_id : 0;
    try {
        let response = await axios.get(route('admin.account.info', {account_id: account_id}));
        if (response.data.code === 0) {
            notification.info({
                message: '登陆成功',
            });
            openQrModal.value = false;
            window.location.reload();
        } else {
            notification.error({
                message: '获取失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        console.error(e);
    }
}


const isLogin = async (account_id, idx) => {
    let response = await axios.get(route('admin.account.is_login', {account_id: account_id}));
    if (response.data.code === 0) {
        if (response.data.data !== false) {
            items.value[idx].login_state = 1;
            return;
        }
    }
    items.value[idx].login_state = 0;
    return false;
}

const isRunning = async (account_id, idx) => {
    let response = await axios.get(route('admin.dialog.process.running', {type: 'user', id: account_id}));
    if (response.data.code === 0) {
        if (response.data.data !== false) {
            items.value[idx].running_state = 1;
            return;
        }
    }
    items.value[idx].running_state = 0;
    return false;
}

const stopProcess =  async (account_id, idx) => {
    let response = await axios.get(route('admin.dialog.process.stop', {type: 'user', id: account_id}));
    if (response.data.code === 0) {
        notification.success({
            message: response.data.msg,
        });
        isRunning(account_id, idx)
    } else {
        notification.error({
            message: '请求失败',
            description: response.data.msg,
        });
    }
}

const startProcess =  async (account_id, idx) => {
    let response = await axios.get(route('admin.dialog.process.start', {type: 'user', id: account_id}));
    if (response.data.code === 0) {
        notification.success({
            message: response.data.msg,
        });
        isRunning(account_id, idx)
    } else {
        notification.error({
            message: '请求失败',
            description: response.data.msg,
        });
    }
}

for (let i = 0; i < items.value.length; i++) {
    if (items.value[i].status === 1) {
        isLogin(items.value[i].account_id, i)
    } else {
        items.value[i].login_state = 0;
    }

    isRunning(items.value[i].account_id, i)
}


const open2FaModal = ref(false);
const twoFaFormRef = ref();
const saving2Fa = ref(false);
const twoFaAccount = ref(0);
let twoFaFormState = ref({
    password: '',
});
const send2Fa = async () => {
    try {
        await twoFaFormRef.value.validateFields();
        saving2Fa.value = true;
        let response = await axios.post(route('admin.account.complete2falogin'),{...twoFaFormState.value, accountId: twoFaAccount.value});
        saving2Fa.value = false;
        if (response.data.code === 0) {
            notification.info({
                message: '登陆成功',
            });
            await queryInfo(twoFaAccount.value);
            open2FaModal.value = false;
        } else {
            notification.error({
                message: '请求失败',
                description: response.data.msg,
            });
        }
    } catch (e) {
        saving2Fa.value = false;
        console.error(e);
    }
}


const logout = (record, index) => {
    Modal.confirm({
        title: '退出登陆?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '确定退出, 退出后正在进行的任务都会失败',
        async onOk() {
            let response = await axios.post(route('admin.account.logout'), {accountId: record.account_id});
            if (response.data.code === 0) {
                message.success(response.data.msg);
                items.value[index].login_state = 0;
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

const resetWorker = (record, index) => {
    Modal.confirm({
        title: '重置服务?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '重置后需要重新登陆',
        async onOk() {
            let response = await axios.post(route('admin.account.reset_account'), {accountId: record.account_id});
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

const deleteAccount = (record) => {
    Modal.confirm({
        title: '删除用户?',
        icon: createVNode(ExclamationCircleOutlined),
        content: '是否要删除用户',
        async onOk() {
            let response = await axios.delete(route('admin.account.delete', {id: record.id}));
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

