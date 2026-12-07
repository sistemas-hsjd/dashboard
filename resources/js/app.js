import './bootstrap';
import './session-expiration';
import { createApp, h } from 'vue';
import { createRouter, createWebHistory, RouterView } from 'vue-router';
import Routes from './routes.js';
import ModalEstadosEnlacesComponent from './components/modals/ModalEstadosEnlacesComponent.vue';
import SearchableFormSelect from './components/SearchableFormSelect.vue';
import ModalDesarrolloComponent from './components/modals/ModalDesarrolloComponent.vue';
import ModalNewSoporteComponent from './components/modals/modalNewSoporteComponent.vue';
import toastr from 'toastr';
import 'toastr/build/toastr.min.css';

const app = createApp({render: () => h(RouterView)});
const router = createRouter({
    routes:Routes,
    history: createWebHistory(),
});
app.use(router);
if (document.getElementById('app')) {
    app.mount('#app');
} else if (document.getElementById('portal-support-modals')) {
    createApp({
        render: () => h('div', [h(ModalDesarrolloComponent), h(ModalNewSoporteComponent)]),
    }).mount('#portal-support-modals');
}

const jefaturaSuccess = document.querySelector('[data-jefatura-success]');
if (jefaturaSuccess) {
    toastr.success(jefaturaSuccess.dataset.jefaturaSuccess, '', {
        escapeHtml: true,
        closeButton: true,
        progressBar: true,
        timeOut: 5000,
        positionClass: 'toast-top-right',
    });
    jefaturaSuccess.remove();
}

if (document.getElementById('portal-admin-modals')) {
    createApp(ModalEstadosEnlacesComponent).mount('#portal-admin-modals');
}

document.querySelectorAll('[data-searchable-select]').forEach((select) => {
    const props = {
        options: Array.from(select.options)
            .filter(option => option.value !== '')
            .map(option => ({ value: option.value, label: option.textContent.trim() })),
        initialValue: select.value,
        inputId: select.id,
        name: select.name,
        placeholder: select.querySelector('option[value=""]')?.textContent || 'Seleccione...',
        required: select.required,
    };
    const container = document.createElement('div');
    select.replaceWith(container);
    createApp(SearchableFormSelect, props).mount(container);
});
