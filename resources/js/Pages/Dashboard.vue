<script setup>
import { ref, computed, watch } from 'vue';
import { usePage, router } from '@inertiajs/vue3';

const props = defineProps({
    current_month: Number,
    current_year: Number,
    current_goal: Object,
    total_sales_revenue: {
        type: Number,
        default: 0
    },
    total_contracts: {
        type: Number,
        default: 0
    },
    chart_sales_data: {
        type: Array,
        default: () => []
    },
    chart_services_data: {
        type: Array,
        default: () => []
    },
    // Atendimentos do mês, sem as qualificações fora do cálculo (ex.: NT)
    total_services: {
        type: Number,
        default: 0
    },
    // Contratos aprovados vindos de atendimentos que entram no cálculo
    conversion_contracts: {
        type: Number,
        default: 0
    },
    ranking_promotores: {
        type: Array,
        default: () => []
    },
    ranking_consultores: {
        type: Array,
        default: () => []
    },
    ranking_supervisores: {
        type: Array,
        default: () => []
    }
});

const can = (permission) => {
    return usePage().props.auth.permissions.includes(permission) || usePage().props.auth.roles.includes('admin');
};

const currentMonthName = computed(() => {
    const d = new Date(props.current_year || new Date().getFullYear(), (props.current_month || (new Date().getMonth() + 1)) - 1, 1);
    return d.toLocaleString('pt-BR', { month: 'long' }).replace(/^\w/, c => c.toUpperCase());
});
const currentYear = computed(() => props.current_year || new Date().getFullYear());
const currentMonthNumeric = computed(() => props.current_month || (new Date().getMonth() + 1));
const currentDay = computed(() => {
    const today = new Date();
    if (today.getMonth() + 1 === currentMonthNumeric.value && today.getFullYear() === currentYear.value) {
        return today.getDate();
    }
    return daysInMonth.value;
});
const daysInMonth = computed(() => new Date(currentYear.value, currentMonthNumeric.value, 0).getDate());

import Dropdown from '@/Components/Dropdown.vue';

const selectedMonth = ref(props.current_month || (new Date().getMonth() + 1));
const selectedYear = ref(props.current_year || new Date().getFullYear());

watch(() => props.current_month, (val) => {
    if (val) selectedMonth.value = val;
});
watch(() => props.current_year, (val) => {
    if (val) selectedYear.value = val;
});

const availableMonths = [
    { value: 1, label: 'Janeiro', short: 'Jan' },
    { value: 2, label: 'Fevereiro', short: 'Fev' },
    { value: 3, label: 'Março', short: 'Mar' },
    { value: 4, label: 'Abril', short: 'Abr' },
    { value: 5, label: 'Maio', short: 'Mai' },
    { value: 6, label: 'Junho', short: 'Jun' },
    { value: 7, label: 'Julho', short: 'Jul' },
    { value: 8, label: 'Agosto', short: 'Ago' },
    { value: 9, label: 'Setembro', short: 'Set' },
    { value: 10, label: 'Outubro', short: 'Out' },
    { value: 11, label: 'Novembro', short: 'Nov' },
    { value: 12, label: 'Dezembro', short: 'Dez' },
];

