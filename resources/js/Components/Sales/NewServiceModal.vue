<script setup>
import { ref, watch, computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

const can = (permission) => {
    return usePage().props.auth.permissions.includes(permission) || usePage().props.auth.roles.includes('admin');
};

import Modal from '@/Components/Modal.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import ProposalFormModal from '@/Components/Sales/ProposalFormModal.vue';
import { states } from '@/Constants/States';
import { nationalities } from '@/Constants/Nationalities';
import { SERVICE_STATUS } from '@/Constants/ServiceStatus';

const props = defineProps({
    show: Boolean,
    availableAvatars: Array,
    qualifications: Array,
    complimentaryItems: Array,
    capturePoints: { type: Array, default: () => [] },
    professionNames: { type: Array, default: () => [] },
    formSettings: { type: Object, default: () => ({ relationship_field: true }) },
    initialData: Object,
});

const emit = defineEmits(['close', 'created']);

// Profissões do cadastro (Configurações → Profissões); as que não existirem podem ser digitadas
const professions = computed(() => props.professionNames.map(name => ({ label: name, value: name })));

const statuses = Object.values(SERVICE_STATUS).map(s => ({
    label: s.label,
    value: s.value,
    color: s.color
}));

const relationships = [
    { label: 'Casal / Namorados', value: 'Casal/Namorados' },
    { label: 'Amigos', value: 'Amigos' },
    { label: 'Irmãos / Parentes', value: 'Parentes' },
    { label: 'Pais e Filhos', value: 'Pais e Filhos' },
    { label: 'Sócios', value: 'Sócios' },
    { label: 'Outros', value: 'Outros' }
];

const errors = computed(() => usePage().props.errors);

const isEdit = computed(() => !!props.initialData);

// Campos exibidos/obrigatórios (Configurações → Ficha de Atendimento).
// No cadastro novo vale a configuração; na edição, campo oculto aparece se já tiver valor.
const fieldConfig = computed(() => props.formSettings?.fields || {});
// A configuração de campos vale só para o primeiro preenchimento: na edição/visualização a ficha aparece completa
const showField = (key) => {
    if (isEdit.value) return true;
    const cfg = fieldConfig.value[key];
    return !cfg || !!cfg.visible;
};
// RG e viagens por ano: obrigatórios (se configurados) só no primeiro cadastro, nunca na edição
const OPTIONAL_ON_EDIT = ['rg', 'rgConjuge', 'viagensPorAno'];
const req = (key) => !(isEdit.value && OPTIONAL_ON_EDIT.includes(key)) && !!fieldConfig.value[key]?.required;
const showAny = (...keys) => keys.some((k) => showField(k));
const isReadOnly = ref(true);
const showProposalModal = ref(false);
const processing = ref(false);

const promoters = computed(() => {
    return props.availableAvatars
        .filter(av => av.roles.some(r => ['promotor', 'opc'].includes(r.toLowerCase())))
        .map(av => ({ label: av.name, value: av.id }));
});

const form = ref({
    date: new Date().toLocaleDateString('pt-BR'),
    time: new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }) + 'h',
    clients: '',
    local: '',
    opc_id: null,
    qualification: 'Q',
    status: 'table',
    
    // Novas informações do Titular
    isEstrangeiro: false,
    nome: '',
    cpf: '',
    rg: '',
    nacionalidade: 'Brasileira',
    dataNascimento: '',
    idade: '',
    profissao: '',
    estadoCivil: '',
    celular1: '',
    celular2: '',
    email: '',
    
    // Acompanhante
    temConjuge: true,
    tipoRelacionamento: '',
    nomeConjuge: '',
    cpfConjuge: '',
    rgConjuge: '',
    nacionalidadeConjuge: 'Brasileira',
    dataNascimentoConjuge: '',
    idadeConjuge: '',
    profissaoConjuge: '',
    estadoCivilConjuge: '',
    
    // Família e Relação
    quantidadeFilhos: 0,
    tempoJuntos: '',
    rendaFamiliar: '',
    
    // Endereço
    cep: '',
    rua: '',
    bairro: '',
    numero: '',
    cidade: '',
    estado: '',
    pais: 'Brasil',
    complemento: '',
    pontoReferencia: '',
    cortesia: [],
    viagensPorAno: '',
    observacoes: '',
});

