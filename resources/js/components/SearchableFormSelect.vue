<template>
    <v-select
        v-model="selected"
        :options="options"
        :reduce="option => option.value"
        :input-id="inputId"
        :placeholder="placeholder"
        :searchable="true"
    >
        <template #search="{ attributes, events }">
            <input class="vs__search" v-bind="attributes" :required="required && !selected" v-on="events">
        </template>
        <template #no-options>No se encontraron resultados.</template>
    </v-select>
    <input type="hidden" :name="name" :value="selected ?? ''">
</template>

<script setup>
import { ref } from 'vue';
import vSelect from 'vue-select';
import 'vue-select/dist/vue-select.css';

const props = defineProps({
    options: { type: Array, required: true },
    initialValue: { type: String, default: '' },
    inputId: { type: String, required: true },
    name: { type: String, required: true },
    placeholder: { type: String, default: 'Seleccione...' },
    required: { type: Boolean, default: false },
});
const selected = ref(props.initialValue || null);
</script>
