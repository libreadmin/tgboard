<template>
    <DashboardLayout>
        <Head title=""/>

        <a-row :gutter="[16, 16]" :style="{ margin: '16px', padding: '16px'}">
            <a-col :span="12">
                <a-card>
                    <a-statistic title="普通账号" :value="accountCnt">
                    </a-statistic>
                </a-card>
            </a-col>
            <a-col :span="12">
                <a-card>
                    <a-statistic title="机器人bot" :value="botCnt">
                    </a-statistic>
                </a-card>
            </a-col>
        </a-row>

    </DashboardLayout>
</template>


<script setup>
import {Head} from '@inertiajs/vue3';
import DashboardLayout from '../Layouts/DashboardLayout.vue';

defineProps({accountCnt: Number, botCnt: Number})
</script>