// Watch para carregar dados iniciais (Edição/Visualização)
watch(() => props.initialData, (newVal) => {
    isReadOnly.value = !!newVal;
    if (newVal) {
        // Mapeamento De -> Para (Considerando relações)
        form.value.date = newVal.date;
        form.value.time = newVal.time;
        form.value.local = newVal.local;
        form.value.status = newVal.status;
        form.value.opc_id = newVal.opc_id;
        form.value.qualification = newVal.qualification;
        form.value.cortesia = Array.isArray(newVal.cortesia) ? newVal.cortesia : (newVal.cortesia ? [newVal.cortesia] : []);
        form.value.observacoes = newVal.observacoes;
        form.value.viagensPorAno = newVal.viagens_por_ano ?? '';
        
        // Dados do Cliente (Relação)
        if (newVal.client) {
            form.value.isEstrangeiro = !!(newVal.client.nacionalidade && newVal.client.nacionalidade !== 'Brasileira');
            form.value.nome = newVal.client.nome;
            form.value.cpf = newVal.client.cpf;
            form.value.rg = newVal.client.rg;
            form.value.nacionalidade = newVal.client.nacionalidade || 'Brasileira';
            form.value.dataNascimento = newVal.client.data_nascimento;
            form.value.idade = newVal.client.idade;
            form.value.profissao = newVal.client.profissao;
            form.value.estadoCivil = newVal.client.estado_civil || '';
            form.value.celular1 = newVal.client.celular1;
            form.value.celular2 = newVal.client.celular2;
            form.value.email = newVal.client.email;
            
            // Endereço (Relação do Cliente)
            if (newVal.client.address) {
                form.value.cep = newVal.client.address.cep;
                form.value.rua = newVal.client.address.rua;
                form.value.bairro = newVal.client.address.bairro;
                form.value.numero = newVal.client.address.numero;
                form.value.cidade = newVal.client.address.cidade;
                form.value.estado = newVal.client.address.estado;
                form.value.complemento = newVal.client.address.complemento;
                form.value.pontoReferencia = newVal.client.address.ponto_referencia;
            }
        }
        
        // Dados específicos do atendimento (Acompanhante/Família)
        form.value.temConjuge = !!newVal.tem_conjuge;
        form.value.tipoRelacionamento = newVal.tipo_relacionamento || '';
        form.value.nomeConjuge = newVal.nome_conjuge;
        form.value.cpfConjuge = newVal.cpf_conjuge || '';
        form.value.rgConjuge = newVal.rg_conjuge || '';
        form.value.nacionalidadeConjuge = newVal.nacionalidade_conjuge || 'Brasileira';
        form.value.dataNascimentoConjuge = newVal.data_nascimento_conjuge;
        form.value.idadeConjuge = newVal.idade_conjuge;
        form.value.profissaoConjuge = newVal.profissao_conjuge;
        form.value.estadoCivilConjuge = newVal.estado_civil_conjuge || '';
        form.value.quantidadeFilhos = newVal.quantidade_filhos;
        form.value.tempoJuntos = newVal.tempo_juntos;
        form.value.rendaFamiliar = newVal.renda_familiar;
    } else {
        // Reset para novo atendimento
        Object.assign(form.value, {
            date: new Date().toLocaleDateString('pt-BR'),
            time: new Date().toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' }) + 'h',
            clients: '', local: '', opc_id: null, qualification: 'Q', status: 'table',
            isEstrangeiro: false, nome: '', cpf: '', rg: '', nacionalidade: 'Brasileira', dataNascimento: '', idade: '', profissao: '', estadoCivil: '', celular1: '', celular2: '', email: '',
            temConjuge: (props.formSettings?.fields?.temConjuge?.visible ?? true) !== false, tipoRelacionamento: '', nomeConjuge: '', cpfConjuge: '', rgConjuge: '', nacionalidadeConjuge: 'Brasileira', dataNascimentoConjuge: '', idadeConjuge: '', profissaoConjuge: '', estadoCivilConjuge: '',
            quantidadeFilhos: 0, tempoJuntos: '', rendaFamiliar: '',
            cep: '', rua: '', bairro: '', numero: '', cidade: '', estado: '', pais: 'Brasil', complemento: '', pontoReferencia: '', cortesia: [], viagensPorAno: '', observacoes: ''
        });
        isReadOnly.value = false;
    }
}, { immediate: true });

const calculateAge = (dob, targetField) => {
    if (!dob) return;
    const birthDate = new Date(dob);
    if (isNaN(birthDate.getTime())) return;
    
    const today = new Date();
    let age = today.getFullYear() - birthDate.getFullYear();
    const m = today.getMonth() - birthDate.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
        age--;
    }
    form.value[targetField] = age;
};

const isLoadingCEP = ref(false);

const lookupCEP = async () => {
    const cep = form.value.cep.replace(/\D/g, '');
    if (cep.length !== 8) return;

    isLoadingCEP.value = true;
    try {
        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
        const data = await response.json();
        if (!data.erro) {
            form.value.rua = data.logradouro;
            form.value.bairro = data.bairro;
            form.value.cidade = data.localidade;
            form.value.estado = data.uf;
        }
    } catch (error) {
        console.error('Erro ao buscar CEP:', error);
    } finally {
        isLoadingCEP.value = false;
    }
};



const maskPhone = (value) => {
    if (!value) return '';
    let val = value.replace(/\D/g, '');
    if (val.length > 11) val = val.substring(0, 11);
    if (val.length > 10) {
        return `(${val.substring(0, 2)}) ${val.substring(2, 7)}-${val.substring(7)}`;
    } else if (val.length > 6) {
        return `(${val.substring(0, 2)}) ${val.substring(2, 6)}-${val.substring(6)}`;
    } else if (val.length > 2) {
        return `(${val.substring(0, 2)}) ${val.substring(2)}`;
    } else if (val.length > 0) {
        return `(${val}`;
    }
    return val;
};

const maskCEP = (value) => {
    if (!value) return '';
    let val = value.replace(/\D/g, '').substring(0, 8);
    if (val.length > 5) {
        return `${val.substring(0, 5)}-${val.substring(5)}`;
    }
    return val;
};

