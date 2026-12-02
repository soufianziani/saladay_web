<template>
    <div class="flex h-screen overflow-hidden bg-[#f6f8f7] text-gray-900">
        <!-- Left Sidebar (shared across all POS pages) -->
        <aside class="flex w-20 shrink-0 flex-col items-center justify-between gap-3 border-r border-gray-200/80 bg-white py-3">
            <div class="flex min-h-0 w-full flex-col items-center gap-3">
                <!-- Brand Logo -->
                <Link
                    href="/customer-order"
                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl p-1 transition-transform hover:scale-105"
                    title="Saladay"
                >
                    <img src="/assets/Saladay.svg" alt="Saladay" class="h-full w-full object-contain" />
                </Link>

                <!-- Navigation -->
                <nav class="flex min-h-0 w-full flex-col items-center gap-1.5 overflow-y-auto [scrollbar-width:thin] [&>*]:shrink-0">
                    <button
                        type="button"
                        :disabled="!authUser"
                        class="flex h-13 w-16 flex-col items-center justify-center rounded-xl text-gray-600 transition-colors hover:bg-gray-100 hover:text-gray-900 disabled:opacity-50"
                        @click="openRegisterOverview"
                    >
                        <Wallet class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">{{ t(isCashier ? 'nav.myRegister' : 'nav.register') }}</span>
                    </button>

                    <Link
                        href="/promos"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/promos')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <TicketPercent class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">{{ t('nav.promos') }}</span>
                    </Link>

                    <button
                        v-if="!isCashier"
                        type="button"
                        @click="navigateTo('/personal-invoice')"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/personal-invoice')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <FileText class="h-4 w-4" />
                        <span class="mt-0.5 text-[10px] leading-tight font-medium">{{ t('nav.personalInvoice') }}</span>
                    </button>

                    <Link
                        v-if="authUser && (authUser.role === 'admin' || authUser.role === 'cashier')"
                        href="/complimentary-meals"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/complimentary-meals')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <Gift class="h-4 w-4" />
                        <span class="mt-0.5 text-[10px] leading-tight font-medium">{{ t('complimentary.navLabel') }}</span>
                    </Link>

                    <button
                        v-if="!isCashier"
                        type="button"
                        @click="navigateTo('/orders')"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/orders')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <BarChart3 class="h-4 w-4" />
                        <span class="mt-0.5 text-[10px] leading-tight font-medium">{{ t('nav.ordersHistory') }}</span>
                    </button>

                    <button
                        v-if="!isCashier"
                        type="button"
                        @click="navigateTo('/stock-order')"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive('/stock-order')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <Package class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">{{ t('nav.stock') }}</span>
                    </button>

                    <Link
                        v-if="authUser?.role === 'admin'"
                        href="/stock-management"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/stock-management')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <Boxes class="h-4 w-4" />
                        <span class="mt-0.5 text-[10px] leading-tight font-medium">Stock Initial</span>
                    </Link>

                    <Link
                        v-if="authUser?.role === 'admin'"
                        href="/pos/cash-counts"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive('/pos/cash-counts') ? 'bg-green-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <ChartNoAxesCombined class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">{{ t('nav.reports') }}</span>
                    </Link>

                    <Link
                        v-for="item in isCashier ? [] : sectionLinks"
                        :key="item.section"
                        :href="`/pos/${item.section}`"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive(`/pos/${item.section}`) ? 'bg-green-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <component :is="item.icon" class="h-4 w-4" aria-hidden="true" />
                        <span class="mt-1 text-[10px] font-medium">{{ t(`nav.${item.section}`) }}</span>
                    </Link>

                    <button
                        v-if="!isCashier"
                        type="button"
                        @click="navigateTo('/settings/profile')"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive('/settings')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <Settings class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">{{ t('nav.settings') }}</span>
                    </button>
                </nav>
            </div>

            <!-- Bottom Employee Status & Power / Home -->
            <div class="flex shrink-0 flex-col items-center space-y-2">
                <LocaleSwitcher compact />

                <div
                    v-if="authUser"
                    class="flex w-16 flex-col items-center rounded-xl border border-gray-100 bg-gray-50 px-1 py-1.5 text-center"
                    :title="`${authUser.name} (${authRoleLabel})`"
                >
                    <span class="w-full truncate text-[10px] font-bold text-gray-800">{{ authUser.name }}</span>
                    <span class="text-[9px] font-semibold text-green-600 uppercase">{{ authRoleLabel }}</span>
                    <Dialog :open="showLogoutModal" @update:open="openLogoutModal">
                        <DialogTrigger as-child>
                            <button
                                type="button"
                                :disabled="loggingOut"
                                class="mt-1 flex items-center justify-center rounded-md bg-red-50 px-1.5 py-0.5 text-[9px] font-bold text-red-600 hover:bg-red-100"
                                :title="t('common.logout')"
                            >
                                <LogOut class="mr-0.5 h-2.5 w-2.5" />
                                {{ t('common.logout') }}
                            </button>
                        </DialogTrigger>
                        <DialogContent
                            hide-close
                            class="flex max-h-[90vh] w-[calc(100%-2rem)] max-w-2xl flex-col gap-0 overflow-hidden rounded-3xl border-0 bg-white p-0 shadow-2xl sm:max-w-2xl"
                            overlay-class="bg-black/55 backdrop-blur-xs"
                            @escape-key-down.prevent
                            @interact-outside.prevent
                        >
                            <DialogHeader class="flex-row items-center justify-between border-b border-gray-100 px-5 py-4 text-left">
                                <DialogTitle class="text-base leading-6 font-extrabold text-gray-900">
                                    Saladay
                                </DialogTitle>
                                <DialogDescription class="sr-only">{{ t('auth.confirmCashLogout') }}</DialogDescription>
                                <span v-if="cashSession && !countResult" class="rounded-full bg-green-100 px-2 py-1 text-xs font-semibold text-green-800">
                                    {{ t('auth.openCashSession') }}
                                </span>
                            </DialogHeader>
                            <form class="min-h-0 flex-1 space-y-4 overflow-y-auto p-5" @submit.prevent="logoutPos">
                                <p v-if="loadingCashTotal" role="status" class="text-xs text-gray-700">{{ t('common.loading') }}</p>
                                <p v-else-if="cashTotalFailed" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-bold text-red-700">
                                    {{ t('auth.cashTotalFailed') }}
                                </p>
                                <template v-if="!loadingCashTotal && !cashTotalFailed">
                                    <CashCountResult v-if="countResult" :result="countResult" />
                                    <CashSessionSummary
                                        v-else-if="cashSession"
                                        :register-name="cashSession.register_name"
                                        :opened-at="cashSession.opened_at"
                                        :opening-float="cashSession.opening_float"
                                    />
                                    <p v-else role="status" class="rounded-xl bg-gray-50 p-3 text-xs text-gray-700">{{ t('auth.noOpenCashSession') }}</p>
                                    <div v-if="cashSession && !countResult" class="space-y-3 rounded-xl border border-gray-200 p-3">
                                        <CashAmountInput
                                            v-model="countedCash"
                                            :label="t('auth.countedCash')"
                                            :disabled="loggingOut"
                                        />
                                        <p class="text-xs text-gray-600">{{ t('auth.countedCashHint') }}</p>
                                        <CashAmountInput
                                            v-model="countedCard"
                                            :label="t('auth.countedCard')"
                                            :disabled="loggingOut"
                                            :autofocus="false"
                                        />
                                        <p class="text-xs text-gray-600">{{ t('auth.countedCardHint') }}</p>
                                    </div>
                                </template>
                                <p v-if="submissionError" role="alert" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-bold text-red-700">
                                    {{ t(submissionError) }}
                                </p>
                                <DialogFooter>
                                    <button
                                        v-if="cashTotalFailed"
                                        type="button"
                                        :disabled="loggingOut"
                                        class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50"
                                        @click="loadCashSession"
                                    >
                                        {{ t('auth.retryCashTotal') }}
                                    </button>
                                    <button
                                        type="submit"
                                        class="w-full rounded-xl bg-green-700 py-2.5 text-sm font-bold text-white hover:bg-green-800 disabled:opacity-50"
                                        :disabled="loadingCashTotal || cashTotalFailed || loggingOut || (cashSession !== null && !countResult && !validAmounts)"
                                    >
                                        {{ loggingOut ? t('common.loading') : t(cashSession && !countResult ? 'auth.validateCount' : 'common.logout') }}
                                    </button>
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>
                </div>

                <button
                    v-if="!isCashier"
                    type="button"
                    @click="navigateTo('/')"
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-50 text-green-600 transition-colors hover:bg-green-100"
                    :title="t('pos.home')"
                    :aria-label="t('pos.home')"
                >
                    <Power class="h-4 w-4" />
                </button>
            </div>
        </aside>

        <Dialog v-model:open="showRegisterOverview">
            <DialogContent class="max-h-[90vh] gap-0 overflow-y-auto rounded-3xl border-0 bg-white p-0 text-gray-900 shadow-2xl sm:max-w-sm" overlay-class="bg-black/50 backdrop-blur-xs">
                <DialogHeader class="border-b border-gray-100 px-5 py-4 text-left">
                    <DialogTitle class="text-base font-extrabold text-gray-900">{{ t('nav.register') }}</DialogTitle>
                    <DialogDescription aria-live="polite" class="text-sm text-gray-600">
                        <span
                            v-if="cashSession && !loadingCashTotal && !cashTotalFailed"
                            class="inline-flex rounded-full bg-green-50 px-2 py-1 text-xs font-semibold text-green-800"
                        >
                            {{ t('auth.openCashSession') }}
                        </span>
                        <template v-else>
                            {{ loadingCashTotal ? t('common.loading') : cashTotalFailed ? t('auth.cashTotalFailed') : t('auth.noOpenCashSession') }}
                        </template>
                    </DialogDescription>
                </DialogHeader>
                <CashSessionSummary
                    v-if="cashSession && !loadingCashTotal && !cashTotalFailed"
                    class="p-5"
                    :register-name="cashSession.register_name"
                    :opened-at="cashSession.opened_at"
                    :opening-float="cashSession.opening_float"
                />
                <button
                    v-if="cashTotalFailed"
                    type="button"
                    class="m-5 rounded-xl border border-gray-200 p-2 text-sm font-semibold"
                    @click="loadCashSession"
                >
                    {{ t('auth.retryCashTotal') }}
                </button>
                <Link
                    v-if="!cashSession && !loadingCashTotal && !cashTotalFailed"
                    href="/customer-order?ouvrir-caisse=1"
                    class="m-5 rounded-xl bg-green-700 p-2 text-center text-sm font-semibold text-white"
                    @click="showRegisterOverview = false"
                >
                    {{ t('auth.openCashRegister') }}
                </Link>
            </DialogContent>
        </Dialog>

        <!-- Main Content Area -->
        <div :class="['flex h-full min-w-0 flex-1 flex-col', scrollable ? 'overflow-y-auto' : 'overflow-hidden']">
            <slot />
        </div>

    </div>
