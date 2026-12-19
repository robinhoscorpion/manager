<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
    settings: Object,
    fields: { type: Array, default: () => [] },
    sections: { type: Object, default: () => ({}) },
});

const can = (permission) => {
    return usePage().props.auth.permissions.includes(permission) || usePage().props.auth.roles.includes('admin');
};
const canManage = computed(() => can('configuracoes.colunas.gerenciar'));

const form = useForm({
    relationship_field: props.settings?.relationship_field !== false,
    fields: Object.fromEntries(props.fields.map(f => [f.key, { visible: !!f.visible, required: !!f.required }])),
});

const fieldsBySection = computed(() => {
    const groups = {};
    for (const f of props.fields) (groups[f.section] ||= []).push(f);
    return Object.entries(props.sections)
        .filter(([key]) => groups[key]?.length)
        .map(([key, label]) => ({ key, label, fields: groups[key] }));
});

const toggleVisible = (f) => {
    if (f.locked || !canManage.value) return;
    const cfg = form.fields[f.key];
    cfg.visible = !cfg.visible;
    if (!cfg.visible) cfg.required = false; // oculto nunca é obrigatório
};

const toggleRequired = (f) => {
    if (f.locked || !f.required_option || !canManage.value) return;
    const cfg = form.fields[f.key];
    cfg.required = !cfg.required;
    if (cfg.required) cfg.visible = true; // obrigatório precisa aparecer
};

const setSection = (section, visible) => {
    if (!canManage.value) return;
    section.fields.forEach(f => {
        if (f.locked) return;
        form.fields[f.key].visible = visible;
        if (!visible) form.fields[f.key].required = false;
    });
};

const visibleCount = computed(() => Object.values(form.fields).filter(f => f.visible).length);
const requiredCount = computed(() => Object.values(form.fields).filter(f => f.required).length);

const submit = () => {
    form.put(route('admin.settings.service_form.update'), { preserveScroll: true });
};
</script>

