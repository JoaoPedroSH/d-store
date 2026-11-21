<script setup>
const props = defineProps({
    cor: {
        type: String,
        default: 'cinza',
    },
    texto: {
        type: String,
        default: '',
    },
});

const classes = {
    verde: 'etiqueta-verde',
    amarelo: 'etiqueta-amarelo',
    laranja: 'etiqueta-laranja',
    azul: 'etiqueta-azul',
    cinza: 'etiqueta-cinza',
    vermelho: 'etiqueta-vermelho',
    dourado: 'etiqueta-dourada',
};
</script>

<template>
    <span class="etiqueta" :class="classes[props.cor] ?? classes.cinza">{{ texto }}</span>
</template>