</template>

<script setup lang="ts">
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import CashAmountInput from '@/components/CashAmountInput.vue';
import CashCountResult from '@/components/CashCountResult.vue';
import CashSessionSummary from '@/components/CashSessionSummary.vue';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { useLocale } from '@/composables/useLocale';
import { ticketClockHeaders } from '@/lib/ticket-clock';
import { isCashAmount, normalizeCountedCash, type CashCount } from '@/types/cash-count';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { ArrowDownUp, BarChart3, Boxes, ChartNoAxesCombined, ChefHat, FileText, Gift, LogOut, Package, Power, Settings, TicketPercent, Users, Wallet, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const { t } = useLocale();

withDefaults(
    defineProps<{
        scrollable?: boolean;
    }>(),
    {
        scrollable: true,
    },
);

const sectionLinks = [
    { section: 'kitchen', icon: ChefHat },
    { section: 'expenses', icon: ArrowDownUp },
    { section: 'customers', icon: Users },
    { section: 'loyalty', icon: Gift },
];

const page = usePage();
const authUser = computed(() => (page.props.auth as any)?.user ?? null);
const isCashier = computed(() => authUser.value?.role === 'cashier');
const authRoleLabel = computed(() => {
    switch (authUser.value?.role) {
        case 'cashier':
            return t('auth.roleCashier');
        case 'manager':
            return t('auth.roleManager');
        case 'admin':
            return t('auth.roleAdmin');
        default:
            return authUser.value?.role ?? '';
    }
});
const showLogoutModal = ref(false);
const showRegisterOverview = ref(false);
const loadingCashTotal = ref(false);
const cashTotalFailed = ref(false);
type OpenCashSession = { session_id: number; opening_float: number; register_name: string | null; opened_at: string };
const cashSession = ref<OpenCashSession | null>(null);
const countResult = ref<CashCount | null>(null);
const countedCash = ref('');
const countedCard = ref('');
const loggingOut = ref(false);
const submissionError = ref('');
const validAmounts = computed(() => isCashAmount(normalizeCountedCash(countedCash.value)) && isCashAmount(normalizeCountedCash(countedCard.value)));


const isActive = (prefix: string) => {
    const url = page.url || '';
    if (prefix === '/') return url.split('?')[0] === '/';
    if (prefix === '/orders') {
        return url === '/orders' || url.startsWith('/orders?') || url.startsWith('/orders/');
    }
    return url.startsWith(prefix);
};

const navigateTo = (url: string) => {
    if (!isActive(url)) router.visit(url);
};

const loadCashSession = async () => {
    loadingCashTotal.value = true;
    cashTotalFailed.value = false;
    try {
        const { data } = await axios.get<OpenCashSession | { session_id: null }>('/pos/shifts/total');
        if (data.session_id !== cashSession.value?.session_id) {
            countedCash.value = '';
            countedCard.value = '';
        }
        cashSession.value = data.session_id === null ? null : data;
    } catch {
        cashTotalFailed.value = true;
    } finally {
        loadingCashTotal.value = false;
    }
};

const openRegisterOverview = () => {
    showRegisterOverview.value = true;
    void loadCashSession();
};

const openLogoutModal = (open: boolean) => {
    if (!open || showLogoutModal.value) return;
    showLogoutModal.value = true;
    submissionError.value = '';
    void loadCashSession();
};

const logoutPos = async () => {
    if (loggingOut.value || loadingCashTotal.value || cashTotalFailed.value) return;
    loggingOut.value = true;
    submissionError.value = '';
    const session = cashSession.value;
    try {
        if (session && !countResult.value) {
            if (!validAmounts.value) return;
            const { data } = await axios.post<CashCount>('/pos/shifts/close', {
                session_id: session.session_id,
                closing_cash_counted: normalizeCountedCash(countedCash.value),
                closing_card_counted: normalizeCountedCash(countedCard.value),
            }, { headers: ticketClockHeaders() });
            countResult.value = data;
            return;
        }
        await axios.post('/pos/logout');
        router.visit('/customer-order', { preserveState: false });
    } catch (error) {
        if (axios.isAxiosError(error)) {
            const validation = error.response?.data?.errors;
            const countError = validation?.closing_cash_counted?.[0] ?? validation?.closing_card_counted?.[0];
            if (countError) {
                submissionError.value = countError;
                return;
            }
        }
        if (session && !countResult.value) {
            try {
                const { data } = await axios.get<CashCount>(`/pos/shifts/${session.session_id}/result`);
                countResult.value = data;
            } catch {
                submissionError.value = 'auth.closeCashSessionFailed';
            }
        } else {
            submissionError.value = 'auth.logoutFailed';
        }
    } finally {
        loggingOut.value = false;
    }
};

</script>
