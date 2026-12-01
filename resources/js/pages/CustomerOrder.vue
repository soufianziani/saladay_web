<template>
    <PosLayout :scrollable="false">
        <!-- Main Area (no page scroll) -->
        <div class="flex h-full min-w-0 flex-1 flex-col overflow-hidden">
            <main class="flex h-full w-full flex-1 flex-col gap-3 overflow-hidden p-3 lg:flex-row">
                <!-- Left: Categories & Products -->
                <div class="flex h-full min-h-0 min-w-0 flex-1 flex-col gap-3">
                    <!-- Top Bar: Search & View Toggle (plus Category Strip when browsing products) -->
                    <div class="shrink-0 rounded-2xl border border-gray-100 bg-white p-2.5 shadow-xs">
                        <div class="flex flex-col gap-2.5 xl:flex-row xl:items-center">
                            <!-- When on Categories Home: simple header -->
                            <div v-if="showCategoriesHome" class="flex min-w-0 flex-1 items-center justify-between px-1">
                                <div class="flex items-center space-x-2">
                                    <LayoutGrid class="h-4 w-4 text-green-600" />
                                    <span class="text-sm font-bold text-gray-800">{{ t('pos.categories') }}</span>
                                </div>
                                <button
                                    type="button"
                                    @click="viewAllProducts"
                                    class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700"
                                >
                                    {{ t('pos.allProducts') }}
                                </button>
                            </div>

                            <!-- When browsing products: Horizontal Category Strip (big icons, all visible without arrows) -->
                            <div v-else class="flex min-w-0 flex-1 items-center">
                                <div ref="categoriesScrollRef" class="flex flex-1 items-center gap-1.5 py-0.5">
                                    <!-- Compact stacked Categories + All buttons -->
                                    <div class="flex h-24 w-14 shrink-0 flex-col gap-1.5">
                                        <button
                                            type="button"
                                            @click="goToCategoriesHome"
                                            class="flex flex-1 flex-col items-center justify-center rounded-xl border border-gray-200 bg-gray-50 px-1 text-gray-700 transition-all hover:border-green-300 hover:bg-green-50 hover:text-green-700"
                                            :title="t('pos.backToCategories')"
                                            :aria-label="t('pos.backToCategories')"
                                        >
                                            <LayoutGrid class="h-3.5 w-3.5" />
                                            <span class="mt-0.5 text-[9px] leading-none font-bold">{{ t('pos.home') }}</span>
                                        </button>

                                        <button
                                            type="button"
                                            @click="viewAllProducts"
                                            :class="[
                                                'flex flex-1 items-center justify-center rounded-xl border px-1 transition-all',
                                                selectedCategory === null && showAllProducts
                                                    ? 'border-green-600 bg-green-600 text-white shadow-sm'
                                                    : 'border-gray-200 bg-white text-gray-800 hover:border-gray-300 hover:bg-gray-50',
                                            ]"
                                        >
                                            <span class="text-[11px] font-bold">{{ t('pos.all') }}</span>
                                        </button>
                                    </div>

                                    <!-- Category Cards (bigger & clearer) -->
                                    <button
                                        v-for="category in categories"
                                        :key="category.id"
                                        type="button"
                                        @click="selectCategory(category.id)"
                                        :class="[
                                            'group flex h-24 min-w-0 flex-1 flex-col items-center justify-between rounded-2xl border p-1.5 transition-all',
                                            selectedCategory === category.id
                                                ? 'border-green-600 bg-green-600 text-white shadow-sm'
                                                : 'border-gray-100 bg-white text-gray-800 hover:border-gray-200 hover:bg-gray-50',
                                        ]"
                                    >
                                        <div class="flex h-16 w-full items-center justify-center overflow-hidden rounded-xl bg-white p-0.5">
                                            <img
                                                v-if="category.image_url"
                                                :src="category.image_url"
                                                :alt="category.name"
                                                class="h-full w-full object-contain transition-transform duration-200 group-hover:scale-110"
                                            />
                                            <UtensilsCrossed v-else class="h-6 w-6 text-gray-400" />
                                        </div>
                                        <span class="w-full truncate text-center text-xs font-semibold">{{ category.name }}</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Search + View Toggle (compact) -->
                            <div class="flex shrink-0 items-center space-x-1.5 xl:border-l xl:border-gray-100 xl:pl-2">
                                <div class="relative flex-1 xl:w-36">
                                    <Search class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-gray-400" />
                                    <input
                                        v-model="searchQuery"
                                        type="text"
                                        :placeholder="t('pos.searchPlaceholder')"
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-1.5 pr-7 pl-8 text-xs text-gray-900 placeholder-gray-400 focus:border-green-500 focus:bg-white focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                    />
                                    <button
                                        v-if="searchQuery"
                                        type="button"
                                        @click="searchQuery = ''"
                                        class="absolute top-1/2 right-2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                    >
                                        <X class="h-3 w-3" />
                                    </button>
                                </div>

                                <template v-if="!showCategoriesHome">
                                    <button
                                        type="button"
                                        @click="viewMode = 'grid'"
                                        :class="[
                                            'flex h-8 w-8 items-center justify-center rounded-xl border transition-colors',
                                            viewMode === 'grid'
                                                ? 'border-green-600 bg-green-600 text-white'
                                                : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50',
                                        ]"
                                        :title="t('pos.gridView')"
                                        :aria-label="t('pos.gridView')"
                                    >
                                        <LayoutGrid class="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="viewMode = 'list'"
                                        :class="[
                                            'flex h-8 w-8 items-center justify-center rounded-xl border transition-colors',
                                            viewMode === 'list'
                                                ? 'border-green-600 bg-green-600 text-white'
                                                : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50',
                                        ]"
                                        :title="t('pos.listView')"
                                        :aria-label="t('pos.listView')"
                                    >
                                        <List class="h-3.5 w-3.5" />
                                    </button>
                                </template>
                            </div>
                        </div>
                    </div>

                    <!-- Default Center View: Big Logo + Categories Cards -->
                    <div v-if="showCategoriesHome" class="min-h-0 flex-1 overflow-y-auto pr-1">
                        <div class="mx-auto flex min-h-full max-w-4xl flex-col items-center justify-center px-2 py-6">
                            <!-- Big Saladay Logo -->
                            <div class="mb-6 flex flex-col items-center text-center">
                                <div class="mb-3 flex h-28 w-28 items-center justify-center rounded-3xl border border-gray-100 bg-white p-4 shadow-sm">
                                    <img src="/assets/Saladay.svg" alt="Saladay" class="h-full w-full object-contain" />
                                </div>
                                <h1 class="text-xl font-extrabold tracking-tight text-gray-900">{{ t('pos.selectCategory') }}</h1>
                                <p class="mt-0.5 text-xs text-gray-500">{{ t('pos.selectCategoryHint') }}</p>
                            </div>

                            <!-- Centered Categories Grid -->
                            <div class="grid w-full grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                                <button
                                    v-for="category in categories"
                                    :key="category.id"
                                    type="button"
                                    @click="selectCategory(category.id)"
                                    class="group flex flex-col items-center justify-between rounded-2xl border border-gray-100 bg-white p-4 shadow-xs transition-all hover:-translate-y-0.5 hover:border-green-300 hover:shadow-md"
                                >
                                    <div class="mb-3 flex h-28 w-full items-center justify-center overflow-hidden rounded-xl bg-gray-50/70 p-2">
                                        <img
                                            v-if="category.image_url"
                                            :src="category.image_url"
                                            :alt="category.name"
                                            class="h-full w-full object-contain transition-transform duration-200 group-hover:scale-105"
                                        />
                                        <UtensilsCrossed v-else class="h-10 w-10 text-gray-300" />
                                    </div>
                                    <div class="w-full text-center">
                                        <h3 class="truncate text-sm font-bold text-gray-900 group-hover:text-green-700">
                                            {{ category.name }}
                                        </h3>
                                        <p class="mt-0.5 text-[11px] font-medium text-gray-400">
                                            {{ t('pos.itemsCount', { count: category.products?.length ?? 0 }) }}
                                        </p>
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Products Grid / List (only this area scrolls) -->
                    <div v-else class="min-h-0 flex-1 overflow-y-auto pr-1">
                            <div v-if="filteredProducts.length === 0" class="rounded-2xl border border-gray-100 bg-white py-12 text-center shadow-xs">
                                <Search class="mx-auto mb-2 h-8 w-8 text-gray-300" />
                                <p class="text-sm text-gray-500">No products found</p>
                            </div>

                            <!-- Grid View -->
                            <div
                                v-else-if="viewMode === 'grid'"
                                :class="[
                                    'grid',
                                    selectedCategory !== null
                                        ? 'grid-cols-2 gap-4 py-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5'
                                        : 'grid-cols-2 gap-3 sm:grid-cols-4 md:grid-cols-5 lg:grid-cols-7',
                                ]"
                            >
                                <div
                                    v-for="product in filteredProducts"
                                    :key="product.id"
                                    :data-product-id="product.id"
                                    @click="addToCart(product)"
                                    :class="[
                                        'group relative flex cursor-pointer flex-col justify-between rounded-2xl border border-gray-100 bg-white shadow-xs transition-all hover:border-green-200 hover:shadow-md',
                                        selectedCategory !== null ? 'p-4 hover:-translate-y-0.5' : 'p-2.5',
                                    ]"
                                >
                                    <!-- Remove from cart button (top-left) -->
                                    <button
                                        v-if="getProductQuantity(product.id) > 0"
                                        type="button"
                                        @click.stop="removeFromCart(product)"
                                        class="absolute top-2 left-2 z-10 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-white shadow-sm transition-colors hover:bg-red-600"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>

                                    <!-- Quantity Badge (top-right) -->
                                    <div
                                        v-if="getProductQuantity(product.id) > 0"
                                        class="absolute top-2 right-2 z-10 flex h-6 min-w-6 items-center justify-center rounded-full bg-green-600 px-1.5 text-xs font-bold text-white shadow-sm"
                                    >
                                        {{ getProductQuantity(product.id) }}
                                    </div>

                                    <!-- Product Image -->
                                    <div
                                        :class="[
                                            'aspect-square w-full overflow-hidden rounded-xl',
                                            selectedCategory !== null
                                                ? 'mb-3 bg-gray-50/70 p-2'
                                                : 'mb-2 bg-white',
                                        ]"
                                    >
                                        <img
                                            v-if="product.image_url"
                                            :src="product.image_url"
                                            :alt="product.name"
                                            class="h-full w-full object-contain transition-transform duration-200 group-hover:scale-105"
                                        />
                                        <div v-else class="flex h-full w-full items-center justify-center bg-gray-100">
                                            <Image class="h-10 w-10 text-gray-300" />
                                        </div>
                                    </div>

                                    <!-- Product Info & Add Button -->
                                    <div>
                                        <h3 class="truncate text-base font-bold text-gray-900" :title="product.name">{{ product.name }}</h3>
                                        <div class="mt-1.5 flex items-center justify-between">
                                            <span class="text-base font-extrabold text-green-600">{{ formatPrice(product.price) }}</span>

                                            <div v-if="getProductQuantity(product.id) > 0" class="flex items-center space-x-1.5" @click.stop>
                                                <button
                                                    type="button"
                                                    @click="decrementProductQuantity(product)"
                                                    class="flex h-7 w-7 items-center justify-center rounded-full border border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100"
                                                >
                                                    <Minus class="h-3.5 w-3.5" />
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="incrementProductQuantity(product)"
                                                    class="flex h-7 w-7 items-center justify-center rounded-full bg-green-600 text-white shadow-xs hover:bg-green-700"
                                                >
                                                    <Plus class="h-3.5 w-3.5" />
                                                </button>
                                            </div>

                                            <button
                                                v-else
                                                type="button"
                                                @click.stop="addToCart(product)"
                                                class="flex h-8 w-8 items-center justify-center rounded-full bg-green-600 text-white shadow-xs transition-colors hover:bg-green-700"
                                            >
                                                <Plus class="h-4 w-4" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- List View -->
                            <div v-else class="space-y-2.5">
                                <div
                                    v-for="product in filteredProducts"
                                    :key="product.id"
                                    :data-product-id="product.id"
                                    @click="addToCart(product)"
                                    class="flex cursor-pointer items-center justify-between rounded-2xl border border-gray-100 bg-white p-3 shadow-xs transition-all hover:border-green-200 hover:shadow-sm"
                                >
                                    <div class="flex items-center space-x-3">
                                        <div class="h-14 w-14 shrink-0 overflow-hidden rounded-xl bg-gray-50">
                                            <img
                                                v-if="product.image_url"
                                                :src="product.image_url"
                                                :alt="product.name"
                                                class="h-full w-full object-contain"
                                            />
                                            <div v-else class="flex h-full w-full items-center justify-center">
                                                <Image class="h-6 w-6 text-gray-300" />
                                            </div>
                                        </div>
                                        <div>
                                            <h3 class="text-base font-bold text-gray-900">{{ product.name }}</h3>
                                            <p class="text-xs text-gray-500">{{ product.category?.name }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center space-x-3" @click.stop>
                                        <span class="text-base font-extrabold text-green-600">{{ formatPrice(product.price) }}</span>
                                        <div v-if="getProductQuantity(product.id) > 0" class="flex items-center space-x-1.5">
                                            <button
                                                type="button"
                                                @click="decrementProductQuantity(product)"
                                                class="flex h-7 w-7 items-center justify-center rounded-full border border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100"
                                            >
                                                <Minus class="h-3.5 w-3.5" />
                                            </button>
                                            <span class="w-5 text-center text-sm font-semibold">{{ getProductQuantity(product.id) }}</span>
                                            <button
                                                type="button"
                                                @click="incrementProductQuantity(product)"
                                                class="flex h-7 w-7 items-center justify-center rounded-full bg-green-600 text-white hover:bg-green-700"
                                            >
                                                <Plus class="h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                        <button
                                            v-else
                                            type="button"
                                            @click="addToCart(product)"
                                            class="flex h-8 w-8 items-center justify-center rounded-full bg-green-600 text-white hover:bg-green-700"
                                        >
                                            <Plus class="h-4 w-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- Right: Save Order & Payment Panel -->
                <div class="flex h-full shrink-0 flex-col gap-2.5 overflow-hidden lg:w-[350px] xl:w-[380px]">
                    <!-- Top Row: Save Order Toggle + Fullscreen Icon Button -->
                    <div class="flex shrink-0 items-stretch gap-2">
                        <!-- Save Order Toggle Card -->
                        <div
                            @click="openPinModal('save_order')"
                            class="flex min-w-0 flex-1 cursor-pointer items-center justify-between rounded-2xl border border-gray-100 bg-white px-3.5 py-2.5 shadow-xs transition-colors hover:bg-gray-50/70"
                        >
                            <div class="flex min-w-0 items-center space-x-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-600">
                                    <Database class="h-4 w-4" />
                                </div>
                                <div class="min-w-0" :title="`${t('pos.saveOrderToggle')} — ${t('pos.saveOrderHint')}`">
                                    <div class="truncate text-xs font-semibold text-gray-900">{{ t('pos.saveOrderToggle') }}</div>
                                    <div class="truncate text-[10px] leading-tight text-gray-500">{{ t('pos.saveOrderHint') }}</div>
                                </div>
                            </div>
                            <div
                                :class="[
                                    'ml-2 flex h-5 w-9 shrink-0 items-center rounded-full p-0.5 transition-colors duration-300',
                                    saveOrder ? 'justify-end bg-green-600' : 'justify-start bg-gray-300',
                                ]"
                            >
                                <div class="h-4 w-4 rounded-full bg-white shadow-sm"></div>
                            </div>
                        </div>

                        <!-- Employee Login / Switch Button (discrete) -->
                        <button
                            v-if="posEmployeesList.length > 0"
                            type="button"
                            @click="openEmployeeLoginModal"
                            :title="activeUser ? t('auth.connectedTooltip', { name: activeUser.name, role: activeUser.role }) : t('auth.identifyEmployeeTooltip')"
                            :aria-label="activeUser ? t('auth.connectedTooltip', { name: activeUser.name, role: activeUser.role }) : t('auth.identifyEmployeeTooltip')"
                            class="flex w-12 shrink-0 items-center justify-center rounded-2xl border border-gray-100 bg-white text-gray-600 shadow-xs transition-colors hover:border-green-200 hover:bg-green-50 hover:text-green-700"
                        >
                            <UserCheck class="h-4 w-4" :class="activeUser ? 'text-green-600' : 'text-gray-500'" />
                        </button>

                        <!-- Fin de service / Reset Daily Order Number (PIN protected) -->
                        <button
                            type="button"
                            @click="openPinModal('reset_counter')"
                            :title="t('pos.resetCounterTooltip', { seq: currentDailySeq })"
                            :aria-label="t('pos.resetCounterAria')"
                            class="flex w-12 shrink-0 items-center justify-center rounded-2xl border border-gray-100 bg-white text-gray-600 shadow-xs transition-colors hover:border-red-200 hover:bg-red-50 hover:text-red-600"
                        >
                            <RotateCcw class="h-4 w-4" />
                        </button>

                        <!-- Fullscreen Toggle Button (Icon Only) -->
                        <button
                            type="button"
                            @click="toggleFullscreen"
                            :title="isFullscreen ? t('pos.exitFullscreen') : t('pos.fullscreen')"
                            :aria-label="isFullscreen ? t('pos.exitFullscreen') : t('pos.fullscreen')"
                            class="flex w-12 shrink-0 items-center justify-center rounded-2xl border border-gray-100 bg-white text-gray-600 shadow-xs transition-colors hover:border-green-200 hover:bg-green-50 hover:text-green-700"
                        >
                            <Minimize2 v-if="isFullscreen" class="h-5 w-5" />
                            <Maximize2 v-else class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Redesigned Payment Card with Expanded Items -->
                    <div class="flex min-h-0 flex-1 flex-col overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-xs">
                        <!-- Card Header -->
                        <div class="flex shrink-0 items-center justify-between border-b border-gray-100 px-3.5 py-2.5">
                            <div class="flex items-center space-x-2">
                                <div class="flex h-7 w-7 items-center justify-center rounded-lg bg-green-50 text-green-600">
                                    <ShoppingCart class="h-4 w-4" />
                                </div>
                                <h2 class="text-sm font-bold text-gray-900">{{ t('nav.orders') }}</h2>
                                <span
                                    v-if="totalCartItems > 0"
                                    class="rounded-full bg-green-600 px-2 py-0.5 text-[11px] font-bold text-white"
                                >
                                    {{ totalCartItems }}
                                </span>
                            </div>
                            <div class="flex items-center space-x-1">
                                <button
                                    v-if="cart.length > 0"
                                    type="button"
                                    @click="holdCurrentOrder"
                                    class="flex h-7 items-center space-x-1 rounded-lg border border-amber-200 bg-amber-50 px-2 text-[11px] font-semibold text-amber-700 transition-colors hover:bg-amber-100"
                                    :title="t('pos.holdOrder')"
                                >
                                    <PauseCircle class="h-3.5 w-3.5" />
                                    <span>{{ t('pos.holdShort') }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="showHeldOrdersModal = true"
                                    class="relative flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition-colors hover:bg-gray-50"
                                    :title="t('pos.heldOrders')"
                                >
                                    <Clock class="h-3.5 w-3.5" />
                                    <span
                                        v-if="heldOrders.length > 0"
                                        class="absolute -top-1.5 -right-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-bold text-white"
                                    >
                                        {{ heldOrders.length }}
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    @click="showShiftModal = true"
                                    :class="[
                                        'flex h-7 items-center space-x-1 rounded-lg border px-2 text-[11px] font-bold transition-colors',
                                        openCashSession
                                            ? 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100'
                                            : 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100',
                                    ]"
                                    title="Session de caisse"
                                >
                                    <span :class="['h-2 w-2 rounded-full', openCashSession ? 'bg-green-500' : 'bg-amber-500']"></span>
                                    <span>{{ activeCashRegister ? activeCashRegister.name : (openCashSession ? 'Shift' : 'Ouvrir') }}</span>
                                </button>
                                <button
                                    type="button"
                                    @click="openPinModal('recent_orders')"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition-colors hover:bg-gray-50"
                                    :title="t('pos.recentOrders')"
                                >
                                    <History class="h-3.5 w-3.5" />
                                </button>
                                <button
                                    v-if="cart.length > 0"
                                    type="button"
                                    @click="clearCart"
                                    class="flex h-7 w-7 items-center justify-center rounded-lg text-red-500 transition-colors hover:bg-red-50"
                                    :title="t('pos.clearCart')"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- Editing Completed Order Banner -->
                        <div
                            v-if="editingOrderId !== null"
                            class="flex shrink-0 items-center justify-between border-b border-blue-100 bg-blue-50 px-3.5 py-1.5 text-xs font-semibold text-blue-700"
                        >
                            <span>{{ t('pos.editingOrderBanner', { id: editingOrderId }) }}</span>
                            <button type="button" @click="cancelEditingOrder" class="text-[11px] underline hover:text-blue-900">
                                {{ t('common.cancel') }}
                            </button>
                        </div>

                        <!-- Order Type: Sur place / À emporter -->
                        <div class="shrink-0 border-b border-gray-100 bg-gray-50/50 px-3.5 py-2">
                            <div class="grid grid-cols-2 gap-1.5">
                                <button
                                    type="button"
                                    @click="selectOrderType('sur_place')"
                                    :class="[
                                        'flex items-center justify-center rounded-xl border py-1.5 text-xs font-semibold transition-all',
                                        orderType === 'sur_place'
                                            ? 'border-green-600 bg-green-600 text-white shadow-xs'
                                            : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                    ]"
                                >
                                    <UtensilsCrossed class="mr-1.5 h-3.5 w-3.5" />
                                    {{ t('pos.orderTypeDineIn') }}
                                </button>
                                <button
                                    type="button"
                                    @click="selectOrderType('emporter')"
                                    :class="[
                                        'flex items-center justify-center rounded-xl border py-1.5 text-xs font-semibold transition-all',
                                        orderType === 'emporter'
                                            ? 'border-amber-500 bg-amber-500 text-white shadow-xs'
                                            : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                    ]"
                                >
                                    <ShoppingBag class="mr-1.5 h-3.5 w-3.5" />
                                    {{ t('pos.orderTypeTakeaway') }}
                                </button>
                            </div>

                            <!-- Client Phone Input (only shown for À emporter) -->
                            <div v-if="orderType === 'emporter'" class="relative mt-2">
                                <Phone class="pointer-events-none absolute top-1/2 left-2.5 h-3.5 w-3.5 -translate-y-1/2 text-amber-600" />
                                <input
                                    ref="clientPhoneInputRef"
                                    v-model="clientPhone"
                                    type="tel"
                                    :placeholder="t('pos.clientPhonePlaceholder')"
                                    class="w-full rounded-xl border border-amber-200 bg-white py-1.5 pr-7 pl-8 text-xs font-semibold text-gray-900 placeholder-gray-400 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 focus:outline-none"
                                />
                                <button
                                    v-if="clientPhone"
                                    type="button"
                                    @click="clientPhone = ''"
                                    class="absolute top-1/2 right-2 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                >
                                    <X class="h-3.5 w-3.5" />
                                </button>
                            </div>
                        </div>

                        <!-- Expanded Cart Items List (Scrollable) -->
                        <div class="min-h-0 flex-1 overflow-y-auto px-3.5 py-2">
                            <div v-if="cart.length === 0" class="flex h-full min-h-[90px] flex-col items-center justify-center py-4 text-center">
                                <div class="mb-1.5 flex h-10 w-10 items-center justify-center rounded-full bg-gray-50 text-gray-300">
                                    <ShoppingCart class="h-5 w-5" />
                                </div>
                                <p class="text-xs font-medium text-gray-500">{{ t('pos.cartEmpty') }}</p>
                                <p class="text-[11px] text-gray-400">{{ t('pos.cartEmptyHint') }}</p>
                            </div>

                            <div v-else class="space-y-2">
                                <div
                                    v-for="item in cart"
                                    :key="item.product.id"
                                    class="flex items-center justify-between gap-2 rounded-xl border border-gray-100 bg-gray-50/60 p-2 transition-colors hover:border-green-200 hover:bg-white"
                                >
                                    <div class="flex min-w-0 flex-1 items-center space-x-2.5">
                                        <div class="h-9 w-9 shrink-0 overflow-hidden rounded-lg border border-gray-100 bg-white">
                                            <img
                                                v-if="item.product.image_url"
                                                :src="item.product.image_url"
                                                :alt="item.product.name"
                                                class="h-full w-full object-contain"
                                            />
                                            <div v-else class="flex h-full w-full items-center justify-center">
                                                <Image class="h-4 w-4 text-gray-300" />
                                            </div>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-bold text-gray-900" :title="item.product.name">
                                                {{ item.product.name }}
                                            </p>
                                            <p class="text-[11px] text-gray-500">
                                                {{ formatPrice(Number(item.product.price) + (item.extra_price ?? 0)) }} × {{ item.quantity }}
                                            </p>
                                            <p v-if="item.summary" class="truncate text-[10px] font-semibold text-amber-700" :title="item.summary">
                                                {{ item.summary }}
                                            </p>
                                        </div>
                                        <button
                                            v-if="(item.product.recipes?.length ?? 0) > 0"
                                            type="button"
                                            @click="openCustomizeItem(item)"
                                            :class="[
                                                'flex h-8 shrink-0 items-center justify-center rounded-lg border px-2 text-[11px] font-bold transition-colors',
                                                item.summary
                                                    ? 'border-amber-400 bg-amber-50 text-amber-700 hover:bg-amber-100'
                                                    : 'border-green-200 bg-green-50 text-green-700 hover:border-green-400 hover:bg-green-100',
                                            ]"
                                            title="Personnaliser"
                                        >
                                            <SlidersHorizontal class="h-4 w-4" />
                                        </button>
                                    </div>

                                    <div class="flex shrink-0 items-center space-x-2">
                                        <div class="flex items-center space-x-1 rounded-lg border border-gray-200 bg-white p-0.5">
                                            <button
                                                type="button"
                                                @click="decrementQuantity(item)"
                                                class="flex h-6 w-6 items-center justify-center rounded-md text-gray-600 transition-colors hover:bg-gray-100"
                                            >
                                                <Minus class="h-3 w-3" />
                                            </button>
                                            <span class="w-5 text-center text-xs font-bold text-gray-900">{{ item.quantity }}</span>
                                            <button
                                                type="button"
                                                @click="incrementQuantity(item)"
                                                class="flex h-6 w-6 items-center justify-center rounded-md bg-green-600 text-white transition-colors hover:bg-green-700"
                                            >
                                                <Plus class="h-3 w-3" />
                                            </button>
                                        </div>
                                        <span class="w-16 text-right text-xs font-extrabold text-gray-900">
                                            {{ formatPrice((Number(item.product.price) + (item.extra_price ?? 0)) * item.quantity) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Payment Controls Footer -->
                        <div class="shrink-0 space-y-2.5 border-t border-gray-100 bg-gray-50/70 p-3.5">
                            <!-- Compact Discounts Selector -->
                            <div>
                                <div class="grid grid-cols-4 gap-1.5">
                                    <button
                                        type="button"
                                        @click="toggleCanziDiscount"
                                        :class="[
                                            'flex flex-col items-center justify-center rounded-xl border px-1.5 py-1.5 transition-all',
                                            canziDiscount
                                                ? 'border-red-300 bg-red-50 text-red-700 shadow-xs'
                                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                        ]"
                                    >
                                        <div class="flex items-center space-x-1">
                                            <img src="/assets/canzi.png" alt="Canzi" class="h-3.5 w-3.5 object-contain" />
                                            <span class="text-[11px] font-bold">Canzi</span>
                                        </div>
                                        <span class="text-[10px] font-semibold opacity-75">{{ canziDiscountPercentage }}%</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="toggleGlovoDiscount"
                                        :class="[
                                            'flex flex-col items-center justify-center rounded-xl border px-1.5 py-1.5 transition-all',
                                            glovoDiscount
                                                ? 'border-yellow-300 bg-yellow-50 text-yellow-800 shadow-xs'
                                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                        ]"
                                    >
                                        <div class="flex items-center space-x-1">
                                            <img src="/assets/glovo.png" alt="Glovo" class="h-3.5 w-3.5 object-contain" />
                                            <span class="text-[11px] font-bold">Glovo</span>
                                        </div>
                                        <span class="text-[10px] font-semibold opacity-75">{{ glovoDiscountPercentage }}%</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="toggleOhayDiscount"
                                        :class="[
                                            'flex flex-col items-center justify-center rounded-xl border px-1.5 py-1.5 transition-all',
                                            ohayDiscount
                                                ? 'border-orange-300 bg-orange-50 text-orange-700 shadow-xs'
                                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                        ]"
                                    >
                                        <div class="flex items-center space-x-1">
                                            <img src="/assets/ohay.png" alt="Ohay" class="h-3.5 w-3.5 object-contain" />
                                            <span class="text-[11px] font-bold">Ohay</span>
                                        </div>
                                        <span class="text-[10px] font-semibold opacity-75">{{ ohayDiscountPercentage }}%</span>
                                    </button>

                                    <button
                                        type="button"
                                        @click="toggleCustomDiscount"
                                        :class="[
                                            'flex flex-col items-center justify-center rounded-xl border px-1 py-1.5 transition-all',
                                            customDiscount
                                                ? 'border-green-300 bg-green-50 text-green-700 shadow-xs'
                                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                        ]"
                                    >
                                        <div class="flex max-w-full items-center space-x-0.5">
                                            <Tag class="h-3 w-3 shrink-0" />
                                            <span class="truncate text-[10px] leading-tight font-bold">{{ t('pos.customDiscount') }}</span>
                                        </div>
                                        <span class="text-[10px] font-semibold opacity-75">{{ customDiscountPercentage }}%</span>
                                    </button>
                                </div>

                                <!-- Active Discount Percentage Editor -->
                                <div
                                    v-if="canziDiscount || glovoDiscount || ohayDiscount || customDiscount"
                                    class="mt-1.5 flex items-center justify-between rounded-xl border border-gray-200 bg-white px-2.5 py-1.5"
                                >
                                    <span class="text-[11px] font-semibold text-gray-600">
                                        {{ canziDiscount ? 'Canzi' : glovoDiscount ? 'Glovo' : ohayDiscount ? 'Ohay' : t('pos.customDiscount') }} — {{ t('pos.discountLabel') }}
                                    </span>
                                    <div class="flex items-center space-x-1.5">
                                        <input
                                            v-if="canziDiscount"
                                            type="number"
                                            v-model="canziDiscountPercentage"
                                            class="w-12 rounded-lg border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-center text-xs font-bold text-gray-900"
                                            min="0"
                                            max="100"
                                        />
                                        <input
                                            v-else-if="glovoDiscount"
                                            type="number"
                                            v-model="glovoDiscountPercentage"
                                            class="w-12 rounded-lg border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-center text-xs font-bold text-gray-900"
                                            min="0"
                                            max="100"
                                        />
                                        <input
                                            v-else-if="ohayDiscount"
                                            type="number"
                                            v-model="ohayDiscountPercentage"
                                            class="w-12 rounded-lg border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-center text-xs font-bold text-gray-900"
                                            min="0"
                                            max="100"
                                        />
                                        <input
                                            v-else
                                            type="number"
                                            v-model="customDiscountPercentage"
                                            class="w-12 rounded-lg border border-gray-200 bg-gray-50 px-1.5 py-0.5 text-center text-xs font-bold text-gray-900"
                                            min="0"
                                            max="100"
                                        />
                                        <span class="text-xs font-semibold text-gray-500">%</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Totals Summary -->
                            <div class="rounded-xl border border-gray-100 bg-white px-3 py-2 shadow-2xs">
                                <div v-if="discountAmount > 0" class="mb-1 space-y-0.5 border-b border-gray-100 pb-1 text-xs">
                                    <div class="flex justify-between text-gray-500">
                                        <span>{{ t('pos.subtotal') }}</span>
                                        <span class="font-medium">{{ formatPrice(subtotal) }}</span>
                                    </div>
                                    <div class="flex justify-between text-green-600">
                                        <span>{{ t('pos.discount') }}</span>
                                        <span class="font-semibold">-{{ formatPrice(discountAmount) }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold tracking-wide text-gray-600 uppercase">{{ t('common.total') }}</span>
                                    <span class="text-lg font-extrabold text-green-600">{{ formatPrice(total) }}</span>
                                </div>
                            </div>

                            <!-- Amount Received Trigger (Opens Number Keyboard Bottom Sheet) -->
                            <div>
                                <div class="mb-1 flex items-center justify-between">
                                    <label class="text-xs font-semibold text-gray-700">{{ t('pos.amountReceived') }}</label>
                                    <button
                                        v-if="amountReceived > 0"
                                        type="button"
                                        @click="amountReceived = 0"
                                        class="text-[11px] font-semibold text-gray-400 hover:text-red-500"
                                    >
                                        {{ t('pos.resetAmount') }}
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    @click="openNumpadSheet"
                                    class="flex w-full items-center justify-between rounded-xl border border-gray-200 bg-white px-3 py-2 text-left transition-all hover:border-green-400 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                >
                                    <div class="flex items-baseline space-x-1.5">
                                        <span class="text-base font-extrabold text-gray-900">
                                            {{ amountReceived > 0 ? amountReceived : '0' }}
                                        </span>
                                        <span class="text-xs font-semibold text-gray-400">DH</span>
                                    </div>
                                    <span class="flex items-center space-x-1.5 rounded-lg bg-green-50 px-2.5 py-1 text-xs font-semibold text-green-700">
                                        <Calculator class="h-3.5 w-3.5" />
                                        <span>{{ t('pos.keyboard') }}</span>
                                    </span>
                                </button>

                                <!-- Quick Amount Chips -->
                                <div class="mt-1.5 grid grid-cols-5 gap-1">
                                    <button
                                        type="button"
                                        :disabled="total <= 0"
                                        @click="amountReceived = Math.ceil(total)"
                                        :class="[
                                            'rounded-lg border py-1.5 text-[11px] font-bold transition-colors disabled:opacity-40',
                                            total > 0 && amountReceived === Math.ceil(total)
                                                ? 'border-green-600 bg-green-600 text-white'
                                                : 'border-green-200 bg-green-50 text-green-700 hover:bg-green-100',
                                        ]"
                                    >
                                        {{ t('pos.exactAmount') }}
                                    </button>
                                    <button
                                        v-for="amount in [50, 100, 200, 500]"
                                        :key="amount"
                                        type="button"
                                        @click="amountReceived = amount"
                                        :class="[
                                            'rounded-lg border py-1.5 text-[11px] font-bold transition-colors',
                                            amountReceived === amount
                                                ? 'border-green-600 bg-green-600 text-white'
                                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-100',
                                        ]"
                                    >
                                        {{ amount }}
                                    </button>
                                </div>
                            </div>

                            <!-- Change / Insufficient Status -->
                            <div
                                v-if="amountReceived > 0"
                                :class="[
                                    'flex items-center justify-between rounded-xl px-3 py-1.5 text-xs font-semibold',
                                    change >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600',
                                ]"
                            >
                                <span class="flex items-center">
                                    <AlertCircle v-if="change < 0" class="mr-1.5 h-3.5 w-3.5" />
                                    {{ change >= 0 ? t('pos.changeToReturn') : t('pos.remainingNeeded') }}
                                </span>
                                <span class="font-extrabold">
                                    {{ formatPrice(Math.abs(change)) }}
                                </span>
                            </div>

                            <!-- Mandatory Shift Warning -->
                            <div
                                v-if="needsOpenShift"
                                class="flex items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800"
                            >
                                <span>Veuillez ouvrir votre caisse avant de valider une commande.</span>
                                <button
                                    type="button"
                                    @click="showShiftModal = true"
                                    class="shrink-0 rounded-lg bg-amber-600 px-2.5 py-1 text-[11px] font-extrabold text-white hover:bg-amber-700"
                                >
                                    Ouvrir
                                </button>
                            </div>

                            <!-- Complete Order Button -->
                            <button
                                type="button"
                                @click="submitOrder"
                                :disabled="!canSubmitOrder || processing"
                                :class="[
                                    'flex w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-bold text-white transition-colors focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none',
                                    canSubmitOrder && !processing
                                        ? 'bg-green-600 shadow-sm hover:bg-green-700'
                                        : 'cursor-not-allowed bg-gray-300',
                                ]"
                            >
                                <LoaderCircle v-if="processing" class="mr-2 h-4 w-4 animate-spin" />
                                <CheckCircle2 v-else class="mr-2 h-4 w-4" />
                                {{ processing ? t('pos.processing') : t('pos.completeOrder') }}
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 z-50 transition-opacity duration-300 ease-out">
            <div class="absolute inset-0 bg-black/30 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl">
                    <div class="relative p-6 sm:p-8">
                        <button @click="closeSuccessModal" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                            <X class="h-5 w-5" />
                        </button>
                        <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-green-100">
                            <Check class="h-6 w-6 text-green-600" />
                        </div>
                        <h3 class="mb-4 text-center text-lg font-semibold text-gray-900">{{ t('pos.orderComplete') }}</h3>
                        <div class="mb-4 max-h-48 overflow-y-auto border-b border-gray-100 pb-4">
                            <div v-for="item in orderDetails?.orderItems" :key="item.id" class="mb-1.5 flex justify-between text-sm">
                                <span class="text-gray-700">{{ item.product.affichage_name || item.product.name }} × {{ item.quantity }}</span>
                                <span class="font-medium">{{ formatPrice(item.price) }}</span>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between rounded-lg bg-green-50 p-2.5 font-semibold text-gray-900">
                                <span>{{ t('common.total') }}</span>
                                <span>{{ formatPrice(orderDetails?.total) }}</span>
                            </div>
                            <div v-if="(orderDetails?.discount ?? 0) > 0" class="flex justify-between text-green-600">
                                <span>{{ t('pos.discountApplied') }}</span>
                                <span class="font-medium">-{{ formatPrice(orderDetails?.discount) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>{{ t('pos.amountReceived') }}</span>
                                <span class="font-medium text-gray-900">{{ formatPrice(orderDetails?.mnt_recu) }}</span>
                            </div>
                            <div class="flex justify-between text-green-600">
                                <span>{{ t('pos.change') }}</span>
                                <span class="font-medium">{{ formatPrice(orderDetails?.mnt_rendu) }}</span>
                            </div>
                            <div v-if="lastPrintResult" class="flex items-center justify-between gap-2 rounded-lg border border-gray-100 bg-gray-50 px-2.5 py-2 text-xs">
                                <span :class="lastPrintResult.customer_status === 'failed' ? 'font-bold text-red-600' : 'font-semibold text-green-700'">
                                    Ticket Client : {{ lastPrintResult.customer_status }}
                                </span>
                                <span :class="lastPrintResult.kitchen_status === 'failed' ? 'font-bold text-red-600' : 'font-semibold text-green-700'">
                                    Bon Cuisine : {{ lastPrintResult.kitchen_status }}
                                </span>
                            </div>
                        </div>
                        <div class="mt-6 grid grid-cols-3 gap-2.5">
                            <button
                                type="button"
                                @click="printReceipt"
                                class="flex items-center justify-center rounded-xl bg-blue-600 px-3 py-3 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 sm:text-sm"
                            >
                                <Printer class="mr-1.5 h-4 w-4 shrink-0" />
                                {{ t('pos.printReceipt') }}
                            </button>
                            <button
                                type="button"
                                @click="openPinModal('open_drawer')"
                                class="flex items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-xs font-semibold text-amber-800 shadow-xs transition-colors hover:bg-amber-100 active:scale-95 sm:text-sm"
                            >
                                <Lock class="mr-1.5 h-4 w-4 shrink-0" />
                                {{ t('pos.openDrawer') }}
                            </button>
                            <button
                                type="button"
                                @click="closeSuccessModal"
                                class="flex items-center justify-center rounded-xl bg-green-600 px-3 py-3 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-green-700 sm:text-sm"
                            >
                                {{ t('pos.newOrder') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cart Modal -->
        <div v-if="showCartModal" class="fixed inset-0 z-50 transition-opacity duration-300 ease-out">
            <div class="absolute inset-0 bg-black/30 backdrop-blur-sm" @click="showCartModal = false"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
                    <div class="relative p-6">
                        <button @click="showCartModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                            <X class="h-5 w-5" />
                        </button>
                        <h3 class="mb-5 text-xl font-semibold text-gray-900">Shopping Cart</h3>

                        <div v-if="cart.length === 0" class="py-8 text-center">
                            <ShoppingCart class="mx-auto mb-3 h-12 w-12 text-gray-300" />
                            <p class="text-gray-500">Your cart is empty</p>
                        </div>

                        <div v-else class="max-h-96 space-y-4 overflow-y-auto">
                            <div v-for="item in cart" :key="item.product.id" class="flex items-center justify-between border-b border-gray-100 pb-4">
                                <div class="flex items-center space-x-3">
                                    <div class="h-14 w-14 overflow-hidden rounded-xl bg-gray-50">
                                        <img
                                            v-if="item.product.image_url"
                                            :src="item.product.image_url"
                                            :alt="item.product.name"
                                            class="h-full w-full object-contain"
                                        />
                                        <div v-else class="flex h-full w-full items-center justify-center">
                                            <Image class="h-6 w-6 text-gray-400" />
                                        </div>
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-semibold text-gray-900">{{ item.product.name }}</h3>
                                        <p class="text-xs text-gray-500">{{ formatPrice(item.product.price) }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2">
                                    <button
                                        @click.stop="decrementQuantity(item)"
                                        class="rounded-full p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                                    >
                                        <Minus class="h-4 w-4" />
                                    </button>
                                    <span class="w-6 text-center text-sm font-semibold text-gray-900">{{ item.quantity }}</span>
                                    <button
                                        @click.stop="incrementQuantity(item)"
                                        class="rounded-full p-1.5 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                                    >
                                        <Plus class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="cart.length > 0" class="mt-5 border-t border-gray-200 pt-4">
                            <div class="mb-4 flex items-center justify-between">
                                <span class="text-base font-semibold text-gray-700">Total</span>
                                <span class="text-xl font-bold text-green-600">{{ formatPrice(total) }}</span>
                            </div>
                            <button
                                @click="showCartModal = false"
                                class="w-full rounded-xl bg-green-600 px-4 py-3 text-sm font-semibold text-white hover:bg-green-700"
                            >
                                Close Cart
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Held Orders Modal -->
        <div v-if="showHeldOrdersModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="showHeldOrdersModal = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <Clock class="h-5 w-5 text-amber-600" />
                        <h3 class="text-base font-bold text-gray-900">{{ t('pos.heldOrders') }} ({{ heldOrders.length }})</h3>
                    </div>
                    <button type="button" @click="showHeldOrdersModal = false" class="text-gray-400 hover:text-gray-600">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div v-if="heldOrders.length === 0" class="py-8 text-center text-xs text-gray-500">
                    {{ t('pos.noHeldOrders') }}
                </div>

                <div v-else class="max-h-80 space-y-2.5 overflow-y-auto">
                    <div
                        v-for="held in heldOrders"
                        :key="held.id"
                        class="rounded-xl border border-gray-100 bg-gray-50 p-3"
                    >
                        <div class="mb-1.5 flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-900">{{ held.label }}</span>
                            <span class="text-xs font-extrabold text-green-600">{{ formatPrice(held.total) }}</span>
                        </div>
                        <p class="mb-2 truncate text-[11px] text-gray-500">
                            {{ held.cart.map((i) => `${i.quantity}x ${i.product.name}`).join(', ') }}
                        </p>
                        <div class="flex gap-2">
                            <button
                                type="button"
                                @click="resumeHeldOrder(held.id)"
                                class="flex-1 rounded-lg bg-green-600 py-1.5 text-xs font-bold text-white hover:bg-green-700"
                            >
                                {{ t('pos.resumeOrder') }}
                            </button>
                            <button
                                type="button"
                                @click="deleteHeldOrder(held.id)"
                                class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-100"
                            >
                                {{ t('common.delete') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Completed Orders Modal (Reopen & Add Items) -->
        <div v-if="showRecentOrdersModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="showRecentOrdersModal = false"></div>
            <div class="relative z-10 w-full max-w-md rounded-2xl bg-white p-5 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <History class="h-5 w-5 text-blue-600" />
                        <h3 class="text-base font-bold text-gray-900">{{ t('pos.recentOrders') }}</h3>
                    </div>
                    <button type="button" @click="showRecentOrdersModal = false" class="text-gray-400 hover:text-gray-600">
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div v-if="loadingRecentOrders" class="py-8 text-center text-xs text-gray-500">
                    {{ t('common.loading') }}
                </div>
                <div v-else-if="recentOrders.length === 0" class="py-8 text-center text-xs text-gray-500">
                    {{ t('orders.noOrders') }}
                </div>
                <div v-else class="max-h-80 space-y-2.5 overflow-y-auto">
                    <div
                        v-for="ord in recentOrders"
                        :key="ord.id"
                        class="rounded-xl border border-gray-100 bg-gray-50 p-3"
                    >
                        <div class="mb-1 flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-900">{{ t('pos.orderNumber') }}{{ ord.daily_number || ord.id }}</span>
                            <span class="text-xs font-extrabold text-green-600">{{ formatPrice(ord.total) }}</span>
                        </div>
                        <p class="mb-2 truncate text-[11px] text-gray-500">
                            {{ (ord.order_items || ord.orderItems || []).map((i: any) => `${i.quantity}x ${i.product?.name}`).join(', ') }}
                        </p>
                        <div class="flex gap-1.5">
                            <button
                                v-if="canReprintCustomerOrder(ord)"
                                type="button"
                                @click="reprintOrderTicket(ord.id, 'customer')"
                                class="flex-1 rounded-lg bg-green-600 py-2 text-xs font-bold text-white hover:bg-green-700"
                            >
                                Imprimer DUPLICATA
                            </button>
                            <span
                                v-else
                                class="flex-1 rounded-lg border border-gray-200 bg-gray-100 py-1.5 text-center text-[11px] font-semibold text-gray-500"
                            >
                                Session clôturée (Admin requis)
                            </span>
                            <button
                                v-if="activeUser?.role === 'admin'"
                                type="button"
                                @click="reprintOrderTicket(ord.id, 'kitchen')"
                                class="flex-1 rounded-lg border border-amber-200 bg-amber-50 py-2 text-xs font-bold text-amber-800 hover:bg-amber-100"
                            >
                                Bon Cuisine (DUPLICATA)
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Register / Employee Personal PIN Login Modal -->
        <div v-if="showEmployeeLoginModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div
                class="fixed inset-0 bg-black/50 backdrop-blur-xs"
                @click="!mustLoginBeforePos && closeEmployeeLoginModal()"
            ></div>
            <div
                :class="[
                    'relative z-10 w-full rounded-3xl bg-white p-5 shadow-2xl transition-all',
                    !selectedRegister && !selectedEmployee && cashRegistersList.length > 0 ? 'max-w-xl' : 'max-w-sm',
                ]"
            >
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-green-50 text-green-600">
                            <UserCheck class="h-4 w-4" />
                        </div>
                        <h3 class="text-base font-bold text-gray-900">
                            {{
                                selectedRegister
                                    ? `Saisir le code PIN — ${selectedRegister.name}`
                                    : selectedEmployee
                                      ? `PIN : ${selectedEmployee.name}`
                                      : cashRegistersList.length > 0
                                        ? 'Sélectionner une caisse'
                                        : t('auth.pinTitle')
                            }}
                        </h3>
                    </div>
                    <div class="flex items-center space-x-2">
                        <LocaleSwitcher compact @error="showError" />
                        <button
                            v-if="!mustLoginBeforePos"
                            type="button"
                            @click="closeEmployeeLoginModal"
                            class="flex h-8 w-8 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>
                </div>

                <!-- Step 1A: 4 Dedicated Cash Registers (Hack, Black, Attack, Brown) -->
                <div v-if="!selectedRegister && !selectedEmployee && cashRegistersList.length > 0" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <button
                            v-for="reg in cashRegistersList"
                            :key="reg.id"
                            type="button"
                            @click="selectRegisterForLogin(reg)"
                            class="group flex h-28 flex-col items-center justify-center rounded-2xl border-2 border-gray-200 bg-white p-3 text-center shadow-xs transition-all hover:-translate-y-0.5 hover:border-green-600 hover:bg-green-50/60"
                        >
                            <span class="mb-2 flex h-10 w-10 items-center justify-center rounded-xl bg-green-600 text-sm font-extrabold text-white shadow-xs">
                                {{ reg.name.slice(0, 1).toUpperCase() }}
                            </span>
                            <span class="text-sm font-extrabold text-gray-900">{{ reg.name }}</span>
                        </button>
                    </div>
                    <div v-if="adminEmployeesList.length > 0" class="border-t border-gray-100 pt-3">
                        <p class="mb-2 text-[11px] font-bold text-gray-400 uppercase">Accès Administrateur</p>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="adm in adminEmployeesList"
                                :key="adm.id"
                                type="button"
                                @click="selectEmployeeForLogin(adm)"
                                class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-bold text-gray-700 hover:border-green-500 hover:bg-green-50"
                            >
                                {{ adm.name }}
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Step 1B: Fallback Employee List (if no cash_registers provisioned yet) -->
                <div v-else-if="!selectedRegister && !selectedEmployee" class="max-h-72 space-y-2 overflow-y-auto">
                    <p v-if="posEmployeesList.length === 0" class="py-6 text-center text-xs text-gray-500">
                        {{ t('auth.noEmployees') }}
                    </p>
                    <button
                        v-for="emp in posEmployeesList"
                        :key="emp.id"
                        type="button"
                        @click="selectEmployeeForLogin(emp)"
                        class="flex w-full items-center justify-between rounded-2xl border border-gray-200 bg-gray-50/70 px-4 py-3 text-left transition-colors hover:border-green-400 hover:bg-green-50"
                    >
                        <span class="text-sm font-bold text-gray-900">{{ emp.name }}</span>
                        <span class="rounded-lg bg-white px-2 py-0.5 text-[10px] font-bold text-gray-600 uppercase shadow-2xs">
                            {{ emp.role }}
                        </span>
                    </button>
                </div>

                <!-- Step 2: 6-Digit Personal PIN -->
                <div v-else>
                    <button
                        type="button"
                        @click="selectedRegister = null; selectedEmployee = null; employeePinInput = ''; employeePinError = ''"
                        class="mb-2 text-xs font-semibold text-green-700 hover:underline"
                    >
                        ← {{ cashRegistersList.length > 0 ? 'Changer de caisse' : t('nav.switchEmployee') }}
                    </button>

                    <div class="mb-3 flex justify-center space-x-2 py-2">
                        <div
                            v-for="i in 6"
                            :key="i"
                            :class="[
                                'flex h-10 w-9 items-center justify-center rounded-xl border-2 text-lg font-bold transition-all',
                                employeePinInput.length >= i
                                    ? 'border-green-600 bg-green-50 text-green-700'
                                    : 'border-gray-200 bg-gray-50 text-gray-300',
                            ]"
                        >
                            {{ employeePinInput.length >= i ? '•' : '' }}
                        </div>
                    </div>

                    <p v-if="employeePinError" class="mb-3 text-center text-xs font-semibold text-red-500">
                        {{ employeePinError }}
                    </p>

                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="key in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
                            :key="key"
                            type="button"
                            @click="pressEmployeePinKey(key)"
                            class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-white text-lg font-bold text-gray-900 transition-all hover:bg-gray-50 active:scale-95"
                        >
                            {{ key }}
                        </button>
                        <button
                            type="button"
                            @click="employeePinInput = ''; employeePinError = ''"
                            class="flex h-12 items-center justify-center rounded-2xl border border-red-200 bg-red-50 text-xs font-bold text-red-600 transition-all hover:bg-red-100 active:scale-95"
                        >
                            Clear
                        </button>
                        <button
                            type="button"
                            @click="pressEmployeePinKey('0')"
                            class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-white text-lg font-bold text-gray-900 transition-all hover:bg-gray-50 active:scale-95"
                        >
                            0
                        </button>
                        <button
                            type="button"
                            @click="employeePinInput = employeePinInput.slice(0, -1)"
                            class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-gray-100 text-gray-700 transition-all hover:bg-gray-200 active:scale-95"
                        >
                            <Delete class="h-5 w-5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 6-Digit PIN Modal (Open Caisse / Save Order) -->
        <div v-if="showCaissePinModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40 backdrop-blur-xs" @click="closeCaissePinModal"></div>
            <div class="relative z-10 w-full max-w-xs rounded-3xl bg-white p-5 shadow-2xl">
                <div class="mb-4 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                            <Lock class="h-4 w-4" />
                        </div>
                        <h3 class="text-base font-bold text-gray-900">
                            {{
                                pinAction === 'save_order'
                                    ? 'Code PIN Database'
                                    : pinAction === 'reset_counter'
                                      ? 'Fin de Service (PIN)'
                                      : pinAction === 'recent_orders'
                                        ? 'Reprendre Commande (PIN)'
                                        : 'Code PIN Caisse'
                            }}
                        </h3>
                    </div>
                    <button
                        type="button"
                        @click="closeCaissePinModal"
                        class="flex h-8 w-8 items-center justify-center rounded-full text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                    >
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- 6-Digit PIN Dots Display -->
                <div class="mb-3 flex justify-center space-x-2 py-2">
                    <div
                        v-for="i in 6"
                        :key="i"
                        :class="[
                            'flex h-10 w-9 items-center justify-center rounded-xl border-2 text-lg font-bold transition-all',
                            caissePinInput.length >= i
                                ? 'border-amber-500 bg-amber-50 text-amber-700'
                                : 'border-gray-200 bg-gray-50 text-gray-300',
                        ]"
                    >
                        {{ caissePinInput.length >= i ? '•' : '' }}
                    </div>
                </div>

                <p v-if="caissePinError" class="mb-3 text-center text-xs font-semibold text-red-500">
                    {{ caissePinError }}
                </p>

                <!-- PIN Keypad -->
                <div class="grid grid-cols-3 gap-2">
                    <button
                        v-for="key in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
                        :key="key"
                        type="button"
                        @click="pressCaissePinKey(key)"
                        class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-white text-lg font-bold text-gray-900 transition-all hover:bg-gray-50 active:scale-95"
                    >
                        {{ key }}
                    </button>
                    <button
                        type="button"
                        @click="caissePinInput = ''; caissePinError = ''"
                        class="flex h-12 items-center justify-center rounded-2xl border border-red-200 bg-red-50 text-xs font-bold text-red-600 transition-all hover:bg-red-100 active:scale-95"
                    >
                        Clear
                    </button>
                    <button
                        type="button"
                        @click="pressCaissePinKey('0')"
                        class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-white text-lg font-bold text-gray-900 transition-all hover:bg-gray-50 active:scale-95"
                    >
                        0
                    </button>
                    <button
                        type="button"
                        @click="caissePinInput = caissePinInput.slice(0, -1)"
                        class="flex h-12 items-center justify-center rounded-2xl border border-gray-200 bg-gray-100 text-gray-700 transition-all hover:bg-gray-200 active:scale-95"
                    >
                        <Delete class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </div>

        <!-- Number Keyboard Bottom Sheet -->
        <Transition name="bottom-sheet">
            <div v-if="showNumpadSheet" class="fixed inset-0 z-50 flex items-end justify-center">
                <!-- Backdrop -->
                <div class="fixed inset-0 bg-black/40 backdrop-blur-[2px]" @click="closeNumpadSheet"></div>

                <!-- Sheet -->
                <div
                    class="sheet-panel relative z-10 w-full max-w-md rounded-t-3xl border-t border-gray-100 bg-white px-4 pt-3 pb-5 shadow-2xl"
                >
                    <!-- Drag Handle -->
                    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-gray-200"></div>

                    <!-- Header -->
                    <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center space-x-2">
                            <div class="flex h-8 w-8 items-center justify-center rounded-xl bg-green-50 text-green-600">
                                <Calculator class="h-4 w-4" />
                            </div>
                            <h3 class="text-base font-bold text-gray-900">Amount Received</h3>
                        </div>
                        <button
                            type="button"
                            @click="closeNumpadSheet"
                            class="flex h-8 w-8 items-center justify-center rounded-full text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Live Amount Display -->
                    <div class="mb-3 rounded-2xl border border-gray-100 bg-gray-50 p-3.5">
                        <div class="mb-1 flex items-center justify-between text-xs">
                            <span class="font-medium text-gray-500">Total: {{ formatPrice(total) }}</span>
                            <span
                                v-if="amountReceived > 0"
                                :class="change >= 0 ? 'font-bold text-green-600' : 'font-bold text-red-500'"
                            >
                                {{ change >= 0 ? `Change: ${formatPrice(change)}` : `Need: ${formatPrice(Math.abs(change))}` }}
                            </span>
                        </div>
                        <div class="flex items-baseline justify-end space-x-1.5">
                            <span class="text-3xl font-extrabold tracking-tight text-gray-900">
                                {{ numpadInput || '0' }}
                            </span>
                            <span class="text-sm font-bold text-gray-400">DH</span>
                        </div>
                    </div>

                    <!-- Quick Amount Chips -->
                    <div class="mb-3 grid grid-cols-5 gap-1.5">
                        <button
                            type="button"
                            :disabled="total <= 0"
                            @click="setQuickNumpadAmount(Math.ceil(total))"
                            class="rounded-xl border border-green-200 bg-green-50 py-2 text-xs font-bold text-green-700 transition-colors hover:bg-green-100 disabled:opacity-40"
                        >
                            Exact
                        </button>
                        <button
                            v-for="amount in [20, 50, 100, 200]"
                            :key="amount"
                            type="button"
                            @click="setQuickNumpadAmount(amount)"
                            class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-bold text-gray-700 transition-colors hover:bg-gray-50"
                        >
                            {{ amount }}
                        </button>
                    </div>

                    <!-- Numeric Keypad -->
                    <div class="grid grid-cols-3 gap-2">
                        <button
                            v-for="key in ['1', '2', '3', '4', '5', '6', '7', '8', '9', '.', '0']"
                            :key="key"
                            type="button"
                            @click="pressNumpadKey(key)"
                            class="flex h-13 items-center justify-center rounded-2xl border border-gray-200 bg-white text-xl font-bold text-gray-900 shadow-2xs transition-all hover:bg-gray-50 active:scale-95 active:bg-gray-100"
                        >
                            {{ key }}
                        </button>
                        <button
                            type="button"
                            @click="backspaceNumpad"
                            class="flex h-13 items-center justify-center rounded-2xl border border-gray-200 bg-gray-100 text-gray-700 transition-all hover:bg-gray-200 active:scale-95"
                            title="Backspace"
                        >
                            <Delete class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Bottom Actions -->
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        <button
                            type="button"
                            @click="clearNumpad"
                            class="col-span-1 rounded-2xl border border-red-200 bg-red-50 py-3 text-sm font-bold text-red-600 transition-colors hover:bg-red-100"
                        >
                            {{ t('pos.clearCart') }}
                        </button>
                        <button
                            type="button"
                            @click="closeNumpadSheet"
                            class="col-span-2 rounded-2xl bg-green-600 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-green-700"
                        >
                            {{ t('common.confirm') }}
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <!-- Item Customization Modal -->
        <ItemCustomizationModal
            :open="showCustomizeModal"
            :product="customizingItem?.product ?? null"
            :sauces="saucesList"
            :supplements="supplementsList"
            :initial-customization="customizingItem?.customizations ?? null"
            @close="showCustomizeModal = false"
            @confirm="applyItemCustomization"
        />

        <!-- Cashier Shift Open / Close & Two End-of-Service Reports Modal -->
        <div
            v-if="showShiftModal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @keydown.esc.prevent
        >
            <div class="fixed inset-0 bg-black/55 backdrop-blur-xs" @click="!needsOpenShift && !endOfServiceReports && (showShiftModal = false)"></div>
            <div class="relative z-10 flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
                    <h3 class="text-base font-extrabold text-gray-900">
                        {{ endOfServiceReports ? 'Rapports de Fin de Service' : openCashSession ? `Session Ouverte #${openCashSession.id}` : 'Ouvrir Session de Caisse' }}
                    </h3>
                    <button
                        v-if="!needsOpenShift && !endOfServiceReports"
                        type="button"
                        @click="showShiftModal = false"
                        class="rounded-full p-1.5 text-gray-400 hover:bg-gray-100"
                    >
                        <X class="h-5 w-5" />
                    </button>
                </div>

                <div class="min-h-0 flex-1 overflow-y-auto p-5 space-y-4">
                    <template v-if="endOfServiceReports">
                        <div v-if="endOfServicePrintResult" class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-xs">
                            <span :class="endOfServicePrintResult.sales_status === 'failed' ? 'font-bold text-red-600' : 'font-semibold text-green-700'">
                                Ticket 1 (Fin de Caisse) : {{ endOfServicePrintResult.sales_status || '—' }}
                            </span>
                            <span :class="endOfServicePrintResult.complimentary_status === 'failed' ? 'font-bold text-red-600' : 'font-semibold text-green-700'">
                                Ticket 2 (Repas Offerts) : {{ endOfServicePrintResult.complimentary_status || '—' }}
                            </span>
                        </div>
                        <p
                            v-if="endOfServicePrintResult?.sales_error || endOfServicePrintResult?.complimentary_error"
                            class="rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700"
                        >
                            {{ endOfServicePrintResult.sales_error || endOfServicePrintResult.complimentary_error }}
                        </p>
                        <div class="grid gap-4 md:grid-cols-2">
                            <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4">
                                <h4 class="mb-2 text-xs font-extrabold text-gray-700 uppercase">1. FIN DE CAISSE — CUSTOMER SALES</h4>
                                <pre class="whitespace-pre-wrap font-mono text-[11px] text-gray-800">{{ endOfServiceReports.customer_sales_report?.text }}</pre>
                            </div>
                            <div class="rounded-2xl border border-green-200 bg-green-50/50 p-4">
                                <h4 class="mb-2 text-xs font-extrabold text-green-800 uppercase">2. FIN DE SERVICE — REPAS OFFERTS</h4>
                                <pre class="whitespace-pre-wrap font-mono text-[11px] text-gray-800">{{ endOfServiceReports.complimentary_meals_report?.text }}</pre>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                            <button
                                type="button"
                                :disabled="printingReportBusy"
                                @click="printClosedShiftReports('sales')"
                                class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                            >
                                Imprimer Fin de Caisse
                            </button>
                            <button
                                type="button"
                                :disabled="printingReportBusy"
                                @click="printClosedShiftReports('complimentary')"
                                class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-bold text-gray-700 hover:bg-gray-50 disabled:opacity-50"
                            >
                                Imprimer Repas Personnel & Famille
                            </button>
                            <button
                                type="button"
                                :disabled="printingReportBusy"
                                @click="printClosedShiftReports('both')"
                                class="rounded-xl border border-blue-200 bg-blue-50 py-2 text-xs font-bold text-blue-700 hover:bg-blue-100 disabled:opacity-50"
                            >
                                Imprimer les 2 tickets
                            </button>
                        </div>
                        <button
                            type="button"
                            :disabled="shiftBusy"
                            @click="finishShiftClosureAndLogout"
                            class="w-full rounded-xl bg-green-600 py-2.5 text-sm font-bold text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            Fermer
                        </button>
                    </template>

                    <template v-else-if="!openCashSession">
                        <p v-if="needsOpenShift" class="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs font-bold text-amber-800">
                            Veuillez ouvrir votre caisse avant de valider une commande.
                        </p>
                        <p v-if="shiftError" class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-bold text-red-700">
                            {{ shiftError }}
                        </p>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Fond de caisse initial (DH)</label>
                            <input
                                v-model="shiftFloatInput"
                                type="number"
                                min="0"
                                step="0.5"
                                placeholder="Saisir le montant réel (ex: 1000)"
                                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm font-bold focus:border-green-500 focus:outline-none"
                            />
                        </div>
                        <button
                            type="button"
                            :disabled="shiftBusy"
                            @click="openCashShift"
                            class="w-full rounded-xl bg-green-600 py-2.5 text-sm font-bold text-white hover:bg-green-700 disabled:opacity-50"
                        >
                            {{ shiftBusy ? '...' : 'Ouvrir la session' }}
                        </button>
                    </template>

                    <template v-else>
                        <div class="rounded-xl bg-gray-50 p-3 text-xs text-gray-700">
                            Fond initial : <strong>{{ Number(openCashSession.opening_float).toFixed(2) }} DH</strong>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-bold text-gray-700">Montant compté en caisse (DH)</label>
                            <input
                                v-model.number="shiftClosingCounted"
                                type="number"
                                min="0"
                                step="0.5"
                                class="w-full rounded-xl border border-gray-200 px-3.5 py-2.5 text-sm font-bold focus:border-green-500 focus:outline-none"
                            />
                        </div>
                        <button
                            type="button"
                            :disabled="shiftBusy"
                            @click="closeCashShift"
                            class="w-full rounded-xl bg-red-600 py-2.5 text-sm font-bold text-white hover:bg-red-700 disabled:opacity-50"
                        >
                            {{ shiftBusy ? '...' : 'Clôturer la session & Générer les 2 rapports' }}
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <!-- Error Alert -->
        <div v-if="errorMessage" class="fixed right-4 bottom-4 z-50 rounded-xl border-l-4 border-red-500 bg-red-50 p-4 shadow-md">
            <div class="flex items-center">
                <AlertCircle class="h-5 w-5 text-red-500" />
                <p class="ml-3 text-sm text-red-700">{{ errorMessage }}</p>
                <button @click="errorMessage = ''" class="ml-4 text-red-400 hover:text-red-600">
                    <X class="h-4 w-4" />
                </button>
            </div>
        </div>
    </PosLayout>
</template>

<script setup lang="ts">
import ItemCustomizationModal from '@/components/ItemCustomizationModal.vue';
import LocaleSwitcher from '@/components/LocaleSwitcher.vue';
import { useLocale } from '@/composables/useLocale';
import PosLayout from '@/layouts/PosLayout.vue';
import { router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertCircle,
    Calculator,
    Check,
    CheckCircle2,
    Clock,
    Database,
    Delete,
    History,
    Image,
    LayoutGrid,
    List,
    LoaderCircle,
    Lock,
    Maximize2,
    Minimize2,
    Minus,
    PauseCircle,
    Phone,
    Plus,
    Printer,
    RotateCcw,
    Search,
    ShoppingBag,
    ShoppingCart,
    SlidersHorizontal,
    Tag,
    Trash2,
    UserCheck,
    UtensilsCrossed,
    X,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';

axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
axios.defaults.withCredentials = true;

interface Category {
    id: number;
    name: string;
    image_url?: string;
    products?: Product[];
}

interface Product {
    id: number;
    name: string;
    affichage_name?: string;
    price: number;
    image_url?: string;
    category_id?: number;
    category?: Category;
    recipes?: any[];
}

interface CartItem {
    product: Product;
    quantity: number;
    customizations?: {
        removed_ingredient_ids: number[];
        remove_all_sauces: boolean;
        selected_sauce_ids: number[];
        extra_cheddar: boolean;
        supplement_product_ids?: number[];
    };
    extra_price?: number;
    summary?: string;
}

interface OrderDetails {
    id: number | string;
    daily_number?: number;
    total: number;
    mnt_recu: number;
    mnt_rendu: number;
    discount: number;
    discount_type?: string;
    created_at?: string;
    orderItems: {
        id: number;
        product: Product;
        quantity: number;
        price: number;
        subtotal?: number;
    }[];
}

const canziDiscountPercentage = ref(15);
const glovoDiscountPercentage = ref(33);
const ohayDiscountPercentage = ref(20);
const customDiscountPercentage = ref(0);
const customDiscount = ref(false);

interface PosEmployee {
    id: number;
    name: string;
    role: string;
}

interface CashRegisterItem {
    id: number;
    name: string;
    is_active: boolean;
}

const props = defineProps<{
    categories: Category[];
    sauces?: { id: number; name: string; slug: string }[];
    supplements?: { id: number; name: string; affichage_name?: string; price: number }[];
    dailyOrderNumber?: number;
    posEmployees?: PosEmployee[];
    cashRegisters?: CashRegisterItem[];
    activeCashRegister?: CashRegisterItem | null;
    openCashSession?: { id: number; user_id: number; cash_register_id?: number | null; status: string; opening_float: number | string } | null;
}>();
const saucesList = computed(() => props.sauces ?? []);
const supplementsList = computed(() => props.supplements ?? []);
const cashRegistersList = computed(() => props.cashRegisters ?? []);
const activeCashRegister = ref<CashRegisterItem | null>(props.activeCashRegister ?? null);
const openCashSession = ref(props.openCashSession ?? null);
const showShiftModal = ref(false);
const shiftFloatInput = ref<string>('');
const shiftClosingCounted = ref(0);
const shiftBusy = ref(false);
const shiftError = ref('');
const endOfServiceReports = ref<any | null>(null);
const endOfServicePrintResult = ref<any | null>(null);
const closedSessionId = ref<number | null>(null);
const printingReportBusy = ref(false);
const showCustomizeModal = ref(false);
const customizingItem = ref<CartItem | null>(null);

const page = usePage();
const activeUser = computed(() => (page.props.auth as any)?.user ?? null);
const requirePosAuth = computed(() => Boolean((page.props.pos as any)?.require_auth));
const mustLoginBeforePos = computed(() => requirePosAuth.value && !activeUser.value);
const needsOpenShift = computed(() => Boolean(requirePosAuth.value && activeUser.value && !openCashSession.value));

watch(
    () => props.openCashSession,
    (val) => {
        openCashSession.value = val ?? null;
    },
);

watch(
    [() => activeUser.value?.id, () => openCashSession.value, () => requirePosAuth.value],
    ([userId, session, reqAuth]) => {
        if (reqAuth && userId && !session && !endOfServiceReports.value) {
            showShiftModal.value = true;
        }
    },
    { immediate: true },
);
const posEmployeesList = ref<PosEmployee[]>(props.posEmployees || []);
const adminEmployeesList = computed(() => posEmployeesList.value.filter((e) => e.role === 'admin'));
const { t, locale } = useLocale();
const showEmployeeLoginModal = ref<boolean>(mustLoginBeforePos.value);
const selectedRegister = ref<CashRegisterItem | null>(null);
const selectedEmployee = ref<PosEmployee | null>(null);

watch(
    () => props.activeCashRegister,
    (val) => {
        activeCashRegister.value = val ?? null;
    },
);
const employeePinInput = ref<string>('');
const employeePinError = ref<string>('');
const pendingClientRequestId = ref<string | null>(null);

const currentDailySeq = ref<number>(props.dailyOrderNumber ?? 0);

const selectedCategory = ref<number | null>(null);
const showAllProducts = ref<boolean>(false);
const searchQuery = ref<string>('');
const viewMode = ref<'grid' | 'list'>('grid');
const categoriesScrollRef = ref<HTMLElement | null>(null);
const cart = ref<CartItem[]>([]);
const amountReceived = ref<number>(0);
const showSuccessModal = ref<boolean>(false);
const lastPrintResult = ref<{ customer_status: string; kitchen_status: string } | null>(null);
const showCartModal = ref<boolean>(false);
const showNumpadSheet = ref<boolean>(false);
const numpadInput = ref<string>('');
const isFullscreen = ref<boolean>(false);
const isPrinting = ref<boolean>(false);
const showCaissePinModal = ref<boolean>(false);
const pinAction = ref<'open_drawer' | 'save_order' | 'reset_counter' | 'recent_orders'>('open_drawer');
const caissePinInput = ref<string>('');
const caissePinError = ref<string>('');
const orderDetails = ref<OrderDetails | null>(null);
const processing = ref<boolean>(false);
const errorMessage = ref<string>('');
const canziDiscount = ref<boolean>(false);
const glovoDiscount = ref<boolean>(false);
const ohayDiscount = ref<boolean>(false);
const saveOrder = ref<boolean>(true);
const orderType = ref<'sur_place' | 'emporter'>('sur_place');
const clientPhone = ref<string>('');
const clientPhoneInputRef = ref<HTMLInputElement | null>(null);

interface HeldOrder {
    id: string;
    label: string;
    cart: CartItem[];
    total: number;
    orderType: 'sur_place' | 'emporter';
    clientPhone: string;
}

const HELD_ORDERS_KEY = 'saladay_held_orders';
const loadHeldOrders = (): HeldOrder[] => {
    try {
        const raw = localStorage.getItem(HELD_ORDERS_KEY);
        return raw ? JSON.parse(raw) : [];
    } catch {
        return [];
    }
};
const heldOrders = ref<HeldOrder[]>(loadHeldOrders());
const showHeldOrdersModal = ref<boolean>(false);
const showRecentOrdersModal = ref<boolean>(false);
const loadingRecentOrders = ref<boolean>(false);
const recentOrders = ref<any[]>([]);
const editingOrderId = ref<number | null>(null);

const showCategoriesHome = computed(() => selectedCategory.value === null && !searchQuery.value.trim() && !showAllProducts.value);

const selectCategory = (categoryId: number) => {
    selectedCategory.value = categoryId;
    showAllProducts.value = false;
};

const goToCategoriesHome = () => {
    selectedCategory.value = null;
    showAllProducts.value = false;
    searchQuery.value = '';
};

const viewAllProducts = () => {
    selectedCategory.value = null;
    showAllProducts.value = true;
};

const filteredProducts = computed(() => {
    const base =
        selectedCategory.value === null
            ? props.categories.flatMap((cat: Category) => cat.products || [])
            : props.categories.find((c: Category) => c.id === selectedCategory.value)?.products || [];

    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return base;
    return base.filter(
        (p: Product) =>
            p.name.toLowerCase().includes(q) || (p.affichage_name && p.affichage_name.toLowerCase().includes(q)),
    );
});

const subtotal = computed(() => {
    return cart.value.reduce((sum: number, item: CartItem) => sum + (Number(item.product.price) + (item.extra_price ?? 0)) * item.quantity, 0);
});

const totalCartItems = computed(() => {
    return cart.value.reduce((sum: number, item: CartItem) => sum + item.quantity, 0);
});

const discountAmount = computed(() => {
    if (canziDiscount.value) {
        return (subtotal.value * canziDiscountPercentage.value) / 100;
    } else if (glovoDiscount.value) {
        return (subtotal.value * glovoDiscountPercentage.value) / 100;
    } else if (ohayDiscount.value) {
        return (subtotal.value * ohayDiscountPercentage.value) / 100;
    } else if (customDiscount.value) {
        return (subtotal.value * customDiscountPercentage.value) / 100;
    }
    return 0;
});

const total = computed(() => subtotal.value - discountAmount.value);

const change = computed(() => amountReceived.value - total.value);

const canSubmitOrder = computed(() => cart.value.length > 0 && amountReceived.value >= total.value && !needsOpenShift.value);

const activeDiscountType = computed(() => {
    if (canziDiscount.value) return `Canzi (${canziDiscountPercentage.value}%)`;
    if (glovoDiscount.value) return `Glovo (${glovoDiscountPercentage.value}%)`;
    if (ohayDiscount.value) return `Ohay (${ohayDiscountPercentage.value}%)`;
    if (customDiscount.value) return `Custom (${customDiscountPercentage.value}%)`;
    return null;
});

const showError = (message: string) => {
    errorMessage.value = message;
    setTimeout(() => {
        errorMessage.value = '';
    }, 5000);
};

const toggleCustomDiscount = () => {
    customDiscount.value = !customDiscount.value;
    if (customDiscount.value) {
        canziDiscount.value = false;
        glovoDiscount.value = false;
        ohayDiscount.value = false;
    }
};

const toggleCanziDiscount = () => {
    canziDiscount.value = !canziDiscount.value;
    if (canziDiscount.value) {
        glovoDiscount.value = false;
        ohayDiscount.value = false;
        customDiscount.value = false;
    }
};

const toggleGlovoDiscount = () => {
    glovoDiscount.value = !glovoDiscount.value;
    if (glovoDiscount.value) {
        canziDiscount.value = false;
        ohayDiscount.value = false;
        customDiscount.value = false;
    }
};

const toggleOhayDiscount = () => {
    ohayDiscount.value = !ohayDiscount.value;
    if (ohayDiscount.value) {
        canziDiscount.value = false;
        glovoDiscount.value = false;
        customDiscount.value = false;
    }
};

const selectOrderType = (type: 'sur_place' | 'emporter') => {
    orderType.value = type;
    if (type === 'emporter') {
        nextTick(() => {
            clientPhoneInputRef.value?.focus();
        });
    } else {
        clientPhone.value = '';
    }
};

const printReceipt = () => {
    if (!orderDetails.value) {
        showError('Order details are not available for printing');
        return;
    }
    if (isPrinting.value) return;
    isPrinting.value = true;
    setTimeout(() => {
        isPrinting.value = false;
    }, 600);

    const discountPlatform = canziDiscount.value
        ? 'Canzi'
        : glovoDiscount.value
          ? 'Glovo'
          : ohayDiscount.value
            ? 'Ohay'
            : null;

    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');
    const formattedDate = `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;

    axios
        .post('/customer-order/direct-print', {
            items: orderDetails.value.orderItems.map((item) => ({
                name: item.product.affichage_name || item.product.name,
                quantity: item.quantity,
                price: Number(item.price),
            })),
            subtotal: Number(orderDetails.value.total) + Number(orderDetails.value.discount ?? 0),
            discount: Number(orderDetails.value.discount ?? 0),
            total: Number(orderDetails.value.total),
            amount_received: Number(orderDetails.value.mnt_recu),
            change: Number(orderDetails.value.mnt_rendu),
            date: formattedDate,
            discount_platform: discountPlatform,
            client_phone: orderType.value === 'emporter' && clientPhone.value.trim() ? clientPhone.value.trim() : null,
            order_id: orderDetails.value.daily_number ?? currentDailySeq.value,
            order_type: orderType.value,
        })
        .then((printResponse) => {
            if (!printResponse.data.success) {
                showError(printResponse.data.message || 'Direct print failed');
            }
        })
        .catch((error: any) => {
            console.error('Printing error:', error);
            showError(error.response?.data?.message || 'Failed to print receipt');
        });
};

const getProductCategoryId = (product: Product): number | undefined => product.category_id ?? product.category?.id;

const addToCart = (product: Product) => {
    const existingItem = cart.value.find((item: CartItem) => item.product.id === product.id && !item.customizations);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        const catId = getProductCategoryId(product);
        let insertIndex = -1;
        if (catId !== undefined) {
            for (let i = cart.value.length - 1; i >= 0; i--) {
                if (getProductCategoryId(cart.value[i].product) === catId) {
                    insertIndex = i + 1;
                    break;
                }
            }
        }
        if (insertIndex !== -1) {
            cart.value.splice(insertIndex, 0, { product, quantity: 1 });
        } else {
            cart.value.push({ product, quantity: 1 });
        }
    }
    animateProduct(product.id);
};

const animateProduct = (productId: number) => {
    const productElement = document.querySelector(`[data-product-id="${productId}"]`);
    if (productElement) {
        productElement.classList.add('animate-add');
        setTimeout(() => productElement.classList.remove('animate-add'), 350);
    }
};

const openCustomizeItem = (item: CartItem) => {
    customizingItem.value = item;
    showCustomizeModal.value = true;
};

const openCashShift = async () => {
    shiftError.value = '';
    const raw = String(shiftFloatInput.value ?? '').trim();
    const amount = Number(raw);
    if (raw === '' || Number.isNaN(amount) || amount < 0) {
        shiftError.value = 'Veuillez saisir un fond de caisse valide (0 ou plus).';
        return;
    }

    shiftBusy.value = true;
    try {
        const res = await axios.post('/pos/shifts/open', { opening_float: amount });
        if (res.data?.success) {
            openCashSession.value = res.data.session;
            shiftFloatInput.value = '';
            shiftError.value = '';
            showShiftModal.value = false;
        } else {
            shiftError.value = res.data?.message || 'Erreur ouverture de caisse';
        }
    } catch (e: any) {
        shiftError.value = e.response?.data?.message || 'Erreur ouverture de caisse';
    } finally {
        shiftBusy.value = false;
    }
};

const closeCashShift = async () => {
    shiftBusy.value = true;
    try {
        const res = await axios.post('/pos/shifts/close', { closing_cash_counted: shiftClosingCounted.value });
        if (res.data?.success) {
            closedSessionId.value = res.data.session?.id ?? null;
            openCashSession.value = null;
            endOfServiceReports.value = res.data.reports;
            endOfServicePrintResult.value = res.data.print_result ?? null;
            if (res.data.print_result?.sales_status === 'failed' || res.data.print_result?.complimentary_status === 'failed') {
                showError('Session clôturée, mais un ticket de fin de service n\'a pas pu être imprimé.');
            }
        }
    } catch (e: any) {
        showError(e.response?.data?.message || 'Erreur clôture de caisse');
    } finally {
        shiftBusy.value = false;
    }
};

const printClosedShiftReports = async (reportType: 'sales' | 'complimentary' | 'both') => {
    if (!closedSessionId.value || printingReportBusy.value) return;
    printingReportBusy.value = true;
    try {
        const res = await axios.post(`/pos/shifts/${closedSessionId.value}/print-reports`, { report_type: reportType });
        if (res.data?.success && res.data.print_result) {
            endOfServicePrintResult.value = {
                ...(endOfServicePrintResult.value ?? {}),
                ...Object.fromEntries(
                    Object.entries(res.data.print_result).filter(([, v]) => v !== null),
                ),
            };
        }
    } catch (e: any) {
        showError(e.response?.data?.message || 'Erreur impression rapport');
    } finally {
        printingReportBusy.value = false;
    }
};

const finishShiftClosureAndLogout = async () => {
    shiftBusy.value = true;
    try {
        await axios.post('/pos/logout');
    } catch {
        // Proceed to reset frontend POS state and return to register selection
    } finally {
        openCashSession.value = null;
        activeCashRegister.value = null;
        cart.value = [];
        amountReceived.value = 0;
        endOfServiceReports.value = null;
        endOfServicePrintResult.value = null;
        closedSessionId.value = null;
        showShiftModal.value = false;
        selectedRegister.value = null;
        selectedEmployee.value = null;
        shiftBusy.value = false;
        router.visit('/customer-order');
    }
};

const canReprintCustomerOrder = (ord: any) => {
    if (activeUser.value?.role === 'admin') return true;
    return Boolean(openCashSession.value && ord.cash_session_id === openCashSession.value.id);
};

const reprintOrderTicket = async (orderId: number, ticketType: 'customer' | 'kitchen') => {
    try {
        const res = await axios.post(`/customer-order/${orderId}/reprint`, { ticket_type: ticketType });
        if (res.data?.success) {
            showRecentOrdersModal.value = false;
        } else {
            showError(res.data?.message || 'Échec réimpression');
        }
    } catch (e: any) {
        showError(e.response?.data?.message || 'Réimpression non autorisée');
    }
};

const applyItemCustomization = (payload: {
    removed_ingredient_ids: number[];
    remove_all_sauces: boolean;
    selected_sauce_ids: number[];
    extra_cheddar: boolean;
    supplement_product_ids: number[];
    extra_price: number;
    summary: string;
}) => {
    if (!customizingItem.value) return;
    customizingItem.value.customizations = {
        removed_ingredient_ids: payload.removed_ingredient_ids,
        remove_all_sauces: payload.remove_all_sauces,
        selected_sauce_ids: payload.selected_sauce_ids,
        extra_cheddar: payload.extra_cheddar,
        supplement_product_ids: payload.supplement_product_ids,
    };
    customizingItem.value.extra_price = payload.extra_price;
    customizingItem.value.summary = payload.summary;
    showCustomizeModal.value = false;
    customizingItem.value = null;
};

const incrementQuantity = (item: CartItem) => {
    item.quantity++;
};

const decrementQuantity = (item: CartItem) => {
    if (item.quantity > 1) {
        item.quantity--;
    } else {
        cart.value = cart.value.filter((cartItem: CartItem) => cartItem !== item);
    }
};

const formatPrice = (price: number | undefined) => {
    if (price === undefined) return 'MAD 0.00';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'MAD',
    }).format(price);
};

const generateClientRequestId = (): string => {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID();
    }
    return `req_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
};

const getPcLocalDateTimeString = (): string => {
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
};

const submitOrder = async () => {
    if (!canSubmitOrder.value || processing.value) return;

    if (!pendingClientRequestId.value) {
        pendingClientRequestId.value = generateClientRequestId();
    }

    const discount = discountAmount.value;
    const discountType = activeDiscountType.value;
    const payload = {
        items: cart.value.map((item: CartItem) => ({
            product_id: item.product.id,
            quantity: item.quantity,
            customizations: item.customizations ?? null,
        })),
        discount: discount,
        discount_type: discountType,
        mnt_recu: amountReceived.value,
        save_order: saveOrder.value,
        editing_order_id: editingOrderId.value,
        client_request_id: pendingClientRequestId.value,
        client_local_datetime: getPcLocalDateTimeString(),
    };

    try {
        processing.value = true;
        const response = await axios.post('/customer-order', payload, { timeout: 25000 });

        if (response.data.success) {
            if (typeof response.data.daily_number === 'number') {
                currentDailySeq.value = response.data.daily_number;
            }
            orderDetails.value = {
                ...response.data.order,
                daily_number: response.data.daily_number ?? currentDailySeq.value,
            };
            lastPrintResult.value = response.data.print_result ?? null;
            if (lastPrintResult.value?.kitchen_status === 'failed') {
                showError('Ticket client envoyé, mais échec impression Bon de Cuisine (vérifiez l\'imprimante).');
            } else if (lastPrintResult.value?.customer_status === 'failed') {
                showError('Commande enregistrée, mais échec impression Ticket Client.');
            }
            pendingClientRequestId.value = null;
            showSuccessModal.value = true;
        } else {
            throw new Error(response.data.message || 'Order could not be completed');
        }
    } catch (error: any) {
        console.error('Order submission error:', error);
        if (error.response?.data?.code === 'CASH_SESSION_REQUIRED') {
            openCashSession.value = null;
            showShiftModal.value = true;
        }
        const msg =
            error.code === 'ECONNABORTED'
                ? 'Délai réseau dépassé. Vous pouvez réessayer sans risque de doublon.'
                : error.response?.data?.message || error.message || "Erreur lors de l'enregistrement de la commande.";
        showError(msg);
    } finally {
        processing.value = false;
    }
};

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    lastPrintResult.value = null;
    cart.value = [];
    amountReceived.value = 0;
    orderDetails.value = null;
    canziDiscount.value = false;
    glovoDiscount.value = false;
    ohayDiscount.value = false;
    customDiscount.value = false;
    saveOrder.value = true;
    orderType.value = 'sur_place';
    clientPhone.value = '';
    editingOrderId.value = null;
    pendingClientRequestId.value = null;
};

const getProductQuantity = (productId: number) => {
    const item = cart.value.find((item) => item.product.id === productId);
    return item ? item.quantity : 0;
};

const incrementProductQuantity = (product: Product) => {
    addToCart(product);
};

const decrementProductQuantity = (product: Product) => {
    const existingItemIndex = cart.value.findIndex((item) => item.product.id === product.id);
    if (existingItemIndex !== -1) {
        if (cart.value[existingItemIndex].quantity > 1) {
            cart.value[existingItemIndex].quantity--;
        } else {
            cart.value.splice(existingItemIndex, 1);
        }
    }
};

const removeFromCart = (product: Product) => {
    cart.value = cart.value.filter((item) => item.product.id !== product.id);
};

const clearCart = () => {
    cart.value = [];
    editingOrderId.value = null;
};

const saveHeldOrdersToStorage = () => {
    localStorage.setItem(HELD_ORDERS_KEY, JSON.stringify(heldOrders.value));
};

const holdCurrentOrder = () => {
    if (cart.value.length === 0) return;
    const now = new Date();
    const timeStr = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    const label = clientPhone.value.trim() ? `${timeStr} • ${clientPhone.value.trim()}` : `Attente ${timeStr}`;

    heldOrders.value.unshift({
        id: `held_${Date.now()}`,
        label,
        cart: JSON.parse(JSON.stringify(cart.value)),
        total: total.value,
        orderType: orderType.value,
        clientPhone: clientPhone.value,
    });
    saveHeldOrdersToStorage();

    cart.value = [];
    amountReceived.value = 0;
    orderType.value = 'sur_place';
    clientPhone.value = '';
    editingOrderId.value = null;
};

const resumeHeldOrder = (id: string) => {
    const idx = heldOrders.value.findIndex((h) => h.id === id);
    if (idx === -1) return;
    const held = heldOrders.value[idx];
    cart.value = held.cart;
    orderType.value = held.orderType;
    clientPhone.value = held.clientPhone;
    heldOrders.value.splice(idx, 1);
    saveHeldOrdersToStorage();
    showHeldOrdersModal.value = false;
};

const deleteHeldOrder = (id: string) => {
    heldOrders.value = heldOrders.value.filter((h) => h.id !== id);
    saveHeldOrdersToStorage();
};

const openRecentOrdersModal = async () => {
    showRecentOrdersModal.value = true;
    loadingRecentOrders.value = true;
    try {
        const res = await axios.get('/customer-order/recent');
        recentOrders.value = res.data.orders || [];
    } catch (err) {
        console.error('Failed to load recent orders:', err);
        showError('Impossible de charger les commandes récentes');
    } finally {
        loadingRecentOrders.value = false;
    }
};

const cancelEditingOrder = () => {
    editingOrderId.value = null;
    cart.value = [];
    amountReceived.value = 0;
};

const syncAmountFromNumpad = () => {
    const parsed = parseFloat(numpadInput.value);
    amountReceived.value = Number.isNaN(parsed) ? 0 : parsed;
};

const openNumpadSheet = () => {
    numpadInput.value = amountReceived.value > 0 ? String(amountReceived.value) : '';
    showNumpadSheet.value = true;
};

const closeNumpadSheet = () => {
    showNumpadSheet.value = false;
};

const pressNumpadKey = (key: string) => {
    if (key === '.') {
        if (numpadInput.value.includes('.')) return;
        numpadInput.value = numpadInput.value === '' ? '0.' : `${numpadInput.value}.`;
    } else {
        if (numpadInput.value === '0') {
            numpadInput.value = key;
        } else {
            numpadInput.value += key;
        }
    }
    syncAmountFromNumpad();
};

const backspaceNumpad = () => {
    numpadInput.value = numpadInput.value.slice(0, -1);
    syncAmountFromNumpad();
};

const clearNumpad = () => {
    numpadInput.value = '';
    amountReceived.value = 0;
};

const setQuickNumpadAmount = (amount: number) => {
    numpadInput.value = String(amount);
    amountReceived.value = amount;
};

const handleNumpadKeydown = (event: KeyboardEvent) => {
    if (!showNumpadSheet.value) return;
    if (event.key >= '0' && event.key <= '9') {
        event.preventDefault();
        pressNumpadKey(event.key);
    } else if (event.key === '.' || event.key === ',') {
        event.preventDefault();
        pressNumpadKey('.');
    } else if (event.key === 'Backspace') {
        event.preventDefault();
        backspaceNumpad();
    } else if (event.key === 'Escape' || event.key === 'Enter') {
        event.preventDefault();
        closeNumpadSheet();
    }
};

const toggleFullscreen = async () => {
    try {
        if (!document.fullscreenElement) {
            await document.documentElement.requestFullscreen();
        } else {
            await document.exitFullscreen();
        }
    } catch (error) {
        console.error('Fullscreen toggle error:', error);
    }
};

const openPinModal = (action: 'open_drawer' | 'save_order' | 'reset_counter' | 'recent_orders') => {
    pinAction.value = action;
    caissePinInput.value = '';
    caissePinError.value = '';
    showCaissePinModal.value = true;
};

const closeCaissePinModal = () => {
    showCaissePinModal.value = false;
    caissePinInput.value = '';
    caissePinError.value = '';
};

const submitCaissePin = (pin: string) => {
    const endpoint =
        pinAction.value === 'save_order' || pinAction.value === 'recent_orders'
            ? '/customer-order/verify-pin'
            : pinAction.value === 'reset_counter'
              ? '/customer-order/reset-daily-counter'
              : '/customer-order/open-drawer';

    axios
        .post(endpoint, { pin, action: pinAction.value })
        .then((response) => {
            if (response.data.success) {
                const completedAction = pinAction.value;
                if (completedAction === 'save_order') {
                    saveOrder.value = !saveOrder.value;
                } else if (completedAction === 'reset_counter') {
                    currentDailySeq.value = 0;
                }
                closeCaissePinModal();
                if (completedAction === 'recent_orders') {
                    openRecentOrdersModal();
                }
            } else {
                caissePinError.value = response.data.message || 'Code PIN incorrect';
                caissePinInput.value = '';
            }
        })
        .catch((error: any) => {
            caissePinError.value = error.response?.data?.message || 'Code PIN incorrect';
            caissePinInput.value = '';
        });
};

const pressCaissePinKey = (key: string) => {
    if (caissePinInput.value.length >= 6) return;
    caissePinError.value = '';
    caissePinInput.value += key;
    if (caissePinInput.value.length === 6) {
        submitCaissePin(caissePinInput.value);
    }
};

const openEmployeeLoginModal = () => {
    selectedRegister.value = null;
    selectedEmployee.value = null;
    employeePinInput.value = '';
    employeePinError.value = '';
    showEmployeeLoginModal.value = true;
};

const closeEmployeeLoginModal = () => {
    if (mustLoginBeforePos.value) return;
    showEmployeeLoginModal.value = false;
    selectedRegister.value = null;
    selectedEmployee.value = null;
    employeePinInput.value = '';
    employeePinError.value = '';
};

const selectRegisterForLogin = (reg: CashRegisterItem) => {
    selectedRegister.value = reg;
    selectedEmployee.value = null;
    employeePinInput.value = '';
    employeePinError.value = '';
};

const selectEmployeeForLogin = (emp: PosEmployee) => {
    selectedRegister.value = null;
    selectedEmployee.value = emp;
    employeePinInput.value = '';
    employeePinError.value = '';
};

const submitEmployeePinLogin = (pin: string) => {
    if (!selectedRegister.value && !selectedEmployee.value) return;
    const payload = selectedRegister.value
        ? { cash_register_id: selectedRegister.value.id, pin }
        : { user_id: selectedEmployee.value!.id, pin };

    axios
        .post('/pos/login-pin', payload)
        .then((res) => {
            if (res.data.success) {
                if (res.data.locale) {
                    locale.value = res.data.locale === 'en' ? 'en' : 'fr';
                }
                showEmployeeLoginModal.value = false;
                selectedRegister.value = null;
                selectedEmployee.value = null;
                employeePinInput.value = '';
                endOfServiceReports.value = null;
                shiftError.value = '';
                router.reload({ only: ['auth', 'locale', 'openCashSession', 'activeCashRegister'] });
            } else {
                employeePinError.value = res.data.message || t('auth.invalidPin');
                employeePinInput.value = '';
            }
        })
        .catch((err: any) => {
            employeePinError.value = err.response?.data?.message || t('auth.invalidPin');
            employeePinInput.value = '';
        });
};

const pressEmployeePinKey = (key: string) => {
    if (employeePinInput.value.length >= 6) return;
    employeePinError.value = '';
    employeePinInput.value += key;
    if (employeePinInput.value.length === 6) {
        submitEmployeePinLogin(employeePinInput.value);
    }
};

const handleGlobalKeydown = (event: KeyboardEvent) => {
    if (showEmployeeLoginModal.value && (selectedRegister.value || selectedEmployee.value)) {
        if (event.key >= '0' && event.key <= '9') {
            event.preventDefault();
            pressEmployeePinKey(event.key);
        } else if (event.key === 'Backspace') {
            event.preventDefault();
            employeePinInput.value = employeePinInput.value.slice(0, -1);
        } else if (event.key === 'Escape' && !mustLoginBeforePos.value) {
            event.preventDefault();
            closeEmployeeLoginModal();
        }
        return;
    }

    if (showCaissePinModal.value) {
        if (event.key >= '0' && event.key <= '9') {
            event.preventDefault();
            pressCaissePinKey(event.key);
        } else if (event.key === 'Backspace') {
            event.preventDefault();
            caissePinInput.value = caissePinInput.value.slice(0, -1);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closeCaissePinModal();
        }
        return;
    }

    handleNumpadKeydown(event);
};

const handleFullscreenChange = () => {
    isFullscreen.value = Boolean(document.fullscreenElement);
};

onMounted(() => {
    isFullscreen.value = Boolean(document.fullscreenElement);
    window.addEventListener('keydown', handleGlobalKeydown);
    document.addEventListener('fullscreenchange', handleFullscreenChange);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleGlobalKeydown);
    document.removeEventListener('fullscreenchange', handleFullscreenChange);
});
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}

.animate-add {
    animation: scale-up 0.35s ease-in-out;
}

@keyframes scale-up {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.04);
    }
    100% {
        transform: scale(1);
    }
}

.bottom-sheet-enter-active,
.bottom-sheet-leave-active {
    transition: opacity 0.25s ease;
}

.bottom-sheet-enter-active .sheet-panel,
.bottom-sheet-leave-active .sheet-panel {
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1);
}

.bottom-sheet-enter-from,
.bottom-sheet-leave-to {
    opacity: 0;
}

.bottom-sheet-enter-from .sheet-panel,
.bottom-sheet-leave-to .sheet-panel {
    transform: translateY(100%);
}
</style>
