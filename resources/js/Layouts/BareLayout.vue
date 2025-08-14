<template>
    <a-config-provider>
        <a-layout has-sider>

            <a-layout-sider
                :style="{ overflow: 'auto', height: '100vh', position: 'fixed', left: 0, top: 0, bottom: 0 }"
                v-model:collapsed="collapsed"
                :trigger="null"
                breakpoint="lg"
                collapsed-width="0"
                collapsible>

                <Link :href="route('admin.dashboard')">
                    <a-typography-title
                        :style="{color: '#fff', paddingLeft: '24px', marginTop:'0px'}">
                        <a-typography-text  :style="{color: '#fff', paddingLeft: '12px', fontSize: '20px'}">
                            <img style="width: 24px" src="../../images/logo-128.png">
                            TG Board
                        </a-typography-text>
                    </a-typography-title>
                </Link>

                <a-menu preserve-state mode="inline" theme="dark" :selectedKeys="constselectedKeys"
                        :openKeys="openKeys">
                    <template v-for="(item, index ) in menu">

                        <a-menu-item v-if="!item.children" :key="item.id">
                            <font-awesome-icon :icon="item.icon_name"/>
                            <Link :href="route(item.name)" style="margin-left: 8px">
                                {{ item.display_name }}
                            </Link>
                        </a-menu-item>

                        <a-menu-item v-else-if="item.children.length == 0" :key="item.id">
                            <font-awesome-icon :icon="item.icon_name"/>
                            {{ item.display_name }}
                        </a-menu-item>

                        <a-sub-menu v-else :key="item.id">
                            <template #title>
                                <font-awesome-icon :icon="item.icon_name" style="margin-right: 8px"/>
                                <span>{{ item.display_name }}</span>
                            </template>
                            <a-menu-item v-for="sub in item.children" :key="sub.id">
                                <Link :href="route(sub.name)">
                                    {{ sub.display_name }}
                                </Link>
                            </a-menu-item>
                        </a-sub-menu>

                    </template>
                </a-menu>
            </a-layout-sider>

            <slot/>
        </a-layout>
    </a-config-provider>
</template>

<script setup>
import {useStore} from 'vuex';
import {ref, computed, watch, onMounted, h} from 'vue';
import {Link, usePage} from '@inertiajs/vue3'
import {message} from 'ant-design-vue';
import {router} from '@inertiajs/vue3';

const {url} = usePage()
const page = usePage()
if (page.props.flash.message) {
    message.info(page.props.flash.message);
}

const menu = page.props.menu;
const site_title = page.props.site_title;
const menuSelected = page.props.menuSelected;
const constselectedKeys = [menuSelected.selected]
const openKeys = [menuSelected.selected_parent]

const store = useStore();

router.on('error', (errors) => {
    Object.values(errors.detail.errors).forEach(v => {
        message.error(v);
    })
})

const collapsed = computed(() => store && store.getters.menu_collapsed)

</script>

<style lang="scss" scoped>
.site-layout .site-layout-background {
    background: #fff;
}

.menu {
    text-align: center;
    color: rgba(255, 255, 255, 0.8);
    margin-bottom: 8px;

    .block {
        border-radius: 4px;
        cursor: pointer;
    }

    .ant-typography {
        color: rgba(255, 255, 255, 0.8);
    }
}

.menu.active {
    color: white;

    .block {
        background: rgba(0, 0, 0, 0.2);
    }

    .ant-typography {
        color: white;
    }
}

.menu-link {
    padding: 16px 16px;
    display: block;
    color: black;

    &.active {
        background-color: #ebf1ff;
        color: #1677ff;
    }
}
</style>