<template>
    <Head title="Opções da Ficha" />

    <AuthenticatedLayout>
        <div class="min-h-screen font-sans bg-[var(--content-bg)] dark:bg-[#0f1219]">
            <div class="w-full max-w-5xl mx-auto sm:px-6 lg:px-8 h-auto pt-8">

                <!-- Header -->
                <div class="bg-white dark:bg-slate-900 border border-brand-green/20 dark:border-brand-green/40 rounded-[20px] mb-6 shadow-sm dark:shadow-none">
                    <div class="px-6 py-5 flex items-center gap-4">
                        <div class="w-12 h-12 rounded-[14px] bg-brand-green/10 border border-brand-green/20 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6 text-brand-green" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-slate-900 dark:text-white tracking-tight leading-none mb-1">Opções da Ficha de Atendimento</h2>
                            <p class="text-xs text-slate-500 font-medium uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-brand-green animate-pulse"></span>
                                Defina como a ficha se comporta
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Opções -->
                <form @submit.prevent="submit" class="bg-white dark:bg-slate-900 border border-brand-green/20 dark:border-brand-green/40 rounded-[20px] shadow-sm dark:shadow-none overflow-hidden mb-12">
                    <div class="p-6 sm:p-8">
                        <div class="flex items-start gap-4">
                            <label class="relative inline-flex items-center cursor-pointer mt-0.5 shrink-0" :class="{ 'opacity-50 cursor-not-allowed': !canManage }">
                                <input type="checkbox" v-model="form.relationship_field" :disabled="!canManage" class="sr-only peer">
                                <div class="w-11 h-6 bg-slate-200 dark:bg-slate-700 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-green"></div>
                            </label>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Exibir "Relação com o 1º Titular"</h3>
                                <p class="text-sm text-slate-500 mt-1">
                                    Campo do 2º titular que informa o vínculo dele com o 1º titular (casal, irmãos, pais e filhos, sócios...).
                                </p>

                                <div class="mt-4 grid sm:grid-cols-2 gap-3">
                                    <div class="p-4 rounded-xl border transition-colors" :class="form.relationship_field ? 'border-brand-green/40 bg-brand-green/5' : 'border-slate-200 dark:border-slate-800'">
                                        <div class="text-[11px] font-black uppercase tracking-widest mb-2" :class="form.relationship_field ? 'text-brand-green' : 'text-slate-400'">Ligado</div>
                                        <ul class="text-xs text-slate-600 dark:text-slate-400 space-y-1.5 list-disc pl-4">
                                            <li>O 2º titular pode ser cônjuge, irmão, filho, sócio etc.</li>
                                            <li>A relação é obrigatória quando houver 2º titular.</li>
                                            <li>O estado civil de cada titular é informado separadamente.</li>
                                        </ul>
                                    </div>
                                    <div class="p-4 rounded-xl border transition-colors" :class="!form.relationship_field ? 'border-amber-400/60 bg-amber-50 dark:bg-amber-500/5' : 'border-slate-200 dark:border-slate-800'">
                                        <div class="text-[11px] font-black uppercase tracking-widest mb-2" :class="!form.relationship_field ? 'text-amber-600' : 'text-slate-400'">Desligado</div>
                                        <ul class="text-xs text-slate-600 dark:text-slate-400 space-y-1.5 list-disc pl-4">
                                            <li>O campo some da ficha e o 2º titular é tratado como <strong>casal</strong>.</li>
                                            <li>O estado civil do 2º titular <strong>copia automaticamente</strong> o do 1º.</li>
                                            <li>Se não for casal, cadastre somente o 1º titular.</li>
                                            <li>Atendimentos antigos com outra relação mantêm o que foi gravado.</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Campos do cadastro -->
                    <div class="p-6 sm:p-8 border-t border-slate-100 dark:border-slate-800">
                        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-5">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Campos do cadastro do cliente</h3>
                                <p class="text-sm text-slate-500 mt-1">
                                    Escolha o que aparece no <strong>primeiro atendimento</strong> e o que é obrigatório.
                                    Campo oculto não é exigido; na edição de um atendimento, ele aparece se já tiver valor.
                                </p>
                            </div>
                            <div class="flex gap-2 shrink-0 text-[11px] font-bold uppercase tracking-wider">
                                <span class="px-2.5 py-1 rounded-lg bg-brand-green/10 text-brand-green">{{ visibleCount }} exibidos</span>
                                <span class="px-2.5 py-1 rounded-lg bg-red-500/10 text-red-500">{{ requiredCount }} obrigatórios</span>
                            </div>
                        </div>

                        <div class="space-y-5">
                            <div v-for="section in fieldsBySection" :key="section.key" class="rounded-xl border border-slate-200 dark:border-slate-800 overflow-hidden">
                                <div class="flex items-center justify-between px-4 py-2.5 bg-slate-50 dark:bg-slate-800/40 border-b border-slate-200 dark:border-slate-800">
                                    <span class="text-[11px] font-black uppercase tracking-widest text-slate-600 dark:text-slate-300">{{ section.label }}</span>
                                    <div v-if="canManage" class="flex gap-3 text-[10px] font-bold uppercase tracking-wider">
                                        <button type="button" @click="setSection(section, true)" class="text-brand-green hover:underline">Exibir todos</button>
                                        <button type="button" @click="setSection(section, false)" class="text-slate-400 hover:underline">Ocultar todos</button>
                                    </div>
                                </div>
                                <div class="hidden sm:grid grid-cols-12 px-4 py-1.5 text-[10px] font-bold uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800">
                                    <span class="col-span-8">Campo</span>
                                    <span class="col-span-2 text-center">Exibir</span>
                                    <span class="col-span-2 text-center">Obrigatório</span>
                                </div>
                                <div v-for="f in section.fields" :key="f.key"
                                    class="grid grid-cols-12 items-center gap-2 px-4 py-2.5 border-b last:border-b-0 border-slate-100 dark:border-slate-800/60"
                                    :class="!form.fields[f.key].visible ? 'opacity-60' : ''">
                                    <div class="col-span-12 sm:col-span-8 min-w-0">
                                        <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                                            {{ f.label }}
                                            <span v-if="f.locked" class="text-[9px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-500 dark:text-slate-300">Fixo</span>
                                        </div>
                                        <div v-if="f.hint" class="text-[11px] text-slate-400">{{ f.hint }}</div>
                                    </div>
                                    <div class="col-span-6 sm:col-span-2 flex sm:justify-center items-center gap-2">
                                        <span class="sm:hidden text-[10px] font-bold uppercase text-slate-400">Exibir</span>
                                        <button type="button" @click="toggleVisible(f)" :disabled="f.locked || !canManage"
                                            class="relative w-10 h-5 rounded-full transition-colors disabled:cursor-not-allowed"
                                            :class="form.fields[f.key].visible ? 'bg-brand-green' : 'bg-slate-200 dark:bg-slate-700'">
                                            <span class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white shadow transition-transform" :class="form.fields[f.key].visible ? 'translate-x-5' : ''"></span>
                                        </button>
                                    </div>
                                    <div class="col-span-6 sm:col-span-2 flex sm:justify-center items-center gap-2">
                                        <span class="sm:hidden text-[10px] font-bold uppercase text-slate-400">Obrigatório</span>
                                        <button v-if="f.required_option" type="button" @click="toggleRequired(f)" :disabled="f.locked || !canManage"
                                            class="relative w-10 h-5 rounded-full transition-colors disabled:cursor-not-allowed"
                                            :class="form.fields[f.key].required ? 'bg-red-500' : 'bg-slate-200 dark:bg-slate-700'">
                                            <span class="absolute top-0.5 left-0.5 w-4 h-4 rounded-full bg-white shadow transition-transform" :class="form.fields[f.key].required ? 'translate-x-5' : ''"></span>
                                        </button>
                                        <span v-else class="text-[11px] text-slate-400">—</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-4">
                            Data e hora do atendimento são sempre registradas (a qualificação, se oculta, entra como "Q"). Com 2º titular, o nome dele é sempre obrigatório.
                            Para gerar proposta/contrato o cliente continua precisando de CPF.
                        </p>
                    </div>

                    <div v-if="canManage" class="px-6 sm:px-8 py-4 bg-slate-50/60 dark:bg-slate-800/30 border-t border-slate-100 dark:border-slate-800 flex justify-end">
                        <button type="submit" :disabled="form.processing || !form.isDirty" class="px-6 py-2.5 text-sm font-semibold text-white bg-brand-green hover:bg-[#485638] rounded-[12px] transition-all shadow-sm disabled:opacity-50">
                            Salvar configurações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