const selectPeriod = (monthValue) => {
    selectedMonth.value = monthValue;
    router.visit(route('dashboard', { month: selectedMonth.value, year: selectedYear.value }), {
        preserveState: true,
        preserveScroll: true
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value || 0);
};

const revenueTarget = computed(() => props.current_goal ? props.current_goal.revenue_target : 0);
const contractsTarget = computed(() => props.current_goal ? props.current_goal.contracts_target : 0);

const remainingBalance = computed(() => Math.max(0, revenueTarget.value - props.total_sales_revenue));
const goalPercentage = computed(() => {
    if (revenueTarget.value <= 0) return 0;
    return Math.min(100, Math.round((props.total_sales_revenue / revenueTarget.value) * 100));
});

const dailyGoal = computed(() => daysInMonth.value > 0 ? (revenueTarget.value / daysInMonth.value) : 0);
// Ticket médio = valor vendido ÷ contratos aprovados no mês
const averageTicket = computed(() => props.total_contracts > 0 ? props.total_sales_revenue / props.total_contracts : 0);

const dailyAverage = computed(() => currentDay.value > 0 ? (props.total_sales_revenue / currentDay.value) : 0);
const isDailyGoalExceeded = computed(() => dailyAverage.value >= dailyGoal.value);

// Aproveitamento: ignora qualificações marcadas como "não entra no cálculo" (ex.: NT)
const conversionRate = computed(() => {
    if (props.total_services <= 0) return 0;
    return (props.conversion_contracts / props.total_services) * 100;
});
const formatConversionRate = (val) => val.toFixed(1).replace('.', ',') + '%';

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import SalesChart from '@/Components/Dashboard/SalesChart.vue';
import GoalProgress from '@/Components/Dashboard/GoalProgress.vue';
import ConsultantList from '@/Components/Dashboard/ConsultantList.vue';
import BarChart from '@/Components/Dashboard/BarChart.vue';
import DoughnutChart from '@/Components/Dashboard/DoughnutChart.vue';
import RankingCard from '@/Components/Dashboard/RankingCard.vue';

const activeTab = ref('vendas');

const rankingSellers = [
    { name: 'Em breve', avatar: 'https://ui-avatars.com/api/?name=S&color=7F9CF5&background=EBF4FF', value: 'R$ 0,00' }
];

const consultantsData = [
    { name: 'Ana Silva', sales: 42, total: 125000 },
    { name: 'Bruno Costa', sales: 38, total: 110000 },
    { name: 'Carla Dias', sales: 35, total: 98000 },
    { name: 'Diego Ramos', sales: 29, total: 85000 },
    { name: 'Elaine Oliveira', sales: 24, total: 72000 },
];

const teamsData = {
    labels: ['Equipe Alpha', 'Equipe Beta', 'Equipe Gamma', 'Equipe Delta'],
    datasets: [{
        label: 'Vendas',
        data: [150, 120, 180, 90],
        backgroundColor: ['#6366f1', '#8b5cf6', '#a78bfa', '#c4b5fd'],
        borderRadius: 6,
    }]
};

const sourcesVendasData = {
    labels: ['WhatsApp', 'Instagram', 'Google', 'Facebook'],
    datasets: [{
        data: [45, 25, 20, 10],
        backgroundColor: ['#25D366', '#E1306C', '#4285F4', '#1877F2'],
        borderWidth: 0,
        hoverOffset: 8
    }]
};

const sourcesLeadsData = {
    labels: ['WhatsApp', 'Instagram', 'Google', 'Facebook'],
    datasets: [{
        data: [1200, 800, 600, 400],
        backgroundColor: ['#25D366', '#E1306C', '#4285F4', '#1877F2'],
        borderWidth: 0,
        hoverOffset: 8
    }]
};

const chartData = computed(() => {
    return {
        labels: Array.from({ length: daysInMonth.value }, (_, i) => {
            return (i + 1).toString().padStart(2, '0');
        }),
        datasets: [
            {
                label: 'Vendas',
                data: props.chart_sales_data.length ? props.chart_sales_data : Array(daysInMonth.value).fill(0),
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.08)',
                fill: true,
                tension: 0.4,
                pointBackgroundColor: '#6366f1',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6,
            },
            {
                label: 'Atendimentos',
                data: props.chart_services_data.length ? props.chart_services_data : Array(daysInMonth.value).fill(0),
                borderColor: '#a78bfa',
                backgroundColor: 'transparent',
                tension: 0.4,
                pointBackgroundColor: '#a78bfa',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 3,
                pointHoverRadius: 5,
            }
        ]
    };
});
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <!-- ═══════════════════════════════════════════════════
                 Dashboard Header — Unified bar
            ════════════════════════════════════════════════════ -->
            <div class="dash-header">

                <!-- ── Left block: title + subtitle ── -->
                <div class="dash-header-left">
                    <Dropdown align="left" width="64">
                        <template #trigger>
                            <div class="dash-period-badge cursor-pointer group hover:bg-indigo-100 transition-colors">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ currentMonthName }} {{ currentYear }}</span>
                                <svg class="w-3 h-3 opacity-50 group-hover:opacity-100 ml-1 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </template>

                        <template #content>
                            <div class="p-4 w-64" @click.stop>
                                <!-- Seletor de Ano -->
                                <div class="flex items-center justify-between mb-4">
                                    <button @click="selectedYear--" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-md transition-colors text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
                                    </button>
                                    <span class="font-bold text-gray-900 dark:text-white text-[15px]">{{ selectedYear }}</span>
                                    <button @click="selectedYear++" class="p-1.5 hover:bg-gray-100 dark:hover:bg-gray-800 rounded-md transition-colors text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                                    </button>
                                </div>
                                
                                <!-- Grade de Meses -->
                                <div class="grid grid-cols-3 gap-2">
                                    <button 
                                        v-for="m in availableMonths" 
                                        :key="m.value" 
                                        @click="selectPeriod(m.value)"
                                        class="py-2 text-center rounded-lg text-sm font-medium transition-all"
                                        :class="selectedMonth === m.value && props.current_year === selectedYear 
                                            ? 'bg-indigo-600 text-white shadow-md' 
                                            : 'text-gray-700 dark:text-gray-300 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 hover:text-indigo-600 dark:hover:text-indigo-400'"
                                    >
                                        {{ m.short }}
                                    </button>
                                </div>
                            </div>
                        </template>
                    </Dropdown>
                    <h1 class="dash-title">Dashboard</h1>
                    <p class="dash-subtitle">Visão geral de performance da Sala de Vendas</p>
                </div>

                <!-- ── Right block: controls ── -->
                <div class="dash-header-right">

                    <!-- Sala de Vendas selector -->
                    <div class="dash-selector">
                        <div class="dash-selector-icon">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                        <span>Sala de Vendas</span>
                        <svg class="w-3.5 h-3.5 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>

                    <!-- Divider -->
                    <div class="dash-divider"></div>

                    <!-- Tabs -->
                    <div class="dash-tabs">
                        <button
                            @click="activeTab = 'vendas'"
                            class="dash-tab"
                            :class="activeTab === 'vendas' ? 'dash-tab-active' : 'dash-tab-inactive'"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Vendas
                        </button>
                        <button
                            @click="activeTab = 'meta'"
                            class="dash-tab"
                            :class="activeTab === 'meta' ? 'dash-tab-active' : 'dash-tab-inactive'"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            Meta
                        </button>
                    </div>
                </div>
            </div>
        </template>



        <!-- ── KPI Cards ────────────────────────────────────── -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 gap-4 mb-6 animate-fade-in-up stagger-1">
            <StatCard title="Meta Total" :value="formatCurrency(revenueTarget)" trend="+12,5%" :trend-up="true">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard title="Valor Vendido" :value="formatCurrency(total_sales_revenue)" trend="+4,3%" :trend-up="true">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard title="Saldo Restante" :value="formatCurrency(remainingBalance)" trend="-2,1%" :trend-up="false">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard 
                :title="revenueTarget > 0 ? (isDailyGoalExceeded ? 'Meta/Dia (Superada)' : 'Meta/Dia (Abaixo)') : 'Meta/Dia'" 
                :value="formatCurrency(dailyGoal)" 
                :trend="revenueTarget > 0 ? (isDailyGoalExceeded ? 'Dentro do ideal' : 'Abaixo do ideal') : ''" 
                :trend-up="isDailyGoalExceeded">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-7.714 2.143L11 21l-2.286-6.857L1 12l7.714-2.143L11 3z" />
                    </svg>
                </template>
            </StatCard>
        </div>

        <!-- ── Sales Chart ─────────────────────────────────── -->
        <div class="card mb-6 animate-fade-in-up stagger-2">
            <div class="card-header">
                <div>
                    <h3 class="card-title">Vendas por dia</h3>
                    <p class="card-subtitle">Evolução diária de vendas e atendimentos</p>
                </div>
                <div class="legend">
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #6366f1;"></span>
                        <span>Vendas</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-dot" style="background: #a78bfa;"></span>
                        <span>Atendimentos</span>
                    </div>
                </div>
            </div>

            <SalesChart :data="chartData" />
            <GoalProgress :percentage="goalPercentage" />
        </div>

        <!-- ── Secondary KPI Cards (Atendimentos & Sócios) ── -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-4 mb-6 animate-fade-in-up stagger-2">
            <StatCard title="Total de Vendas" :value="formatCurrency(total_sales_revenue)" trend="+8,4%" :trend-up="true">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard title="Ticket Médio" :value="formatCurrency(averageTicket)" :trend="null" :subtitle="`${total_contracts} contrato(s) no mês`">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard title="Novos Sócios" :value="total_contracts.toString()" trend="+12,5%" :trend-up="true">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard title="Atendimentos" :value="total_services.toString()" trend="-2,1%" :trend-up="false">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z" />
                    </svg>
                </template>
            </StatCard>

            <StatCard title="Aproveitamento" :value="formatConversionRate(conversionRate)" trend="+5,2%" :trend-up="true">
                <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </template>
            </StatCard>
        </div>


        <!-- ── Ranking de Vendas ─────────────────────────── -->
        <div class="animate-fade-in-up stagger-5">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Ranking de Vendas</h2>
                    <p class="section-subtitle">Top 5 por valor em propostas · {{ currentMonthName }} de {{ currentYear }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 lg:gap-6">
                <RankingCard title="Promotores" subtitle="OPC" :sellers="ranking_promotores" accent="#5A6B46" />
                <RankingCard title="Consultores" subtitle="Liner" :sellers="ranking_consultores" accent="#2C5160" />
                <RankingCard title="Supervisores" subtitle="Closer" :sellers="ranking_supervisores" accent="#A26B45" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* ── Tab Buttons ──────────────────────────────────────── */
.tab-btn {
    padding: 6px 16px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.15s ease;
    cursor: pointer;
    border: none;
    outline: none;
}

.tab-btn-active {
    background: #ffffff;
    color: #6366f1;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.dark .tab-btn-active {
    background: rgba(99, 102, 241, 0.15);
    color: #a5b4fc;
    box-shadow: none;
}

.tab-btn-inactive {
    background: transparent;
    color: #64748b;
}

.tab-btn-inactive:hover {
    color: #1e293b;
    background: rgba(255, 255, 255, 0.5);
}

.dark .tab-btn-inactive {
    color: #475569;
}

.dark .tab-btn-inactive:hover {
    color: #94a3b8;
    background: rgba(255,255,255,0.04);
}

/* ── Filter Pills ────────────────────────────────────── */
.filter-pill {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 7px 12px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 500;
    color: var(--text-secondary);
    cursor: pointer;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.filter-pill:hover {
    border-color: var(--primary-border);
    color: var(--text-main);
}

/* ── Action Button ───────────────────────────────────── */
.action-btn {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid var(--border-color);
    background: var(--card-bg);
    color: var(--text-secondary);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    flex-shrink: 0;
}

.action-btn:hover {
    border-color: var(--primary-border);
    color: var(--primary);
    background: var(--primary-light);
}

/* ── Cards ───────────────────────────────────────────── */
.card {
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 24px;
    box-shadow: var(--shadow-card);
    transition: box-shadow 0.25s ease, transform 0.25s ease, border-color 0.25s ease;
}

.card:hover {
    box-shadow: var(--shadow-card-hover);
    transform: translateY(-3px);
    border-color: var(--primary-border);
}

.card-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 18px;
    gap: 12px;
}

.card-title {
    font-size: 15px;
    font-weight: 700;
    color: var(--text-main);
    line-height: 1.2;
    font-family: var(--font-heading);
}

.card-subtitle {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 2px;
}

/* ── Legend ──────────────────────────────────────────── */
.legend {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-shrink: 0;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    color: var(--text-muted);
    font-weight: 500;
}

.legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}

