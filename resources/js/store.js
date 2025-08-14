import Vuex from "vuex";

const store = new Vuex.Store({
    state: {
        version: {
            code: "1.0.0",
            num: 1
        },
        menu_is_open: true,
        is_short_menu: true,
    },
    mutations: {
        toggle_menu: state => state.menu_is_open = !state.menu_is_open,
        open_menu: state =>  state.menu_is_open = true,
        short_menu: (state, short) =>  state.is_short_menu = short,
    },
    getters: {
        menu_collapsed: state => !state.menu_is_open,
        is_short_menu: state => state.is_short_menu,
    }
});
export default store;
