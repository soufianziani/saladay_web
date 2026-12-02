<script setup lang="ts">
import PosLayout from '@/layouts/PosLayout.vue';
import { formatPosDate } from '@/lib/ticket-clock';
import { isCashAmount } from '@/types/cash-count';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';

interface Session {
    id: number;
    cash_register: { name: string } | null;
    user: { name: string } | null;
    opened_at: string;
    closed_at: string | null;
    closing_cash_counted: string;
    closing_cash_expected: string;
    closing_variance: string;
    closing_card_total: string | null;
    closing_card_counted: string | null;
}

const props = defineProps<{
    sessions: { data: Session[]; prev_page_url: string | null; next_page_url: string | null };
    openSessions: Session[];
    selected: Session | null;
    currentExpected: number | null;
    reports: { customer_sales_report: { text: string }; complimentary_meals_report: { text: string | null } } | null;
    corrections: {
        id: number;
        authorized_by: { name: string } | null;
        created_at: string;
        metadata: { previous_counted: number; corrected_counted: number; reason: string; previous_card_counted?: number | null; corrected_card_counted?: number | null };
    }[];
}>();

const amount = ref<number | string>('');
const cardAmount = ref<number | string>('');
const reason = ref('');
const busy = ref(false);
const error = ref('');
const printing = ref(false);
const printMessage = ref('');
const money = new Intl.NumberFormat('fr-MA', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const cash = (value: string | number) => money.format(Number(value)) + ' DH';
const canCorrect = computed(() => {
    const session = props.selected;
    if (!session || busy.value || !isCashAmount(amount.value) || !reason.value.trim()) return false;
    const cashChanged = Number(amount.value) !== Number(session.closing_cash_counted);
    if (session.closing_card_counted === null) return cashChanged;
    return isCashAmount(cardAmount.value) && (cashChanged || Number(cardAmount.value) !== Number(session.closing_card_counted));
});

watch(() => props.selected, (session) => {
    amount.value = session?.closing_cash_counted ?? '';
    cardAmount.value = session?.closing_card_counted ?? '';
    reason.value = '';
    error.value = '';
    printMessage.value = '';
}, { immediate: true });

async function printReports() {
    if (!props.selected || printing.value) return;
    printing.value = true;
    printMessage.value = '';
    try {
        const reportType = props.reports?.complimentary_meals_report.text ? 'both' : 'sales';
        const { data } = await axios.post(`/pos/shifts/${props.selected.id}/print-reports`, { report_type: reportType });
        const results = data.print_result;
        printMessage.value = results?.sales_status === 'failed' || results?.complimentary_status === 'failed'
            ? 'Échec de l’impression d’un rapport.'
            : 'Impression demandée.';
    } catch {
        printMessage.value = 'Impossible d’imprimer les rapports.';
    } finally {
        printing.value = false;
    }
}

async function correctCount() {
    const session = props.selected;
    if (!session || !canCorrect.value) return;
    busy.value = true;
    error.value = '';
    try {
        await axios.patch(`/pos/cash-counts/${session.id}`, {
            closing_cash_counted: amount.value,
            previous_counted: session.closing_cash_counted,
            ...(session.closing_card_counted === null ? {} : {
                closing_card_counted: cardAmount.value,
                previous_card_counted: session.closing_card_counted,
            }),
            reason: reason.value.trim(),
        });
        router.reload({ onFinish: () => { busy.value = false; } });
    } catch (failure) {
        error.value = axios.isAxiosError(failure) ? failure.response?.data?.message || 'Impossible de corriger le comptage.' : 'Impossible de corriger le comptage.';
        busy.value = false;
    }
}
</script>

<template>
    <Head title="Comptages de caisse" />
    <PosLayout>
        <main class="mx-auto w-full max-w-5xl space-y-5 p-5">
            <h1 class="text-xl font-extrabold">Comptages de caisse</h1>
            <section v-if="selected" class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5">
                <h2 class="font-bold">Session #{{ selected.id }} · {{ selected.cash_register?.name ?? 'Caisse non attribuée' }}</h2>
                <dl class="grid gap-3 rounded-xl bg-gray-50 p-3 text-sm sm:grid-cols-3">
                    <div><dt>Espèces attendues</dt><dd class="font-bold">{{ cash(currentExpected ?? selected.closing_cash_expected) }}</dd></div>
                    <div v-if="currentExpected === null"><dt>Espèces comptées</dt><dd class="font-bold">{{ cash(selected.closing_cash_counted) }}</dd></div>
                    <div v-if="currentExpected === null"><dt>Écart espèces</dt><dd class="font-bold">{{ cash(selected.closing_variance) }}</dd></div>
                    <template v-if="currentExpected === null && selected.closing_card_total !== null">
                        <div><dt>Carte attendue</dt><dd class="font-bold">{{ cash(selected.closing_card_total) }}</dd></div>
                        <div><dt>Carte comptée</dt><dd class="font-bold">{{ selected.closing_card_counted === null ? 'Non vérifiée' : cash(selected.closing_card_counted) }}</dd></div>
                        <div v-if="selected.closing_card_counted !== null">
                            <dt>Écart carte</dt><dd class="font-bold">{{ cash(Number(selected.closing_card_counted) - Number(selected.closing_card_total)) }}</dd>
                        </div>
                    </template>
                </dl>
                <form v-if="currentExpected === null" class="space-y-3" @submit.prevent="correctCount">
                    <label class="block text-sm font-bold">
                        Espèces comptées corrigées (DH)
                        <input v-model="amount" required type="number" min="0" max="99999999.99" step="0.01" class="mt-1 block w-full rounded-xl border border-gray-200 p-2.5" />
                    </label>
                    <label v-if="selected.closing_card_counted !== null" class="block text-sm font-bold">
                        Carte comptée corrigée (DH)
                        <input v-model="cardAmount" required type="number" min="0" max="99999999.99" step="0.01" class="mt-1 block w-full rounded-xl border border-gray-200 p-2.5" />
                    </label>
                    <label class="block text-sm font-bold">
                        Motif de la correction
                        <textarea v-model="reason" required maxlength="500" rows="2" class="mt-1 block w-full rounded-xl border border-gray-200 p-2.5" />
                    </label>
                    <p v-if="error" role="alert" class="text-sm text-red-700">{{ error }}</p>
                    <button
                        type="submit"
                        :disabled="!canCorrect"
                        class="rounded-xl bg-green-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-green-800 disabled:opacity-50"
                    >
                        Enregistrer la correction
                    </button>
                </form>
                <div v-if="corrections.length" class="space-y-2">
                    <h3 class="font-bold">Historique des corrections</h3>
                    <ul class="divide-y divide-gray-200 text-sm">
                        <li v-for="correction in corrections" :key="correction.id" class="py-2">
                            <p class="font-semibold">Espèces · {{ cash(correction.metadata.previous_counted) }} → {{ cash(correction.metadata.corrected_counted) }}</p>
                            <p v-if="correction.metadata.previous_card_counted != null && correction.metadata.corrected_card_counted != null" class="font-semibold">
                                Carte · {{ cash(correction.metadata.previous_card_counted) }} → {{ cash(correction.metadata.corrected_card_counted) }}
                            </p>
                            <p>{{ correction.authorized_by?.name }} · {{ formatPosDate(correction.created_at) }}</p>
                            <p>{{ correction.metadata.reason }}</p>
                        </li>
                    </ul>
                </div>
                <details v-if="reports" class="rounded-xl border border-gray-200 p-3">
                    <summary class="cursor-pointer text-sm font-bold">Rapports de fin de service</summary>
                    <div class="mt-3 grid gap-3" :class="{ 'sm:grid-cols-2': reports.complimentary_meals_report.text }">
                        <pre class="whitespace-pre-wrap rounded-xl bg-gray-50 p-3 text-xs">{{ reports.customer_sales_report.text }}</pre>
                        <pre v-if="reports.complimentary_meals_report.text" class="whitespace-pre-wrap rounded-xl bg-green-50 p-3 text-xs">{{ reports.complimentary_meals_report.text }}</pre>
                    </div>
                    <button type="button" :disabled="printing" class="mt-3 rounded-xl border border-gray-200 px-4 py-2 text-sm font-bold" @click="printReports">
                        {{ reports.complimentary_meals_report.text ? 'Imprimer les deux rapports' : 'Imprimer la fin de caisse' }}
                    </button>
                    <p v-if="printMessage" role="status" class="mt-2 text-sm">{{ printMessage }}</p>
                </details>
            </section>
            <section v-if="openSessions.length" class="rounded-2xl border border-gray-200 bg-white p-5">
                <h2 class="font-bold">Sessions ouvertes</h2>
                <ul class="mt-2 divide-y divide-gray-200">
                    <li v-for="session in openSessions" :key="session.id">
                        <Link :href="`/pos/cash-counts?session=${session.id}`" class="flex flex-wrap justify-between gap-2 py-3 text-sm hover:text-green-800">
                            <span class="font-semibold">#{{ session.id }} · {{ session.cash_register?.name ?? 'Caisse non attribuée' }} · {{ session.user?.name }}</span>
                            <span>{{ formatPosDate(session.opened_at) }}</span>
                        </Link>
                    </li>
                </ul>
            </section>
            <section class="rounded-2xl border border-gray-200 bg-white p-5">
                <h2 class="font-bold">Sessions clôturées</h2>
                <p v-if="!sessions.data.length" class="mt-2 text-sm text-gray-600">Aucun comptage validé.</p>
                <ul v-else class="mt-2 divide-y divide-gray-200">
                    <li v-for="session in sessions.data" :key="session.id">
                        <Link :href="`/pos/cash-counts?session=${session.id}`" class="flex flex-wrap justify-between gap-2 py-3 text-sm hover:text-green-800">
                            <span class="font-semibold">#{{ session.id }} · {{ session.cash_register?.name ?? 'Caisse non attribuée' }} · {{ session.user?.name }}</span>
                            <span v-if="session.closed_at">{{ formatPosDate(session.closed_at) }}</span>
                        </Link>
                    </li>
                </ul>
                <div class="flex gap-4 text-sm font-semibold text-green-800">
                    <Link v-if="sessions.prev_page_url" :href="sessions.prev_page_url">Précédent</Link>
                    <Link v-if="sessions.next_page_url" :href="sessions.next_page_url">Suivant</Link>
                </div>
            </section>
        </main>
    </PosLayout>
</template>