/* ── Section Header ──────────────────────────────────── */
.section-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 16px;
    gap: 12px;
}

.section-title {
    font-size: 17px;
    font-weight: 700;
    color: var(--text-main);
    font-family: var(--font-heading);
}

.section-subtitle {
    font-size: 12px;
    color: var(--text-muted);
    margin-top: 2px;
}

/* ── Dashboard Header ────────────────────────────────── */
.dash-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 24px;
    flex-wrap: wrap;
}

.dash-header-left {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.dash-period-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 600;
    color: var(--primary);
    background: var(--primary-light);
    border: 1px solid var(--primary-border);
    padding: 3px 9px;
    border-radius: 999px;
    width: fit-content;
    margin-bottom: 6px;
    letter-spacing: 0.02em;
}

.dash-title {
    font-family: var(--font-heading);
    font-size: 22px;
    font-weight: 800;
    color: var(--text-main);
    line-height: 1.1;
    letter-spacing: -0.4px;
}

.dash-subtitle {
    font-size: 12.5px;
    color: var(--text-muted);
    margin-top: 3px;
}

/* Right block */
.dash-header-right {
    display: flex;
    align-items: center;
    gap: 8px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 12px;
    padding: 6px 10px;
    box-shadow: var(--shadow-card);
    flex-shrink: 0;
}

