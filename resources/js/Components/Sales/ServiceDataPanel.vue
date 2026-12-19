<script setup>
// Bloco "Dados do atendimento" exibido acima da proposta: mostra a ficha do cliente
// e deixa preencher na hora o que estiver faltando.
import { ref, computed, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { states } from '@/Constants/States';
import { nationalities } from '@/Constants/Nationalities';

const props = defineProps({
    service: Object,
});

const maritals = [
    { label: 'Solteiro(a)', value: 'solteiro' },
    { label: 'Casado(a)', value: 'casado' },
    { label: 'União Estável', value: 'uniao_estavel' },
    { label: 'Namorados', value: 'namorados' },
    { label: 'Divorciado(a)', value: 'divorciado' },
    { label: 'Viúvo(a)', value: 'viuvo' },
];
const incomes = [
    { label: 'Acima de R$20.000', value: '20k+' },
    { label: 'R$15.000 a R$19.999', value: '15-20k' },
    { label: 'R$10.000 a R$14.999', value: '10-15k' },
    { label: 'R$5.000 a R$9.999', value: '5-10k' },
    { label: 'Abaixo de R$4.999', value: '-5k' },
];
const together = [{ label: '0 anos', value: '0 anos' }, ...Array.from({ length: 50 }, (_, i) => ({ label: `${i + 1} ${i === 0 ? 'ano' : 'anos'}`, value: `${i + 1} ${i === 0 ? 'ano' : 'anos'}` }))];

// key: nome do campo enviado ao servidor; src: onde o valor está no atendimento
const C = (col) => (s) => s?.client?.[col];
const A = (col) => (s) => s?.client?.address?.[col];
const S = (col) => (s) => s?.[col];

const sections = computed(() => {
    const s = props.service || {};
    const list = [
        {
            title: '1º Titular', icon: 'id',
            fields: [
                { key: 'nome', label: 'Nome completo', src: C('nome'), span: 2 },
                { key: 'cpf', label: 'CPF / Documento', src: C('cpf'), mask: 'cpf', required: true },
                { key: 'rg', label: 'RG', src: C('rg') },
                { key: 'dataNascimento', label: 'Nascimento', src: C('data_nascimento'), type: 'date' },
                { key: 'idade', label: 'Idade', src: C('idade'), type: 'number' },
                { key: 'nacionalidade', label: 'Nacionalidade', src: C('nacionalidade'), options: nationalities },
                { key: 'estadoCivil', label: 'Estado civil', src: C('estado_civil'), options: maritals },
                { key: 'celular1', label: 'Celular', src: C('celular1'), mask: 'phone' },
                { key: 'celular2', label: 'Celular 2 (recado)', src: C('celular2'), mask: 'phone', optional: true },
                { key: 'email', label: 'E-mail', src: C('email'), type: 'email', span: 2 },
                { key: 'profissao', label: 'Profissão', src: C('profissao'), span: 2 },
            ],
        },
    ];
    if (s.tem_conjuge) {
        const couple = s.tipo_relacionamento === 'Casal/Namorados';
        list.push({
            title: '2º Titular', icon: 'users',
            fields: [
                { key: 'nomeConjuge', label: 'Nome completo', src: S('nome_conjuge'), span: 2 },
                { key: 'cpfConjuge', label: 'CPF / Documento', src: S('cpf_conjuge'), mask: 'cpf' },
                { key: 'rgConjuge', label: 'RG', src: S('rg_conjuge') },
                { key: 'dataNascimentoConjuge', label: 'Nascimento', src: S('data_nascimento_conjuge'), type: 'date' },
                { key: 'idadeConjuge', label: 'Idade', src: S('idade_conjuge'), type: 'number' },
                { key: 'nacionalidadeConjuge', label: 'Nacionalidade', src: S('nacionalidade_conjuge'), options: nationalities },
                { key: 'estadoCivilConjuge', label: 'Estado civil', src: S('estado_civil_conjuge'), options: maritals },
                { key: 'profissaoConjuge', label: 'Profissão', src: S('profissao_conjuge'), span: 2 },
                ...(couple ? [{ key: 'tempoJuntos', label: 'Tempo juntos', src: S('tempo_juntos'), options: together }] : []),
            ],
        });
    }
    list.push(
        {
            title: 'Família e renda', icon: 'home',
            fields: [
                { key: 'quantidadeFilhos', label: 'Filhos', src: S('quantidade_filhos'), type: 'number' },
                { key: 'rendaFamiliar', label: 'Renda mensal', src: S('renda_familiar'), options: incomes, span: 2 },
                { key: 'viagensPorAno', label: 'Viagens por ano', src: S('viagens_por_ano'), type: 'number' },
            ],
        },
        {
            title: 'Endereço', icon: 'pin',
            fields: [
                { key: 'cep', label: 'CEP', src: A('cep'), mask: 'cep' },
                { key: 'rua', label: 'Logradouro', src: A('rua'), span: 2 },
                { key: 'numero', label: 'Número', src: A('numero') },
                { key: 'bairro', label: 'Bairro', src: A('bairro') },
                { key: 'cidade', label: 'Cidade', src: A('cidade') },
                { key: 'estado', label: 'UF', src: A('estado'), options: states },
                { key: 'complemento', label: 'Complemento', src: A('complemento'), optional: true },
                { key: 'pontoReferencia', label: 'Ponto de referência', src: A('ponto_referencia'), optional: true, span: 2 },
            ],
        },
    );
    return list;
});

const isEmpty = (v) => v === null || v === undefined || String(v).trim() === '';
const allFields = computed(() => sections.value.flatMap(sec => sec.fields));

// Campos vazios no atendimento ficam editáveis; depois de salvos viram só leitura
const editable = computed(() => new Set(allFields.value.filter(f => isEmpty(f.src(props.service))).map(f => f.key)));
const draft = ref({});
watch(() => props.service?.id, () => { draft.value = {}; });

const counted = computed(() => allFields.value.filter(f => !f.optional));
const missing = computed(() => counted.value.filter(f => isEmpty(f.src(props.service))));
const filledCount = computed(() => counted.value.length - missing.value.length);
const percent = computed(() => counted.value.length ? Math.round((filledCount.value / counted.value.length) * 100) : 100);

const expanded = ref(missing.value.length > 0);
const onlyMissing = ref(false);
const visibleFields = (sec) => sec.fields.filter(f => !onlyMissing.value || editable.value.has(f.key));

const display = (f) => {
    const v = f.src(props.service);
    if (f.options) return f.options.find(o => o.value === v)?.label || v;
    if (f.type === 'date' && v) return String(v).substring(0, 10).split('-').reverse().join('/');
    return v;
};

const mask = (type, value) => {
    const d = String(value || '').replace(/\D/g, '');
    if (type === 'cpf') {
        if (/[a-z]/i.test(value)) return String(value).toUpperCase(); // documento estrangeiro
        const v = d.substring(0, 11);
        return v.replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d)/, '$1.$2').replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    }
    if (type === 'cep') return d.substring(0, 8).replace(/(\d{5})(\d)/, '$1-$2');
    if (type === 'phone') {
        const v = d.substring(0, 11);
        if (v.length > 10) return `(${v.substring(0, 2)}) ${v.substring(2, 7)}-${v.substring(7)}`;
        if (v.length > 6) return `(${v.substring(0, 2)}) ${v.substring(2, 6)}-${v.substring(6)}`;
        if (v.length > 2) return `(${v.substring(0, 2)}) ${v.substring(2)}`;
        return v;
    }
    return value;
};
const onInput = (f, e) => {
    draft.value[f.key] = f.mask ? mask(f.mask, e.target.value) : e.target.value;
    if (f.key === 'cep') lookupCep();
};

