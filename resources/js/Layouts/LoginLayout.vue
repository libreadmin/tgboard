<template>
    <a-config-provider>
        <a-layout>
            <main>
                <slot/>
            </main>
        </a-layout>
    </a-config-provider>
</template>

<script setup>
import {usePage, router} from '@inertiajs/vue3'
import {message} from 'ant-design-vue';

const page = usePage()
if (page.props.flash.message) {
    message.info(page.props.flash.message);
}

router.on('error', (errors) => {
    Object.values(errors.detail.errors).forEach(v => {
        message.error(v);
    })
})

</script>
