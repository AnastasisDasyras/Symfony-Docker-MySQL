import './stimulus_bootstrap.js';
import './styles/app.css';
import { createApp } from 'vue';

const app = createApp({
    data() {
        return {
            message: 'Symfony 8 + Vue.js is working!'
        };
    },
    template: `<div class="vue-app">
        <h2>{{ message }}</h2>
        <p>Edit <code>assets/app.js</code> to start building your Vue app.</p>
    </div>`
});

const el = document.getElementById('vue-app');
if (el) {
    app.mount(el);
}