const lookupCep = async () => {
    const cep = String(draft.value.cep || '').replace(/\D/g, '');
    if (cep.length !== 8) return;
    try {
        const data = await (await fetch(`https://viacep.com.br/ws/${cep}/json/`)).json();
        if (data.erro) return;
        const fill = { rua: data.logradouro, bairro: data.bairro, cidade: data.localidade, estado: data.uf };
        Object.entries(fill).forEach(([k, v]) => {
            if (editable.value.has(k) && isEmpty(draft.value[k]) && v) draft.value[k] = v;
        });
    } catch (e) { /* sem internet: segue manual */ }
};

const changes = computed(() => {
    const out = {};
    editable.value.forEach(key => { if (!isEmpty(draft.value[key])) out[key] = String(draft.value[key]).trim(); });
    return out;
});
const hasChanges = computed(() => Object.keys(changes.value).length > 0);

const saving = ref(false);
const errors = ref({});
const save = () => {
    if (!hasChanges.value || saving.value) return;
    saving.value = true;
    errors.value = {};
    const sent = { ...changes.value };
    router.patch(route('sales.atendimentos.client-data', props.service.id), sent, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => { Object.keys(sent).forEach(k => delete draft.value[k]); },
        onError: (e) => { errors.value = e; },
        onFinish: () => { saving.value = false; },
    });
};

const spanClass = (f) => (f.span === 2 ? 'col-span-2' : 'col-span-1');
</script>

