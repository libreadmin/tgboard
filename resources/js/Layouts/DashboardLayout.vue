<template>
    <BareLayout>
        <a-layout :style="{ marginLeft: collapsed ? '0' : '200px',  minHeight: '100vh' }">
            <a-layout-header  style="background: #fff; padding: 0; padding-right:16px; line-height: 48px; height: 48px">
                <a-row>
                    <a-col flex="auto">
                        <menu-unfold-outlined
                            v-if="collapsed"
                            class="trigger"
                            @click="toggle_menu"
                        />
                        <menu-fold-outlined
                            v-else class="trigger"
                            @click="toggle_menu"/>
                    </a-col>
                    <a-col>
                        <a-dropdown>
                            <template #overlay>
                                <a-menu>
                                    <a-menu-item key="1">
                                        <Link :href="route('admin.logout')">Logout</Link>
                                    </a-menu-item>
                                </a-menu>
                            </template>
                            <a-button>
                                <UserOutlined/>
                                {{ user.name }}
                            </a-button>
                        </a-dropdown>
                    </a-col>
                </a-row>
            </a-layout-header>

            <a-layout-content>
                <slot/>
            </a-layout-content>
        </a-layout>
    </BareLayout>
</template>

<script setup>
import {useStore} from 'vuex'
import BareLayout from './BareLayout.vue';
import {computed} from 'vue';
import {Link, usePage} from '@inertiajs/vue3'
import { route } from 'ziggy-js';

import {
    UserOutlined,
    MenuUnfoldOutlined,
    MenuFoldOutlined,
} from '@ant-design/icons-vue';

const store = useStore();
const toggle_menu = () => store.commit('toggle_menu');
const collapsed = computed(() => store && store.getters.menu_collapsed);

const page = usePage();
const user = computed(() => page.props.auth.user);
</script>


<style scoped>
.trigger {
    font-size: 18px;
    line-height: 64px;
    padding: 0 24px;
    cursor: pointer;
    transition: color 0.3s;
}

.trigger:hover {
    color: #1890ff;
}

.site-layout .site-layout-background {
    background: #fff;
}
</style>
