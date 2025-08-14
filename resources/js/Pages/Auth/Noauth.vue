<template>
    <DashboardLayout>
        <Head title="No authorization"/>

        <div class="center">
            <Vue3Lottie :animationData="AnimationJSON" :height="400" :width="400"
                        :style="{marginTop: '-24px'}"></Vue3Lottie>

            <a-typography-title type="danger" :level="4">No authorization...</a-typography-title>

        </div>
    </DashboardLayout>

</template>
<script setup>
import {Head} from '@inertiajs/vue3';
import AnimationJSON from '../../Lottie/1704875020735.json'
import {Vue3Lottie} from 'vue3-lottie'
import DashboardLayout from "../../Layouts/DashboardLayout.vue";
</script>

<style scoped>

.center {
    height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

</style>
