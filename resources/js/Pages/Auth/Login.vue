<template>
    <LoginLayout>
        <Head title="Login"/>

        <a-row :style="{minHeight: '100vh'}">
            <a-col :span="0" :md="{ span: 14 }" class="img-bg" :style="{display:'flex', flexDirection: 'column'}">
                <div :style="{display: 'flex', flex: 1, justifyContent: 'center', alignItems: 'center'}">
                    <img :style="{width: '400px'}" src="../../../images/logo.png">
                </div>
            </a-col>
            <a-col :span="24" :md="{ span: 10 }"
                   :style="{backgroundColor:'white', display: 'flex', flexDirection: 'column', justifyContent: 'center', alignItems: 'center'}">
                <a-typography-title :level="4" :style="{marginBottom: '16px'}">TG Board Master</a-typography-title>
                <a-card
                    :bordered="false"
                    :style="{minWidth: '400px', boxShadow: 'none'}">
                    <a-form
                        :model="formState"
                        name="normal_login"
                        layout="vertical"
                        class="login-form"
                        @finish="onFinish"
                        @finishFailed="onFinishFailed"
                    >
                        <a-form-item
                            label="email"
                            name="email"
                            :rules="[{ required: true, message: 'email' }]"
                        >
                            <a-input v-model:value="formState.email">
                                <template #prefix>
                                    <UserOutlined class="site-form-item-icon"/>
                                </template>
                            </a-input>
                        </a-form-item>

                        <a-form-item
                            label="password"
                            name="password"
                            :rules="[{ required: true, message: 'password' }]"
                        >
                            <a-input-password v-model:value="formState.password">
                                <template #prefix>
                                    <LockOutlined class="site-form-item-icon"/>
                                </template>
                            </a-input-password>
                        </a-form-item>

                        <a-form-item>
                            <a-form-item name="remember" no-style>
                                <a-checkbox v-model:checked="formState.remember">Remember Me</a-checkbox>
                            </a-form-item>
                        </a-form-item>

                        <a-form-item>
                            <a-button :disabled="disabled" type="primary" html-type="submit">
                                Login
                            </a-button>
                        </a-form-item>
                    </a-form>
                </a-card>
            </a-col>
        </a-row>
    </LoginLayout>

</template>
<script setup>
import {reactive} from 'vue';
import {Head, router} from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import LoginLayout from '../../Layouts/LoginLayout.vue';
import {LockOutlined, UserOutlined} from '@ant-design/icons-vue';

const formState = reactive({
    mobile: '',
    password: '',
    remember: true,
});
const onFinish = values => {
    router.post(route('admin.auth'), formState)
};
const onFinishFailed = errorInfo => {
    console.log('Failed:', errorInfo);
};
</script>

<style scoped>
.img-bg {
    background-size: contain;
    background-repeat: no-repeat;
    background-position: center;
    background-color: #B3E6FF;
}

</style>