const maskCPF = (value) => {
    if (!value) return '';
    let val = value.replace(/\D/g, '').substring(0, 11);
    if (val.length > 9) {
        return `${val.substring(0, 3)}.${val.substring(3, 6)}.${val.substring(6, 9)}-${val.substring(9)}`;
    } else if (val.length > 6) {
        return `${val.substring(0, 3)}.${val.substring(3, 6)}.${val.substring(6)}`;
    } else if (val.length > 3) {
        return `${val.substring(0, 3)}.${val.substring(3)}`;
    }
    return val;
};

const onInputMask = (e, field, type) => {
    let val = e.target.value;
    if (type === 'phone') form.value[field] = maskPhone(val);
    if (type === 'cep') form.value[field] = maskCEP(val);
    if (type === 'cpf') {
        form.value[field] = form.value.isEstrangeiro ? val.toUpperCase() : maskCPF(val);
    }
    if (type === 'cpfConjuge') {
        form.value[field] = form.value.isEstrangeiro ? val.toUpperCase() : maskCPF(val);
    }
};

const close = () => {
    emit('close');
};

const scrollToError = () => {
    import('vue').then(({ nextTick }) => {
        nextTick(() => {
            const firstErrorEl = document.querySelector('.border-red-500\\/50, .text-red-500');
            if (firstErrorEl) {
                firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });
    });
};

const submit = () => {
    // Sincroniza o campo clients para a tabela principal
    form.value.clients = form.value.nome;
    if (form.value.temConjuge && form.value.nomeConjuge) {
        form.value.clients += ' & ' + form.value.nomeConjuge;
    }

    // Se o número não for informado, cadastra como SN
    if (!form.value.numero || form.value.numero.trim() === '') {
        form.value.numero = 'SN';
    }

    processing.value = true;
    
    if (isEdit.value) {
        router.put(route('sales.atendimentos.update', props.initialData.id), form.value, {
            onSuccess: () => {
                close();
            },
            onError: () => {
                scrollToError();
            },
            onFinish: () => {
                processing.value = false;
            }
        });
    } else {
        router.post(route('sales.atendimentos.store'), form.value, {
            onSuccess: () => {
                close();
            },
            onError: () => {
                scrollToError();
            },
            onFinish: () => {
                processing.value = false;
            }
        });
    }
};

// Pontos de captação ativos (+ o atual do atendimento, mesmo se desativado depois)
const locations = computed(() => props.capturePoints
    .filter(p => p.active || p.value === form.value.local)
    .map(p => ({ label: p.name, value: p.value })));

// statuses foi movido para o topo e definido via SERVICE_STATUS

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

const togetherOptions = [
    { label: '0 anos', value: '0 anos' },
    ...Array.from({ length: 50 }, (_, i) => ({
        label: `${i + 1} ${i === 0 ? 'ano' : 'anos'}`,
        value: `${i + 1} ${i === 0 ? 'ano' : 'anos'}`
    }))
];

const giftOptions = computed(() => {
    const options = props.complimentaryItems?.map(item => ({
        label: item.name.toUpperCase(),
        value: item.code
    })) || [];
    return [{ label: 'NENHUMA', value: 'nenhuma' }, ...options];
});

// Lógica para limpar seleções se 'nenhuma' for escolhida ou vice-versa
// ─── Relação com o 1º Titular (Configurações → Ficha de Atendimento) ───
const relationshipEnabled = computed(() => props.formSettings?.relationship_field !== false);

// Atendimento antigo com relação diferente de casal: continua visível (somente leitura) mesmo com o campo desligado
const hasLegacyRelation = computed(() => !relationshipEnabled.value && isEdit.value
    && !!props.initialData?.tipo_relacionamento && props.initialData.tipo_relacionamento !== 'Casal/Namorados');

const showRelationField = computed(() => relationshipEnabled.value || hasLegacyRelation.value);

// Campo desligado + casal: estado civil do 2º titular acompanha o do 1º
const mirrorMaritalStatus = computed(() => !relationshipEnabled.value && form.value.tipoRelacionamento === 'Casal/Namorados');

watch(() => [form.value.temConjuge, relationshipEnabled.value, form.value.tipoRelacionamento], ([temConjuge, enabled]) => {
    if (temConjuge && !enabled && !form.value.tipoRelacionamento) {
        form.value.tipoRelacionamento = 'Casal/Namorados';
    }
}, { immediate: true });

watch(() => [form.value.estadoCivil, mirrorMaritalStatus.value, form.value.temConjuge], ([estadoCivil, mirror, temConjuge]) => {
    if (mirror && temConjuge) {
        form.value.estadoCivilConjuge = estadoCivil;
    }
}, { immediate: true });

watch(() => form.value.cortesia, (newVal, oldVal) => {
    if (!Array.isArray(newVal)) return;
    
    const hadNone = oldVal?.includes('nenhuma');
    const hasNone = newVal.includes('nenhuma');

    if (hasNone && !hadNone) {
        // Se acabou de selecionar 'nenhuma', remove todo o resto
        form.value.cortesia = ['nenhuma'];
    } else if (hasNone && newVal.length > 1) {
        // Se tinha 'nenhuma' e selecionou outra coisa, remove 'nenhuma'
        form.value.cortesia = newVal.filter(c => c !== 'nenhuma');
    }
}, { deep: true });

</script>

<template>
    <Modal :show="show" @close="close" :closeable="false" max-width="80%">
        <div class="h-[90vh] flex flex-col bg-white dark:bg-[#0f1219] rounded-[20px] shadow-2xl relative flex flex-col">
            <!-- Header (Fixed) -->
            <div class="p-5 sm:px-8 sm:py-6 border-b border-slate-200 dark:border-slate-800 relative z-20 shrink-0">
                
                <div class="relative flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-[14px] bg-brand-green/10 border border-brand-green/20 flex items-center justify-center shadow-sm">
                            <svg class="w-5 h-5 text-brand-green" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-xl font-bold text-slate-900 dark:text-white uppercase tracking-tighter">
                                {{ !isEdit ? 'Novo Atendimento' : (isReadOnly ? 'Atendimento (Visualização)' : 'Atendimento (Edição)') }}
                            </h2>
                            <p class="text-[9px] text-brand-green/60 font-bold uppercase tracking-widest mt-0.5">
                                {{ !isEdit ? 'Ficha de Qualificação Completa' : (isReadOnly ? 'Detalhamento do Registro' : 'Edição de Dados cadastrados') }}
                            </p>
                            <span v-if="initialData?.schedule_id" class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[9px] font-bold uppercase tracking-wider bg-sky-500/10 text-sky-600 dark:text-sky-400 border border-sky-500/20">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                Veio de agendamento<template v-if="initialData.schedule?.user?.name"> · {{ initialData.schedule.user.name }}</template>
                            </span>
                        </div>
                    </div>
                    <button @click="close" class="w-8 h-8 flex items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-white transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Content (Scrollable) -->
            <div class="flex-1 overflow-y-auto p-5 sm:px-8 sm:py-6 space-y-8 custom-scrollbar">
                <div v-if="!isReadOnly && Object.keys(errors || {}).length" class="p-3 rounded-xl border border-red-500/30 bg-red-500/5 text-red-600 dark:text-red-400 text-[11px] font-semibold">
                    <div class="uppercase tracking-widest text-[10px] font-black mb-1">Verifique os campos:</div>
                    <ul class="list-disc pl-4 space-y-0.5">
                        <li v-for="(msg, key) in errors" :key="key">{{ msg }}</li>
                    </ul>
                </div>
                
                <!-- Bloco 1: Identificação & Documentos -->
                <section class="space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-200 dark:border-slate-800 pb-2">
                        <div class="flex items-center gap-3">
                            <span class="w-1.5 h-6 bg-brand-green rounded-full"></span>
                            <h3 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">1. Identificação & Documentos</h3>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer scale-90">
                            <input type="checkbox" v-model="form.isEstrangeiro" :disabled="isReadOnly" class="sr-only peer">
                            <div class="w-9 h-5 bg-slate-200 dark:bg-white/5 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-slate-400 dark:after:bg-gray-500 after:border-slate-300 dark:after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:bg-amber-500 peer-checked:bg-amber-500/20 disabled:opacity-50"></div>
                            <span class="ml-2 text-[8px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-widest">Estrangeiro?</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-12 gap-x-4 gap-y-2">
                        <div v-if="showField('nome')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Nome Completo <span v-if="req('nome')" class="text-red-500">*</span></label>
                            <input v-model="form.nome" type="text" placeholder="NOME DO TITULAR" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase" :class="errors.nome ? 'border-red-500/50 dark:border-red-500/50' : 'border-slate-200 dark:border-slate-700'">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1 transition-all" v-if="errors.nome">{{ errors.nome }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                        <div v-if="showField('cpf')" class="col-span-12 sm:col-span-3 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">{{ form.isEstrangeiro ? 'Documento / Passaporte' : 'CPF' }} <span v-if="req('cpf')" class="text-red-500">*</span></label>
                            <input :value="form.cpf" @input="onInputMask($event, 'cpf', 'cpf')" type="text" :placeholder="form.isEstrangeiro ? 'DOCUMENTO' : '000.000.000-00'" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase" :class="errors.cpf ? 'border-red-500/50 dark:border-red-500/50' : 'border-slate-200 dark:border-slate-700'">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1 transition-all" v-if="errors.cpf">{{ errors.cpf }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                        <div v-if="showField('rg')" class="col-span-12 sm:col-span-3 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">RG <span v-if="req('rg')" class="text-red-500">*</span></label>
                            <input v-model="form.rg" type="text" placeholder="RG" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase" :class="errors.rg ? 'border-red-500/50 dark:border-red-500/50' : 'border-slate-200 dark:border-slate-700'">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1 transition-all" v-if="errors.rg">{{ errors.rg }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                        <div v-if="showField('nacionalidade')" class="col-span-12 sm:col-span-4 flex flex-col">
                            <SearchableSelect v-model="form.nacionalidade" :options="nationalities" label="Nacionalidade" placeholder="SELECIONE" :error="errors.nacionalidade" :disabled="isReadOnly" :required="req('nacionalidade')" />
                            <div class="h-[14px]" v-if="!errors.nacionalidade"></div>
                        </div>
                        <div v-if="showField('dataNascimento')" class="col-span-6 sm:col-span-4 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Nascimento <span v-if="req('dataNascimento')" class="text-red-500">*</span></label>
                            <input v-model="form.dataNascimento" @change="calculateAge(form.dataNascimento, 'idade')" type="date" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm" :class="errors.dataNascimento ? 'border-red-500/50 dark:border-red-500/50' : 'border-slate-200 dark:border-slate-700'">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1 transition-all" v-if="errors.dataNascimento">{{ errors.dataNascimento }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                        <div v-if="showField('idade')" class="col-span-6 sm:col-span-4 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Idade <span v-if="req('idade')" class="text-red-500">*</span></label>
                            <input v-model="form.idade" type="number" min="0" max="130" placeholder="Digite a idade" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-brand-green font-bold focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm" :class="errors.idade ? 'border-red-500/50 dark:border-red-500/50' : ''">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1" v-if="errors.idade">{{ errors.idade }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                    </div>
                </section>

                <!-- Bloco 2: Contato & Profissional -->
                <section v-if="showAny('celular1', 'celular2', 'email', 'profissao', 'estadoCivil')" class="space-y-4">
                    <div class="flex items-center gap-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                        <span class="w-1.5 h-6 bg-brand-green rounded-full"></span>
                        <h3 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">2. Contato & Profissional</h3>
                    </div>
                    <div class="grid grid-cols-12 gap-x-4 gap-y-2">
                        <div v-if="showField('celular1')" class="col-span-12 sm:col-span-4 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Celular Principal <span v-if="req('celular1')" class="text-red-500">*</span></label>
                            <input :value="form.celular1" @input="onInputMask($event, 'celular1', 'phone')" type="text" placeholder="(00) 00000-0000" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm" :class="errors.celular1 ? 'border-red-500/50 dark:border-red-500/50' : 'border-slate-200 dark:border-slate-700'">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1 transition-all" v-if="errors.celular1">{{ errors.celular1 }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                        <div v-if="showField('celular2')" class="col-span-12 sm:col-span-4 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Celular 2 (Recado) <span v-if="req('celular2')" class="text-red-500">*</span></label>
                            <input :value="form.celular2" @input="onInputMask($event, 'celular2', 'phone')" type="text" placeholder="(00) 00000-0000" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm">
                            <div class="h-[14px]"></div>
                        </div>
                        <div v-if="showField('email')" class="col-span-12 sm:col-span-4 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">E-mail <span v-if="req('email')" class="text-red-500">*</span></label>
                            <input v-model="form.email" type="email" placeholder="exemplo@email.com" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm" :class="errors.email ? 'border-red-500/50 dark:border-red-500/50' : 'border-slate-200 dark:border-slate-700'">
                            <p class="h-[14px] text-[10px] text-red-500 font-bold uppercase mt-1 px-1 transition-all" v-if="errors.email">{{ errors.email }}</p>
                            <div class="h-[14px]" v-else></div>
                        </div>
                        <div v-if="showField('profissao')" class="col-span-12 sm:col-span-5 flex flex-col">
                            <SearchableSelect v-model="form.profissao" :options="professions" allow-create create-label="Usar profissão" label="Profissão" placeholder="SELECIONE" :error="errors.profissao" :disabled="isReadOnly" :required="req('profissao')" />
                            <div class="h-[14px]" v-if="!errors.profissao"></div>
                        </div>
                        <div v-if="showField('estadoCivil')" class="col-span-12 sm:col-span-4 flex flex-col">
                            <SearchableSelect v-model="form.estadoCivil" :options="maritals" label="Estado Civil" placeholder="SELECIONE" :error="errors.estadoCivil" :disabled="isReadOnly" :required="req('estadoCivil')" />
                            <div class="h-[14px] px-1 text-[9px] font-medium text-slate-400 leading-[14px] truncate" v-if="!errors.estadoCivil">Estado civil legal do titular (vai para o contrato)</div>
                        </div>
                            <!-- tempoJuntos movido para baixo -->
                    </div>
                </section>

                <!-- Bloco 3: Composição Familiar & Renda -->
                <section v-if="showAny('temConjuge', 'quantidadeFilhos', 'rendaFamiliar') || form.temConjuge" class="bg-slate-50/50 dark:bg-slate-900/50 p-6 rounded-[20px] border border-slate-200 dark:border-slate-700 relative group/conjuge space-y-6 shadow-sm">
                    <div v-if="showField('temConjuge')" class="absolute top-0 right-0 p-4">
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" v-model="form.temConjuge" :disabled="isReadOnly" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 dark:bg-white/5 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-slate-400 dark:after:bg-gray-500 after:border-slate-300 dark:after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:after:bg-pink-500 peer-checked:bg-pink-500/20 disabled:opacity-50"></div>
                            <span class="ml-3 text-[10px] font-black text-slate-400 dark:text-gray-500 uppercase tracking-widest">{{ form.temConjuge ? 'Com 2º Titular / Acompanhante' : 'Somente 1 Titular' }}</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                        <span class="w-1.5 h-6 bg-brand-green rounded-full"></span>
                        <h3 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">3. Composição Familiar & Renda</h3>
                    </div>

                    <div class="grid grid-cols-12 gap-x-4 gap-y-6">
                        <!-- Dados do Acompanhante (Condicional) -->
                        <div v-if="form.temConjuge" class="col-span-12 grid grid-cols-12 gap-x-4 gap-y-2 p-4 bg-white dark:bg-slate-900 rounded-[16px] border border-brand-green/20 dark:border-brand-green/20 animate-in fade-in slide-in-from-top-2">
                            <div v-if="showRelationField" class="col-span-12 sm:col-span-3 flex flex-col">
                                <SearchableSelect v-model="form.tipoRelacionamento" :options="relationships" label="Relação com o 1º Titular" placeholder="SELECIONE" :error="errors.tipoRelacionamento" :disabled="isReadOnly || hasLegacyRelation"  :required="relationshipEnabled" />
                                <div class="h-[14px] px-1 text-[9px] font-medium text-slate-400 leading-[14px] truncate" v-if="!errors.tipoRelacionamento">Vínculo desta pessoa com o 1º titular</div>
                            </div>
                            <div class="col-span-12 flex flex-col" :class="showRelationField ? 'sm:col-span-9' : ''">
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Nome do 2º Titular / Acompanhante <span class="text-red-500">*</span></label>
                                <input v-model="form.nomeConjuge" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                                <div class="h-[14px]"></div>
                            </div>
                            <div v-if="showField('cpfConjuge')" class="col-span-12 sm:col-span-3 flex flex-col">
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">{{ form.isEstrangeiro ? 'Documento / Passaporte' : 'CPF' }} <span v-if="req('cpfConjuge')" class="text-red-500">*</span></label>
                                <input :value="form.cpfConjuge" @input="onInputMask($event, 'cpfConjuge', 'cpfConjuge')" type="text" :placeholder="form.isEstrangeiro ? 'DOCUMENTO' : '000.000.000-00'" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                                <div class="h-[14px]"></div>
                            </div>
                            <div v-if="showField('rgConjuge')" class="col-span-12 sm:col-span-3 flex flex-col">
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">RG <span v-if="req('rgConjuge')" class="text-red-500">*</span></label>
                                <input v-model="form.rgConjuge" type="text" placeholder="RG" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                                <div class="h-[14px]"></div>
                            </div>
                            <div v-if="showField('dataNascimentoConjuge')" class="col-span-6 sm:col-span-3 flex flex-col">
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Nascimento <span v-if="req('dataNascimentoConjuge')" class="text-red-500">*</span></label>
                                <input v-model="form.dataNascimentoConjuge" @change="calculateAge(form.dataNascimentoConjuge, 'idadeConjuge')" type="date" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm">
                                <div class="h-[14px]"></div>
                            </div>
                            <div v-if="showField('idadeConjuge')" class="col-span-6 sm:col-span-2 flex flex-col">
                                <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Idade <span v-if="req('idadeConjuge')" class="text-red-500">*</span></label>
                                <input v-model="form.idadeConjuge" type="number" min="0" max="130" placeholder="Idade" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-brand-green font-bold focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm">
                                <div class="h-[14px]"></div>
                            </div>
                            <div v-if="showField('nacionalidadeConjuge')" class="col-span-12 sm:col-span-4 flex flex-col">
                                <SearchableSelect v-model="form.nacionalidadeConjuge" :options="nationalities" label="Nacionalidade" placeholder="SELECIONE" :disabled="isReadOnly" :required="req('nacionalidadeConjuge')" />
                                <div class="h-[14px]"></div>
                            </div>
                            <div v-if="showField('estadoCivilConjuge')" class="col-span-12 sm:col-span-3 flex flex-col">
                                <SearchableSelect v-model="form.estadoCivilConjuge" :options="maritals" label="Estado Civil do 2º Titular" placeholder="SELECIONE" :error="errors.estadoCivilConjuge" :disabled="isReadOnly || mirrorMaritalStatus" :required="req('estadoCivilConjuge')" />
                                <div class="h-[14px] px-1 text-[9px] font-medium text-slate-400 leading-[14px] truncate">{{ mirrorMaritalStatus ? 'Igual ao do 1º titular' : 'Estado civil legal (vai para o contrato)' }}</div>
                            </div>
                            <div v-if="showField('profissaoConjuge')" class="col-span-12 sm:col-span-12 flex flex-col">
                                <SearchableSelect v-model="form.profissaoConjuge" :options="professions" allow-create create-label="Usar profissão" label="Profissão do 2º Titular" placeholder="SELECIONE" :disabled="isReadOnly" :required="req('profissaoConjuge')" />
                                <div class="h-[14px]"></div>
                            </div>
                        </div>

                        <div class="col-span-12 sm:col-span-3 flex flex-col" v-if="(form.temConjuge && form.tipoRelacionamento === 'Casal/Namorados') && showField('quantidadeFilhos')">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Quantidade de Filhos <span v-if="req('quantidadeFilhos')" class="text-red-500">*</span></label>
                            <input v-model="form.quantidadeFilhos" type="number" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm">
                            <div class="h-[14px]"></div>
                        </div>
                        
                        <div class="col-span-12 sm:col-span-3 flex flex-col" v-if="(form.temConjuge && form.tipoRelacionamento === 'Casal/Namorados') && showField('tempoJuntos')">
                            <SearchableSelect v-model="form.tempoJuntos" :options="togetherOptions" label="Tempo Juntos" placeholder="TEMPO..." :error="errors.tempoJuntos" :disabled="isReadOnly" :required="req('tempoJuntos')" />
                            <div class="h-[14px]" v-if="!errors.tempoJuntos"></div>
                        </div>

                        <div v-if="showField('rendaFamiliar')" class="col-span-12 flex flex-col" :class="(form.temConjuge && form.tipoRelacionamento === 'Casal/Namorados') ? 'sm:col-span-6' : 'sm:col-span-12'">
                            <SearchableSelect v-model="form.rendaFamiliar" :options="incomes" label="Renda Mensal" placeholder="SELECIONE A FAIXA DE RENDA" :error="errors.rendaFamiliar" :disabled="isReadOnly" :required="req('rendaFamiliar')" />
                            <div class="h-[14px]" v-if="!errors.rendaFamiliar"></div>
                        </div>
                    </div>
                </section>

                <!-- Bloco 4: Origem, Endereço & Logística -->
                <section v-if="showAny('cep', 'rua', 'numero', 'bairro', 'cidade', 'estado', 'complemento', 'pontoReferencia', 'local', 'opc_id', 'qualification', 'cortesia')" class="space-y-4">
                    <div class="flex items-center gap-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                        <span class="w-1.5 h-6 bg-brand-green rounded-full"></span>
                        <h3 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">4. Origem, Endereço & Logística</h3>
                    </div>
                    
                    <div class="grid grid-cols-12 gap-x-4 gap-y-2">
                        <div v-if="showField('cep')" class="col-span-12 sm:col-span-3 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">CEP <span v-if="req('cep')" class="text-red-500">*</span></label>
                            <div class="relative h-[38px]">
                                <input :value="form.cep" @input="onInputMask($event, 'cep', 'cep')" @blur="lookupCEP" type="text" placeholder="00000-000" :disabled="isReadOnly" class="w-full h-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 pr-9 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm">
                                <div class="absolute right-3 top-1/2 -translate-y-1/2">
                                    <!-- Spinner de carregamento -->
                                    <svg v-if="isLoadingCEP" class="w-3.5 h-3.5 text-orange-500 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                    </svg>
                                    <!-- Ícone padrão -->
                                    <svg v-else class="w-3 h-3 text-orange-500/50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                </div>
                            </div>
                            <div class="h-[14px] flex items-center">
                                <span v-if="isLoadingCEP" class="flex items-center gap-1 text-[9px] font-bold text-orange-500 uppercase tracking-widest animate-pulse px-1">
                                    <svg class="w-2.5 h-2.5 animate-spin shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    Buscando endereço...
                                </span>
                            </div>
                        </div>
                        <div v-if="showField('rua')" class="col-span-12 sm:col-span-7 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Logradouro (Rua/Av) <span v-if="req('rua')" class="text-red-500">*</span></label>
                            <input v-model="form.rua" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                            <div class="h-[14px]"></div>
                        </div>
                        <div v-if="showField('numero')" class="col-span-12 sm:col-span-2 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Nº <span v-if="req('numero')" class="text-red-500">*</span></label>
                            <input v-model="form.numero" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                            <div class="h-[14px]"></div>
                        </div>
                        <div v-if="showField('bairro')" class="col-span-12 sm:col-span-5 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Bairro <span v-if="req('bairro')" class="text-red-500">*</span></label>
                            <input v-model="form.bairro" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                            <div class="h-[14px]"></div>
                        </div>
                        <div v-if="showField('cidade')" class="col-span-12 sm:col-span-5 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Cidade <span v-if="req('cidade')" class="text-red-500">*</span></label>
                            <input v-model="form.cidade" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                            <div class="h-[14px]"></div>
                        </div>
                        <div v-if="showField('estado')" class="col-span-12 sm:col-span-2 flex flex-col">
                            <SearchableSelect v-model="form.estado" :options="states" label="UF" placeholder="UF" :disabled="isReadOnly" :required="req('estado')" />
                            <div class="h-[14px]"></div>
                        </div>
                        
                        <div v-if="showField('complemento')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Complemento <span v-if="req('complemento')" class="text-red-500">*</span></label>
                            <input v-model="form.complemento" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                            <div class="h-[14px]"></div>
                        </div>
                        <div v-if="showField('pontoReferencia')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Ponto de Referência <span v-if="req('pontoReferencia')" class="text-red-500">*</span></label>
                            <input v-model="form.pontoReferencia" type="text" :disabled="isReadOnly" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase">
                            <div class="h-[14px]"></div>
                        </div>

                        <div v-if="showField('local')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <SearchableSelect v-model="form.local" :options="locations" label="Ponto de captação" placeholder="SELECIONE" :error="errors.local" :disabled="isReadOnly" :required="req('local')" />
                            <div class="h-[14px]" v-if="!errors.local"></div>
                        </div>
                        <div v-if="showField('opc_id')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <SearchableSelect v-model="form.opc_id" :options="promoters" label="Promotor Responsável" placeholder="NENHUM" :error="errors.opc_id" :disabled="isReadOnly" :required="req('opc_id')" />
                            <div class="h-[14px]" v-if="!errors.opc_id"></div>
                        </div>
                        <div v-if="showField('qualification')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <SearchableSelect v-model="form.qualification" :options="qualifications.map(q => ({ label: q.code + ' - ' + q.name, value: q.code }))" label="Qualificação Atual" placeholder="SELECIONE" :error="errors.qualification" :disabled="isReadOnly || !can('atendimentos.alterar_qualificacao')"  required />
                            <div class="h-[14px]" v-if="!errors.qualification"></div>
                        </div>
                        <div v-if="showField('cortesia')" class="col-span-12 sm:col-span-6 flex flex-col">
                            <SearchableSelect v-model="form.cortesia" :options="giftOptions" label="Cortesias Entregues" placeholder="SELECIONE" multiple :error="errors.cortesia" :disabled="isReadOnly" :required="req('cortesia')" />
                            <div class="h-[14px]" v-if="!errors.cortesia"></div>
                        </div>
                    </div>
                </section>

                <!-- Bloco 5: Observações -->
                <section v-if="showAny('viagensPorAno', 'observacoes')" class="space-y-3">
                    <div class="flex items-center gap-3 border-b border-slate-200 dark:border-slate-800 pb-2">
                        <span class="w-1.5 h-6 bg-brand-green rounded-full"></span>
                        <h3 class="text-[10px] font-bold text-slate-500 uppercase tracking-widest">5. Observações do Atendimento</h3>
                    </div>
                    <div v-if="showField('viagensPorAno')" class="flex flex-col sm:w-64">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Quantidade de Viagens por Ano <span v-if="req('viagensPorAno')" class="text-red-500">*</span></label>
                        <input v-model="form.viagensPorAno" type="number" min="0" max="365" step="1" inputmode="numeric" :disabled="isReadOnly" placeholder="EX: 2" class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-2.5 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm disabled:opacity-50 placeholder:text-slate-400 dark:placeholder:text-slate-500">
                        <div v-if="errors.viagensPorAno" class="text-red-500 text-[10px] mt-1 px-1 font-medium">{{ errors.viagensPorAno }}</div>
                    </div>
                    <div v-if="showField('observacoes')" class="flex flex-col">
                        <label class="block text-[10px] font-bold text-slate-500 uppercase tracking-widest px-1">Detalhes Adicionais <span v-if="req('observacoes')" class="text-red-500">*</span></label>
                        <p v-if="errors.observacoes" class="text-red-500 text-[10px] mt-1 px-1 font-medium">{{ errors.observacoes }}</p>
                        <textarea v-model="form.observacoes" rows="3" :disabled="isReadOnly" placeholder="DETALHES RELEVANTES SOBRE O PERFIL, NEGOCIAÇÃO OS LOGÍSTICA..." class="w-full bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 rounded-xl px-4 py-3 text-sm text-slate-900 dark:text-white focus:outline-none focus:border-brand-green/40 focus:ring-1 focus:ring-brand-green/40 transition-all shadow-sm uppercase placeholder:text-slate-400 dark:placeholder:text-slate-500 resize-none disabled:opacity-50"></textarea>
                    </div>
                </section>
            </div>

            <!-- Footer (Fixed) -->
            <div class="p-5 sm:px-8 sm:py-4 border-t border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f1219] relative z-20 shrink-0 rounded-b-[20px]">
                <!-- Modo Edição de Registro Existente -->
                <div v-if="isEdit" class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                    <button 
                        @click="isReadOnly ? close() : (isReadOnly = true)"
                        class="order-2 sm:order-1 flex-1 py-3 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-white rounded-[12px] font-bold uppercase text-[10px] tracking-widest transition-all shadow-sm flex items-center justify-center"
                    >
                        {{ isReadOnly ? 'Fechar' : 'Cancelar Edição' }}
                    </button>
                    <button 
                        v-if="can('atendimentos.editar')"
                        @click="isReadOnly ? (isReadOnly = false) : submit()"
                        :disabled="processing"
                        class="order-1 sm:order-2 flex-[2] py-3 bg-brand-green hover:bg-brand-green/90 text-white rounded-[12px] font-bold uppercase text-[10px] tracking-widest shadow-sm active:scale-95 transition-all flex items-center justify-center disabled:opacity-50"
                    >
                        <svg v-if="processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        {{ processing ? 'Salvando...' : (isReadOnly ? 'Editar Atendimento' : 'Salvar Alterações') }}
                    </button>
                    <!-- Botão de Proposta -->
                    <button 
                        v-if="isReadOnly"
                        @click="showProposalModal = true"
                        class="order-0 sm:order-last flex-[3] py-3 rounded-[12px] font-bold uppercase text-[10px] tracking-widest shadow-sm active:scale-95 transition-all flex items-center justify-center gap-2"
                        :class="initialData.proposal ? 'bg-amber-600 hover:bg-amber-500 shadow-amber-500/20' : 'bg-emerald-600 hover:bg-emerald-500 shadow-emerald-500/20'"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ initialData.proposal ? 'Visualizar Proposta' : 'Preencher Proposta' }}
                    </button>
                </div>
                <!-- Modo Novo Registro -->
                <div v-else class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                    <button 
                        @click="close"
                        class="order-2 sm:order-1 flex-1 py-3 bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-white rounded-[12px] font-bold uppercase text-[10px] tracking-widest transition-all shadow-sm flex items-center justify-center"
                    >
                        Descartar
                    </button>
                    <button 
                        @click="submit"
                        :disabled="processing"
                        class="order-1 sm:order-2 flex-[2] py-3 bg-brand-green hover:bg-brand-green/90 text-white rounded-[12px] font-bold uppercase text-[10px] tracking-widest shadow-sm active:scale-95 transition-all flex items-center justify-center disabled:opacity-50"
                    >
                        <svg v-if="processing" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                        {{ processing ? 'Cadastrando...' : 'Cadastrar Atendimento' }}
                    </button>
                </div>
            </div>
        </div>
    </Modal>

    <!-- Modal de Proposta -->
    <ProposalFormModal 
        :show="showProposalModal" 
        :service="initialData" 
        @close="showProposalModal = false" 
    />
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.1);
}

select option {
    background-color: white !important;
    color: #0f172a !important;
}

.dark select option {
    background-color: #0d1117 !important;
    color: white !important;
}
</style>
