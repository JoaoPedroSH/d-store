<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Icone from '../../Componentes/Icone.vue';

const page = usePage();
const loja = computed(() => page.props.loja ?? {});
const tema = computed(() => page.props.tema_painel ?? {});

const form = useForm({
    email: '',
    password: '',
    lembrar: false,
});

function submeter() {
    form.post('/entrar', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-[#f7f3ec] px-4 py-12 font-texto text-[#2e231c]">
        <Head title="Acesso Administrativo" />

        <div class="w-full max-w-md">
            <div class="text-center">
                <Link href="/" class="inline-flex items-center gap-3">
                    <span
                        class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-full border border-[#c5a46d] bg-white shadow-md"
                    >
                        <img
                            v-if="loja.logo_url"
                            :src="loja.logo_url"
                            :alt="loja.nome"
                            class="h-full w-full object-cover"
                        />
                        <span v-else class="font-titulos text-2xl font-semibold text-[#8c6d3f]">L</span>
                    </span>
                </Link>

                <h1 class="mt-4 font-titulos text-3xl font-semibold tracking-tight text-[#2e231c]">
                    {{ loja.nome || 'Demari Store' }}
                </h1>
                <p class="mt-1 text-xs tracking-[0.2em] text-[#857365] uppercase">
                    Painel de Gestão Exclusivo
                </p>
            </div>

            <div class="mt-8 rounded-3xl border border-[#e5dcce] bg-white p-8 shadow-xl">
                <form class="space-y-5" @submit.prevent="submeter">
                    <div>
                        <label for="email" class="rotulo">E-mail</label>
                        <input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                            autofocus
                            autocomplete="username"
                            class="campo"
                            placeholder="admin@demaristore.com.br"
                            :class="{ 'border-red-500': form.errors.email }"
                        />
                        <p v-if="form.errors.email" class="mensagem-erro">{{ form.errors.email }}</p>
                    </div>

                    <div>
                        <label for="password" class="rotulo">Senha</label>
                        <input
                            id="password"
                            v-model="form.password"
                            type="password"
                            required
                            autocomplete="current-password"
                            class="campo"
                            placeholder="••••••••"
                            :class="{ 'border-red-500': form.errors.password }"
                        />
                        <p v-if="form.errors.password" class="mensagem-erro">{{ form.errors.password }}</p>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-2 cursor-pointer text-xs text-[#857365]">
                            <input
                                v-model="form.lembrar"
                                type="checkbox"
                                class="h-4 w-4 rounded border-[#d1c4b2] text-[#8c6d3f] focus:ring-[#8c6d3f]"
                            />
                            Lembrar meu acesso
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="botao w-full justify-center py-3 text-sm tracking-[0.16em]"
                        :disabled="form.processing"
                    >
                        <span v-if="form.processing">Entrando...</span>
                        <span v-else>Acessar painel</span>
                    </button>
                </form>
            </div>

            <p class="mt-8 text-center text-xs text-[#857365]">
                <Link href="/" class="hover:text-[#8c6d3f] transition">
                    ← Voltar para a loja pública
                </Link>
            </p>
        </div>
    </div>
</template>

