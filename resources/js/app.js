import './bootstrap';

import {createApp, h} from 'vue';
import {createInertiaApp, Link, Head} from '@inertiajs/vue3';
import {ZiggyVue} from 'ziggy-js';
import {Ziggy} from './ziggy.js';
import Antd from 'ant-design-vue';
import store from "./store";
import 'ant-design-vue/dist/reset.css';
import Vue3Lottie from 'vue3-lottie'

/* import the fontawesome core */
import {library} from '@fortawesome/fontawesome-svg-core'
/* import font awesome icon component */
import {FontAwesomeIcon} from '@fortawesome/vue-fontawesome'
/* import specific icons */
/* https://fontawesome.com/icons */
import {
    faGear,
    faUser,
    faFolder,
    faCashRegister,
    faCartShopping,
    faEdit,
    faFolderOpen,
    faTrashCan,
    faTruckFast,
    faGears,
    faRobot,
    faMaskFace,
    faUsersRays,
} from '@fortawesome/free-solid-svg-icons'
import {faXTwitter} from "@fortawesome/free-brands-svg-icons";
/* add icons to the library */
library.add(faMaskFace, faXTwitter, faUsersRays, faRobot, faTruckFast, faGear, faGears, faUser, faFolder, faFolderOpen, faCashRegister, faCartShopping, faEdit, faTrashCan)

const appName = '';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: name => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        return pages[`./Pages/${name}.vue`]();
    },
    setup({el, App, props, plugin}) {
        createApp({render: () => h(App, props)})
            .use(plugin)
            .use(store)
            .use(Antd)
            .use(Ziggy) // !the sequence of Ziggy, ZiggyVue matters
            .use(ZiggyVue)
            .use(Vue3Lottie)
            .component("Link", Link)
            .component("Head", Head)
            .component('font-awesome-icon', FontAwesomeIcon)
            .mount(el);
    },
    progress: {
        color: '#1677ff',
        delay: 250,
        includeCSS: true,
        showSpinner: true,
    },
});
