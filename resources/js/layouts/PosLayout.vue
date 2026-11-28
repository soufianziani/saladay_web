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
                        <span class="mt-1 text-[10px] font-medium">Orders</span>
                    </Link>

                    <Link
                        href="/personal-invoice"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/personal-invoice')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <FileText class="h-4 w-4" />
                        <span class="mt-0.5 text-[10px] leading-tight font-medium">Personal Invoice</span>
                    </Link>

                    <Link
                        href="/orders"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl px-1 text-center transition-colors',
                            isActive('/orders')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <BarChart3 class="h-4 w-4" />
                        <span class="mt-0.5 text-[10px] leading-tight font-medium">Orders History</span>
                    </Link>

                    <Link
                        href="/stock-order"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive('/stock-order')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <Package class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">Stock</span>
                    </Link>

                    <Link
                        href="/settings/profile"
                        :class="[
                            'flex h-13 w-16 flex-col items-center justify-center rounded-xl transition-colors',
                            isActive('/settings')
                                ? 'bg-green-600 text-white shadow-sm'
                                : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                        ]"
                    >
                        <Settings class="h-4 w-4" />
                        <span class="mt-1 text-[10px] font-medium">Settings</span>
                    </Link>
                </nav>
            </div>

            <!-- Bottom Power / Home -->
            <Link
                href="/"
                class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-50 text-green-600 transition-colors hover:bg-green-100"
                title="Home"
            >
                <Power class="h-4 w-4" />
            </Link>
        </aside>

        <!-- Main Content Area -->
        <div :class="['flex h-full min-w-0 flex-1 flex-col', scrollable ? 'overflow-y-auto' : 'overflow-hidden']">
            <slot />
        </div>
    </div>
</template>

<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { BarChart3, FileText, Package, Power, Settings, ShoppingCart } from 'lucide-vue-next';

withDefaults(
    defineProps<{
        scrollable?: boolean;
    }>(),
    {
        scrollable: true,
    },
);

const page = usePage();

const isActive = (prefix: string) => {
    const url = page.url || '';
    if (prefix === '/orders') {
        return url === '/orders' || url.startsWith('/orders?') || url.startsWith('/orders/');
    }
    return url.startsWith(prefix);
};
</script>