<template>
    <div class="rounded-2xl border-2 transition-colors"
         :class="missing.length ? 'border-amber-400/60 dark:border-amber-500/40 bg-amber-50/40 dark:bg-amber-500/[0.04]' : 'border-emerald-400/50 dark:border-emerald-500/30 bg-emerald-50/30 dark:bg-emerald-500/[0.03]'">
        <!-- Cabeçalho -->
        <div class="p-4 px-5 flex flex-wrap items-center gap-3">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                 :class="missing.length ? 'bg-amber-500/15 text-amber-600 dark:text-amber-400' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400'">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
            </div>
            <div class="flex-1 min-w-[160px]">
                <p class="text-[11px] font-black text-slate-900 dark:text-white uppercase tracking-widest">Dados do atendimento</p>
                <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400">{{ filledCount }} de {{ counted.length }} campos preenchidos</p>
            </div>
            <span v-if="missing.length" class="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-md bg-amber-500/15 text-amber-700 dark:text-amber-400">
                {{ missing.length }} {{ missing.length === 1 ? 'campo faltando' : 'campos faltando' }}
            </span>
            <span v-else class="text-[10px] font-black uppercase tracking-widest px-2.5 py-1 rounded-md bg-emerald-500/15 text-emerald-700 dark:text-emerald-400">Ficha completa</span>
            <label v-if="expanded && editable.size" class="flex items-center gap-1.5 text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest cursor-pointer select-none">
                <input type="checkbox" v-model="onlyMissing" class="rounded border-slate-300 text-amber-500 focus:ring-amber-500/30"> Só o que falta
            </label>
            <button type="button" @click="expanded = !expanded"
                    class="px-3 py-1.5 rounded-lg text-[10px] font-black uppercase tracking-widest border border-slate-200 dark:border-white/10 text-slate-600 dark:text-gray-300 hover:bg-white dark:hover:bg-white/5 transition-all">
                {{ expanded ? 'Recolher' : 'Expandir' }}
            </button>
        </div>
        <div class="px-5 -mt-1 pb-3">
            <div class="h-1.5 rounded-full bg-slate-200/70 dark:bg-white/10 overflow-hidden">
                <div class="h-full rounded-full transition-all duration-500" :class="missing.length ? 'bg-amber-500' : 'bg-emerald-500'" :style="{ width: percent + '%' }"></div>
            </div>
        </div>

        <!-- Campos -->
        <div v-if="expanded" class="px-5 pb-5 space-y-4">
            <template v-for="sec in sections" :key="sec.title">
                <div v-if="visibleFields(sec).length">
                    <p class="text-[9px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-[0.2em] mb-2">{{ sec.title }}</p>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div v-for="f in visibleFields(sec)" :key="f.key" :class="spanClass(f)" class="flex flex-col gap-1 min-w-0">
                            <label class="text-[9px] font-black uppercase tracking-widest px-0.5 truncate"
                                   :class="editable.has(f.key) && !f.optional ? 'text-amber-600 dark:text-amber-400' : 'text-slate-500 dark:text-gray-500'">
                                {{ f.label }}<span v-if="f.required && editable.has(f.key)" class="text-red-500"> *</span>
                            </label>
                            <template v-if="editable.has(f.key)">
                                <select v-if="f.options" v-model="draft[f.key]"
                                        class="w-full h-9 rounded-lg text-xs font-bold px-2.5 bg-white dark:bg-[#0f1219] text-slate-900 dark:text-white focus:ring-2 focus:ring-amber-500/20 outline-none"
                                        :class="f.optional ? 'border border-slate-200 dark:border-white/10' : 'border border-amber-300 dark:border-amber-500/40'">
                                    <option value="">Selecione…</option>
                                    <option v-for="o in f.options" :key="o.value" :value="o.value">{{ o.label }}</option>
                                </select>
                                <input v-else :type="f.type || 'text'" :value="draft[f.key]" @input="onInput(f, $event)"
                                       class="w-full h-9 rounded-lg text-xs font-bold px-2.5 bg-white dark:bg-[#0f1219] text-slate-900 dark:text-white focus:ring-2 focus:ring-amber-500/20 outline-none"
                                       :class="f.optional ? 'border border-slate-200 dark:border-white/10' : 'border border-amber-300 dark:border-amber-500/40'">
                                <p v-if="errors[f.key]" class="text-[10px] text-red-500 font-medium">{{ errors[f.key] }}</p>
                            </template>
                            <div v-else class="h-9 flex items-center rounded-lg px-2.5 text-xs font-bold bg-slate-100/80 dark:bg-white/[0.04] text-slate-700 dark:text-gray-200 truncate" :title="String(display(f) ?? '')">
                                {{ display(f) }}
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <div v-if="editable.size" class="flex items-center justify-end gap-3 pt-1">
                <span v-if="!hasChanges" class="text-[10px] text-slate-400 dark:text-gray-500 font-medium">Preencha os campos em destaque e salve.</span>
                <button type="button" @click="save" :disabled="!hasChanges || saving"
                        class="px-4 py-2 rounded-lg text-[10px] font-black uppercase tracking-widest bg-amber-500 text-white hover:bg-amber-600 disabled:opacity-40 disabled:cursor-not-allowed transition-all">
                    {{ saving ? 'Salvando…' : 'Salvar dados do cliente' }}
                </button>
            </div>
        </div>
    </div>
</template>
