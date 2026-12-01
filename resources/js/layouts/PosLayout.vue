<template>
    <div class="flex h-screen overflow-hidden bg-[#f6f8f7] text-gray-900">
        <!-- Left Sidebar (shared across all POS pages) -->
        <aside class="flex w-20 shrink-0 flex-col items-center justify-between border-r border-gray-200/80 bg-white py-3">
            <div class="flex flex-col items-center space-y-3">
                <!-- Brand Logo -->
                <Link
                    href="/customer-order"
                    class="flex h-12 w-12 items-center justify-center rounded-xl p-1 transition-transform hover:scale-105"
                    title="Saladay"
                >
                    <img src="/assets/Saladay.svg" alt="Saladay" class="h-full w-full object-contain" />
                </Link>

                <!-- Navigation -->
                <nav class="flex flex-col items-center space-y-1.5">
                    <Link
                        href="/customer-order"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive('/customer-order')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <ShoppingCart class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">{{ t('nav.orders') }}</span>
                    </Link>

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
                        type="button"
                        @click="navigateProtected('/personal-invoice')"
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
                        type="button"
                        @click="navigateProtected('/orders')"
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
                        type="button"
                        @click="navigateProtected('/stock-order')"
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

                    <button
                        type="button"
                        @click="navigateProtected('/settings/profile')"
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
            <div class="flex flex-col items-center space-y-2">
                <LocaleSwitcher compact />

                <div
                    v-if="authUser"
                    class="flex w-16 flex-col items-center rounded-xl border border-gray-100 bg-gray-50 px-1 py-1.5 text-center"
                    :title="`${authUser.name} (${authUser.role})`"
                >
                    <span class="w-full truncate text-[10px] font-bold text-gray-800">{{ authUser.name }}</span>
                    <span class="text-[9px] font-semibold text-green-600 uppercase">{{ authUser.role }}</span>
                    <button
                        type="button"
                        @click="logoutPos"
                        class="mt-1 flex items-center justify-center rounded-md bg-red-50 px-1.5 py-0.5 text-[9px] font-bold text-red-600 hover:bg-red-100"
                        :title="t('common.logout')"
                    >
                        <LogOut class="mr-0.5 h-2.5 w-2.5" />
                        {{ t('common.logout') }}
                    </button>
                </div>

                <button
                    type="button"
                    @click="navigateProtected('/')"
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-50 text-green-600 transition-colors hover:bg-green-100"
                    :title="t('pos.home')"
                    :aria-label="t('pos.home')"
                >
                    <Power class="h-4 w-4" />
                </button>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div :class="['flex h-full min-w-0 flex-1 flex-col', scrollable ? 'overflow-y-auto' : 'overflow-hidden']">
            <slot />
        </div>

        <!-- 6-Digit Sidebar PIN Modal -->
        <div v-if="showNavPinModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="closeNavPinModal"></div>
            <div class="relative z-10 w-full max-w-xs rounded-3xl bg-white p-5 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-green-50 text-green-600">
                            <Lock class="h-4 w-4" />
                        </div>
                        <h3 class="text-base font-bold text-gray-900">Code PIN Requis</h3>
                    </div>
                    <button
                        type="button"
                        @click="closeNavPinModal"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <div class="mb-3 flex justify-center space-x-2 py-2">
                    <div
                        v-for="i in 6"
                        :key="i"
                        :class="[
                            'flex h-10 w-9 items-center justify-center rounded-xl border-2 text-lg font-bold transition-all',
                            navPinInput.length >= i
                                ? 'border-green-600 bg-green-50 text-green-700'
                                : 'border-gray-200 bg-gray-50 text-gray-300',
                        ]"
                    >
                        {{ navPinInput.length >= i ? '•' : '' }}
                    </div>
                </div>

                <p v-if="navPinError" class="mb-3 text-center text-xs font-semibold text-red-500">
                    {{ navPinError }}
                </p>

                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="key in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
                        :key="key"
                        type="button"
                        @click="pressNavPinKey(key)"
                        class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-white text-lg font-bold text-gray-900 transition-all hover:bg-gray-50 active:scale-95"
                    >
                        {{ key }}
                    </button>
                    <button
                        type="button"
                        @click="navPinInput = ''; navPinError = ''"
                        class="flex h-12 items-center justify-center rounded-2xl border border-red-200 bg-red-50 text-xs font-bold text-red-600 transition-all hover:bg-red-100 active:scale-95"
                    >
                        Clear
                    </button>
                    <button
                        type="button"
                        @click="pressNavPinKey('0')"
                        class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-white text-lg font-bold text-gray-900 transition-all hover:bg-gray-50 active:scale-95"
                    >
                        0
                    </button>
                    <button
                        type="button"
                        @click="navPinInput = navPinInput.slice(0, -1)"
                        class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-gray-100 text-gray-700 transition-all hover:bg-gray-200 active:scale-95"
                    >
                        <Delete class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { useLocale } from '@/composables/useLocale';
import { Link, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { BarChart3, Boxes, Delete, FileText, Gift, Lock, LogOut, Package, Power, Settings, ShoppingCart, TicketPercent, X } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const { t } = useLocale();

withDefaults(
    defineProps<{
        scrollable?: boolean;
    }>(),
    {
        scrollable: true,
    },
);

const page = usePage();
const authUser = computed(() => (page.props.auth as any)?.user ?? null);
const showNavPinModal = ref(false);
const pendingUrl = ref('');
const navPinInput = ref('');
const navPinError = ref('');

const isActive = (prefix: string) => {
    const url = page.url || '';
    if (prefix === '/orders') {
        return url === '/orders' || url.startsWith('/orders?') || url.startsWith('/orders/');
    }
    return url.startsWith(prefix);
};

const navigateProtected = (url: string) => {
    if (isActive(url)) return;
    pendingUrl.value = url;
    navPinInput.value = '';
    navPinError.value = '';
    showNavPinModal.value = true;
};

const closeNavPinModal = () => {
    showNavPinModal.value = false;
    pendingUrl.value = '';
    navPinInput.value = '';
    navPinError.value = '';
};

const logoutPos = async () => {
    try {
        await axios.post('/pos/logout');
    } finally {
        router.visit('/customer-order', { preserveState: false });
    }
};

const verifyAndNavigate = (pin: string) => {
    axios
        .post('/customer-order/verify-pin', { pin })
        .then((res) => {
            if (res.data.success) {
                const target = pendingUrl.value;
                closeNavPinModal();
                router.visit(target);
            } else {
                navPinError.value = res.data.message || 'Code PIN incorrect';
                navPinInput.value = '';
            }
        })
        .catch((err: any) => {
            navPinError.value = err.response?.data?.message || 'Code PIN incorrect';
            navPinInput.value = '';
        });
};

const pressNavPinKey = (key: string) => {
    if (navPinInput.value.length >= 6) return;
    navPinError.value = '';
    navPinInput.value += key;
    if (navPinInput.value.length === 6) {
        verifyAndNavigate(navPinInput.value);
    }
};

const handleNavPinKeydown = (event: KeyboardEvent) => {
    if (!showNavPinModal.value) return;
    if (event.key >= '0' && event.key <= '9') {
        event.preventDefault();
        pressNavPinKey(event.key);
    } else if (event.key === 'Backspace') {
        event.preventDefault();
        navPinInput.value = navPinInput.value.slice(0, -1);
    } else if (event.key === 'Escape') {
        event.preventDefault();
        closeNavPinModal();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleNavPinKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleNavPinKeydown);
});
</script>
