<template>
    <Index>
        <a-list item-layout="horizontal" :data-source="listData">
            <template #renderItem="{ item }">
                <template v-if="item.type === 'supergroup' || item.type === 'channel' || item.type === 'chat'">
                    <a-list-item>
                        <template #actions>
                            <a-button type="link" :href="route('admin.dialog.room', {'id': id, 'type': type, 'dialog_id': item.bot_api_id})">
                                <WechatOutlined /> Chat
                            </a-button>
                        </template>
                        <a-list-item-meta>
                            <template #title>
                                <a :href="route('admin.dialog.room', {'id': id, 'type': type, 'dialog_id': item.bot_api_id})">
                                    <span style="margin-right: 4px">{{item.Chat.title}}</span>
                                </a>
                                <a-tag color="#2db7f5">{{item.Chat.participants_count}}</a-tag>
                                <a-tag color="#55acee">{{item.type}}</a-tag>
                            </template>
                            <template #description>
                                <a-space>
                                    <div v-if="item.Chat.id">
                                        <a-typography-text  type="secondary" copyable>{{ item.Chat.id }}
                                        </a-typography-text>
                                    </div>
                                    <template v-if="item.Chat.username">
                                        <a-divider type="vertical" />
                                        <div >
                                            <a-typography-text type="secondary" copyable>@{{ item.Chat.username }}
                                            </a-typography-text>
                                        </div>
                                    </template>
                                </a-space>
                            </template>
                        </a-list-item-meta>
                    </a-list-item>
                </template>
                <template v-else-if="item.type === 'user' || item.type === 'bot'">
                    <a-list-item>
                        <template #actions>
                            <a-button type="link" :href="route('admin.dialog.room', {'id': id, 'type': type, 'dialog_id': item.bot_api_id})">
                                <WechatOutlined /> Chat
                            </a-button>
                        </template>
                        <a-list-item-meta>
                            <template #title>
                                <a :href="route('admin.dialog.room', {'id': id, 'type': type, 'dialog_id': item.bot_api_id})">
                                    <span style="margin-right: 4px">{{ item.User.deleted ? 'Deleted Account' : item.User.first_name }}</span>
                                </a>
                                <a-tag color="#55acee">{{item.type}}</a-tag>
                            </template>
                            <template #description>
                                <a-space>
                                    <div v-if="item.User.id">
                                        <a-typography-text  type="secondary" copyable>{{ item.User.id }}
                                        </a-typography-text>
                                    </div>
                                    <template v-if="item.User.username">
                                        <a-divider type="vertical" />
                                        <div >
                                            <a-typography-text type="secondary" copyable>@{{ item.User.username }}
                                            </a-typography-text>
                                        </div>
                                    </template>
                                </a-space>
                            </template>
                        </a-list-item-meta>
                    </a-list-item>
                </template>
                <template v-else>
                    <a-list-item>
                        Unsupported
                    </a-list-item>
                </template>
            </template>
        </a-list>
    </Index>
</template>

<script setup>
import {onMounted, ref} from "vue";
import {usePage} from "@inertiajs/vue3";
import Index from './Index.vue';
import { UserAddOutlined, WechatOutlined} from '@ant-design/icons-vue';

const page = usePage()
const info = page.props.info;
let listData = ref(page.props.data);
const type = page.props.type;
const id = page.props.id;

</script>

<style scoped>

</style>
