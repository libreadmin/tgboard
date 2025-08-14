<template>
    <Index>
        <a-divider></a-divider>
        <a-row align="middle" style="margin-bottom: 40px">
            <a-col flex="200px">
                <a-typography-title :level="5">欢迎消息:</a-typography-title>
            </a-col>
            <a-col flex="auto" style="position:relative;">
                <div ref="welcomeContainer"></div>
                <div style="top:8px;right: 8px;position: absolute;">
                    <a-space>
                        <a-switch v-model:checked="welcome.enabled" checked-children="开" un-checked-children="关"/>
                        <a-button size="small" type="primary" @click="saveWelcomeMessage">save</a-button>
                    </a-space>
                </div>
                <a-typography-text type="secondary" style="font-size: 90%">Send When User Join Channel Or Group</a-typography-text>
            </a-col>
        </a-row>

        <a-row align="middle">
            <a-col flex="200px">
                <a-typography-title :level="5">定时消息:</a-typography-title>
            </a-col>
            <a-col flex="auto" style="position:relative;">
                <div ref="cronContainer"></div>
                <div style="top:8px;right: 8px;position: absolute;">
                    <a-space>
                        <a-select v-model:value="cron.hour" size="small" placeholder="小时">
                            <a-select-option v-for="item in Array.from({ length: 24 }, (_, i) => i)" :value="item">{{item}}</a-select-option>
                        </a-select>

                        <a-select v-model:value="cron.minute" size="small" placeholder="分钟">
                            <a-select-option v-for="item in Array.from({ length: 59 }, (_, i) => i)" :value="item">{{item}}</a-select-option>
                        </a-select>

                        <a-select v-model:value="cron.dialog_id" size="small"  style="width: 170px">
                            <a-select-option v-for="item in dialog_ids" :value="item">{{item}}</a-select-option>
                        </a-select>

                        <a-switch v-model:checked="cron.enabled" checked-children="开" un-checked-children="关"/>
                        <a-button size="small" type="primary" @click="saveCronMessage">save</a-button>
                    </a-space>
                </div>
                <a-typography-text type="secondary" style="font-size: 90%"></a-typography-text>
            </a-col>
        </a-row>
    </Index>
</template>

<script setup>
import {onMounted, ref, reactive} from "vue";
import {router, usePage} from "@inertiajs/vue3";
import Index from './Index.vue';
import {message, notification} from "ant-design-vue";
import Quill, {Parchment} from 'quill';
import 'quill/dist/quill.snow.css';

const page = usePage()
const type = page.props.type;
const id = page.props.id;
const data = page.props.data;
const dialog_ids = page.props.dialog_ids;

const welcome = reactive(data.welcome_message ? data.welcome_message:  {
    'enabled': false,
    'message': ''
});

const cron = reactive(data.cron_message ? data.cron_message : {
    'enabled': false,
    'hour': 0,
    'minute': 0,
    'dialog_id': null,
    'message': ''
});

const welcomeContainer = ref(null);
const cronContainer = ref(null);

onMounted(() => {
    var Parchment = Quill.import('parchment');
    var Delta = Quill.import('delta');

    class ShiftEnterBlot extends Parchment.EmbedBlot {
    } // Actually EmbedBlot
    ShiftEnterBlot.blotName = 'ShiftEnter';
    ShiftEnterBlot.tagName = 'br';
    Quill.register(ShiftEnterBlot);

    const welcomeMsgEditor = new Quill(welcomeContainer.value, {
        theme: 'snow',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline', 'strike'],
                ['link'],
            ],
            keyboard: {
                bindings: {
                    enter: {
                        key: 'Enter',
                        handler: (range, context) => {
                            welcomeMsgEditor.updateContents(new Delta()
                                    .retain(range.index)
                                    .delete(range.length)
                                    .insert({"ShiftEnter": true}),
                                'user');

                            if (!welcomeMsgEditor.getLeaf(range.index + 1)[0].next) {
                                welcomeMsgEditor.updateContents(new Delta()
                                        .retain(range.index + 1)
                                        .delete(0)
                                        .insert({"ShiftEnter": true}),
                                    'user');
                            }

                            welcomeMsgEditor.setSelection(range.index + 1, Quill.sources.SILENT);
                            return false;
                        }
                    }
                }
            }
        },
    });

    welcomeMsgEditor.root.innerHTML = welcome.message.replace(/<br>/g, "\n");
    welcomeMsgEditor.on('text-change', () => {
        welcome.message = welcomeMsgEditor.root.innerHTML.replace(/<p>/g, '').replace(/<\/p>/g, '').replace(/\n/g, "<br>");
    });

    // past plaintext
    welcomeMsgEditor.clipboard.addMatcher(Node.ELEMENT_NODE, function (node, delta) {
        return new Quill.imports.delta().insert(node.innerText);
    });
    welcomeMsgEditor.clipboard.addMatcher(Node.TEXT_NODE, function (node, delta) {
        return new Quill.imports.delta().insert(node.data);
    });


    const cronMsgEditor = new Quill(cronContainer.value, {
        theme: 'snow',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline', 'strike'],
                ['link'],
            ],
            keyboard: {
                bindings: {
                    enter: {
                        key: 'Enter',
                        handler: (range, context) => {
                            cronMsgEditor.updateContents(new Delta()
                                    .retain(range.index)
                                    .delete(range.length)
                                    .insert({"ShiftEnter": true}),
                                'user');

                            if (!cronMsgEditor.getLeaf(range.index + 1)[0].next) {
                                cronMsgEditor.updateContents(new Delta()
                                        .retain(range.index + 1)
                                        .delete(0)
                                        .insert({"ShiftEnter": true}),
                                    'user');
                            }

                            cronMsgEditor.setSelection(range.index + 1, Quill.sources.SILENT);
                            return false;
                        }
                    }
                }
            }
        },
    });

    cronMsgEditor.root.innerHTML = cron.message.replace(/<br>/g, "\n");
    cronMsgEditor.on('text-change', () => {
        cron.message = cronMsgEditor.root.innerHTML.replace(/<p>/g, '').replace(/<\/p>/g, '').replace(/\n/g, "<br>");
    });

    // past plaintext
    cronMsgEditor.clipboard.addMatcher(Node.ELEMENT_NODE, function (node, delta) {
        return new Quill.imports.delta().insert(node.innerText);
    });
    cronMsgEditor.clipboard.addMatcher(Node.TEXT_NODE, function (node, delta) {
        return new Quill.imports.delta().insert(node.data);
    });
})
;

const saveWelcomeMessage = async () => await saveSetting('welcome_message', welcome);

const saveCronMessage = async () => await saveSetting('cron_message', cron);

const saveSetting = async (key, data) => {
    try {
        let response = await axios.post(route('admin.dialog.setting.save', {type, id}), {
            key: key,
            data: data
        });
        if (response.data.code === 0) {
            message.success(response.data.msg);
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