/* Divider */
.dash-divider {
    width: 1px;
    height: 20px;
    background: var(--border-color);
    flex-shrink: 0;
}

/* Sala selector */
.dash-selector {
    display: flex;
    align-items: center;
    gap: 7px;
    padding: 5px 10px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 500;
    color: var(--text-secondary);
    transition: all 0.15s ease;
    white-space: nowrap;
}

.dash-selector:hover {
    background: var(--primary-light);
    color: var(--primary);
}

.dash-selector-icon {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    background: var(--primary-light);
    border: 1px solid var(--primary-border);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary);
    flex-shrink: 0;
}

/* Tabs inside the header bar */
.dash-tabs {
    display: flex;
    gap: 2px;
}

.dash-tab {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 7px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.dash-tab-active {
    background: var(--primary-light);
    color: var(--primary);
    border-color: var(--primary-border);
}

.dash-tab-inactive {
    background: transparent;
    color: var(--text-muted);
}

.dash-tab-inactive:hover {
    background: var(--nav-hover-bg);
    color: var(--text-secondary);
}

/* Icon button */
.dash-icon-btn {
    width: 32px;
    height: 32px;
    border-radius: 7px;
    border: 1px solid transparent;
    background: transparent;
    color: var(--text-muted);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    flex-shrink: 0;
}

.dash-icon-btn:hover {
    background: var(--primary-light);
    border-color: var(--primary-border);
    color: var(--primary);
}
</style>
