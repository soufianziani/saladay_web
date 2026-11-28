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
                                    <span class="text-sm font-bold text-gray-800">Categories</span>
                                </div>
                                <button
                                    type="button"
                                    @click="viewAllProducts"
                                    class="rounded-xl border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-semibold text-gray-700 transition-colors hover:border-green-300 hover:bg-green-50 hover:text-green-700"
                                >
                                    View All Products
                                </button>
                            </div>

                            <!-- When browsing products: Horizontal Category Strip -->
                            <div v-else class="relative flex min-w-0 flex-1 items-center">
                                <button
                                    type="button"
                                    @click="scrollCategories(-280)"
                                    class="mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition-colors hover:bg-gray-200"
                                >
                                    <ChevronLeft class="h-4 w-4" />
                                </button>

                                <div ref="categoriesScrollRef" class="no-scrollbar flex flex-1 space-x-2.5 overflow-x-auto scroll-smooth py-0.5">
                                    <!-- Back to Categories Home -->
                                    <button
                                        type="button"
                                        @click="goToCategoriesHome"
                                        class="flex h-24 w-20 shrink-0 flex-col items-center justify-center rounded-2xl border border-gray-200 bg-gray-50 p-2 text-gray-700 transition-all hover:border-green-300 hover:bg-green-50 hover:text-green-700"
                                    >
                                        <LayoutGrid class="mb-1 h-5 w-5" />
                                        <span class="text-center text-xs font-bold">Categories</span>
                                    </button>

                                    <!-- All Products Card -->
                                    <button
                                        type="button"
                                        @click="viewAllProducts"
                                        :class="[
                                            'flex h-24 w-20 shrink-0 items-center justify-center rounded-2xl border p-2 transition-all',
                                            selectedCategory === null && showAllProducts
                                                ? 'border-green-600 bg-green-600 text-white shadow-sm'
                                                : 'border-gray-100 bg-white text-gray-800 hover:border-gray-200 hover:bg-gray-50',
                                        ]"
                                    >
                                        <span class="text-center text-sm font-bold">All</span>
                                    </button>

                                    <!-- Category Cards -->
                                    <button
                                        v-for="category in categories"
                                        :key="category.id"
                                        type="button"
                                        @click="selectCategory(category.id)"
                                        :class="[
                                            'flex h-24 w-24 shrink-0 flex-col items-center justify-between rounded-2xl border p-1.5 transition-all',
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
                                                class="h-full w-full object-contain"
                                            />
                                            <UtensilsCrossed v-else class="h-6 w-6 text-gray-400" />
                                        </div>
                                        <span class="w-full truncate text-center text-xs font-semibold">{{ category.name }}</span>
                                    </button>
                                </div>

                                <button
                                    type="button"
                                    @click="scrollCategories(280)"
                                    class="ml-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-600 transition-colors hover:bg-gray-200"
                                >
                                    <ChevronRight class="h-4 w-4" />
                                </button>
                            </div>

                            <!-- Search + View Toggle -->
                            <div class="flex shrink-0 items-center space-x-2 xl:border-l xl:border-gray-100 xl:pl-3">
                                <div class="relative flex-1 xl:w-56">
                                    <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                    <input
                                        v-model="searchQuery"
                                        type="text"
                                        placeholder="Search product..."
                                        class="w-full rounded-xl border border-gray-200 bg-gray-50/70 py-2 pr-8 pl-9 text-sm text-gray-900 placeholder-gray-400 focus:border-green-500 focus:bg-white focus:ring-2 focus:ring-green-500/20 focus:outline-none"
                                    />
                                    <button
                                        v-if="searchQuery"
                                        type="button"
                                        @click="searchQuery = ''"
                                        class="absolute top-1/2 right-2.5 -translate-y-1/2 text-gray-400 hover:text-gray-600"
                                    >
                                        <X class="h-3.5 w-3.5" />
                                    </button>
                                </div>

                                <template v-if="!showCategoriesHome">
                                    <button
                                        type="button"
                                        @click="viewMode = 'grid'"
                                        :class="[
                                            'flex h-9 w-9 items-center justify-center rounded-xl border transition-colors',
                                            viewMode === 'grid'
                                                ? 'border-green-600 bg-green-600 text-white'
                                                : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50',
                                        ]"
                                        title="Grid view"
                                    >
                                        <LayoutGrid class="h-4 w-4" />
                                    </button>
                                    <button
                                        type="button"
                                        @click="viewMode = 'list'"
                                        :class="[
                                            'flex h-9 w-9 items-center justify-center rounded-xl border transition-colors',
                                            viewMode === 'list'
                                                ? 'border-green-600 bg-green-600 text-white'
                                                : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50',
                                        ]"
                                        title="List view"
                                    >
                                        <List class="h-4 w-4" />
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
                                <h1 class="text-xl font-extrabold tracking-tight text-gray-900">Select a Category</h1>
                                <p class="mt-0.5 text-xs text-gray-500">Choose a category below to browse products</p>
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
                                            {{ category.products?.length ?? 0 }} items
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
                            @click="toggleSaveOrder"
                            class="flex min-w-0 flex-1 cursor-pointer items-center justify-between rounded-2xl border border-gray-100 bg-white px-3.5 py-2.5 shadow-xs transition-colors hover:bg-gray-50/70"
                        >
                            <div class="flex min-w-0 items-center space-x-2.5">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-green-100 text-green-600">
                                    <Database class="h-4 w-4" />
                                </div>
                                <div class="min-w-0">
                                    <div class="truncate text-xs font-semibold text-gray-900">Save Order to Database</div>
                                    <div class="truncate text-[11px] text-gray-500">Save orders or print receipts only</div>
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

                        <!-- Fullscreen Toggle Button (Icon Only) -->
                        <button
                            type="button"
                            @click="toggleFullscreen"
                            :title="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"
                            :aria-label="isFullscreen ? 'Exit Fullscreen' : 'Fullscreen'"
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
                                <h2 class="text-sm font-bold text-gray-900">Current Order</h2>
                                <span
                                    v-if="totalCartItems > 0"
                                    class="rounded-full bg-green-600 px-2 py-0.5 text-[11px] font-bold text-white"
                                >
                                    {{ totalCartItems }}
                                </span>
                            </div>
                            <button
                                v-if="cart.length > 0"
                                type="button"
                                @click="clearCart"
                                class="flex items-center space-x-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-red-500 transition-colors hover:bg-red-50"
                                title="Clear cart"
                            >
                                <Trash2 class="h-3.5 w-3.5" />
                                <span>Clear</span>
                            </button>
                        </div>

                        <!-- Expanded Cart Items List (Scrollable) -->
                        <div class="min-h-0 flex-1 overflow-y-auto px-3.5 py-2">
                            <div v-if="cart.length === 0" class="flex h-full min-h-[90px] flex-col items-center justify-center py-4 text-center">
                                <div class="mb-1.5 flex h-10 w-10 items-center justify-center rounded-full bg-gray-50 text-gray-300">
                                    <ShoppingCart class="h-5 w-5" />
                                </div>
                                <p class="text-xs font-medium text-gray-500">Your order is empty</p>
                                <p class="text-[11px] text-gray-400">Tap products on the left to add</p>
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
                                                {{ formatPrice(item.product.price) }} × {{ item.quantity }}
                                            </p>
                                        </div>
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
                                            {{ formatPrice(item.product.price * item.quantity) }}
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
                                            'flex flex-col items-center justify-center rounded-xl border px-1.5 py-1.5 transition-all',
                                            customDiscount
                                                ? 'border-green-300 bg-green-50 text-green-700 shadow-xs'
                                                : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50',
                                        ]"
                                    >
                                        <div class="flex items-center space-x-1">
                                            <Tag class="h-3 w-3" />
                                            <span class="text-[11px] font-bold">Custom</span>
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
                                        {{ canziDiscount ? 'Canzi' : glovoDiscount ? 'Glovo' : ohayDiscount ? 'Ohay' : 'Custom' }} Discount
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
                                        <span>Subtotal</span>
                                        <span class="font-medium">{{ formatPrice(subtotal) }}</span>
                                    </div>
                                    <div class="flex justify-between text-green-600">
                                        <span>Discount</span>
                                        <span class="font-semibold">-{{ formatPrice(discountAmount) }}</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold tracking-wide text-gray-600 uppercase">Total</span>
                                    <span class="text-lg font-extrabold text-green-600">{{ formatPrice(total) }}</span>
                                </div>
                            </div>

                            <!-- Amount Received Trigger (Opens Number Keyboard Bottom Sheet) -->
                            <div>
                                <div class="mb-1 flex items-center justify-between">
                                    <label class="text-xs font-semibold text-gray-700">Amount Received</label>
                                    <button
                                        v-if="amountReceived > 0"
                                        type="button"
                                        @click="amountReceived = 0"
                                        class="text-[11px] font-semibold text-gray-400 hover:text-red-500"
                                    >
                                        Reset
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
                                        <span>Keyboard</span>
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
                                        Exact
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
                                    {{ change >= 0 ? 'Change to return' : 'Remaining needed' }}
                                </span>
                                <span class="font-extrabold">
                                    {{ formatPrice(Math.abs(change)) }}
                                </span>
                            </div>

                            <!-- Complete Order Button -->
                            <button
                                type="button"
                                @click="showConfirmModal = true"
                                :disabled="!canSubmitOrder"
                                :class="[
                                    'flex w-full items-center justify-center rounded-xl px-4 py-3 text-sm font-bold text-white transition-colors focus:ring-2 focus:ring-green-500 focus:ring-offset-2 focus:outline-none',
                                    canSubmitOrder
                                        ? 'bg-green-600 shadow-sm hover:bg-green-700'
                                        : 'cursor-not-allowed bg-gray-300',
                                ]"
                            >
                                <CheckCircle2 class="mr-2 h-4 w-4" />
                                Complete Order
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>

        <!-- Confirm Modal -->
        <div v-if="showConfirmModal" class="fixed inset-0 z-50 transition-opacity duration-300 ease-out">
            <div class="absolute inset-0 bg-black/30 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
                    <div class="relative p-6 sm:p-8">
                        <button @click="showConfirmModal = false" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                            <X class="h-5 w-5" />
                        </button>
                        <h3 class="mb-5 text-xl font-semibold text-gray-900">Confirm Order</h3>
                        <div class="space-y-4">
                            <div class="border-b border-gray-100 pb-4">
                                <h4 class="mb-2.5 text-sm font-medium text-gray-600">Order Items</h4>
                                <div class="max-h-64 overflow-y-auto">
                                    <div v-for="item in cart" :key="item.product.id" class="mb-2 flex justify-between rounded-lg p-2 hover:bg-gray-50">
                                        <div class="text-sm text-gray-700">
                                            <div class="font-medium">{{ item.product.name }}</div>
                                            <div class="text-xs text-gray-500">{{ item.quantity }} x {{ formatPrice(item.product.price) }}</div>
                                        </div>
                                        <span class="text-sm font-semibold">{{ formatPrice(item.product.price * item.quantity) }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="rounded-xl bg-gray-50 p-3 space-y-1.5">
                                <div class="flex justify-between text-sm text-gray-700">
                                    <span>Subtotal</span>
                                    <span class="font-medium">{{ formatPrice(subtotal) }}</span>
                                </div>
                                <div v-if="discountAmount > 0" class="flex justify-between text-sm text-green-600">
                                    <span>Discount</span>
                                    <span class="font-medium">-{{ formatPrice(discountAmount) }}</span>
                                </div>
                                <div class="flex justify-between text-sm font-bold text-gray-900">
                                    <span>Total</span>
                                    <span>{{ formatPrice(total) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4">
                            <button
                                type="button"
                                @click="openCashDrawer"
                                :disabled="openingDrawer || processing"
                                class="flex w-full items-center justify-center rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-sm font-semibold text-amber-800 transition-colors hover:bg-amber-100 disabled:opacity-50"
                            >
                                <LoaderCircle v-if="openingDrawer" class="mr-2 h-4 w-4 animate-spin" />
                                <Banknote v-else class="mr-2 h-4 w-4" />
                                Open Caisse
                            </button>
                        </div>
                        <div class="mt-3 flex gap-3">
                            <button
                                @click="submitOrder"
                                class="flex-1 rounded-xl bg-green-600 px-6 py-3 font-medium text-white shadow-sm hover:bg-green-700 disabled:opacity-50"
                                :disabled="processing"
                            >
                                <span class="flex items-center justify-center">
                                    <LoaderCircle v-if="processing" class="mr-2 -ml-1 h-4 w-4 animate-spin text-white" />
                                    {{ processing ? 'Processing...' : 'Confirm' }}
                                </span>
                            </button>
                            <button
                                @click="showConfirmModal = false"
                                class="flex-1 rounded-xl border border-gray-200 bg-white px-6 py-3 font-medium text-gray-700 hover:bg-gray-50"
                                :disabled="processing"
                            >
                                Cancel
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success Modal -->
        <div v-if="showSuccessModal" class="fixed inset-0 z-50 transition-opacity duration-300 ease-out">
            <div class="absolute inset-0 bg-black/30 backdrop-blur-sm"></div>
            <div class="fixed inset-0 flex items-center justify-center p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl">
                    <div class="relative p-6 sm:p-8">
                        <button @click="closeSuccessModal" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600">
                            <X class="h-5 w-5" />
                        </button>
                        <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-full bg-green-100">
                            <Check class="h-6 w-6 text-green-600" />
                        </div>
                        <h3 class="mb-4 text-center text-lg font-semibold text-gray-900">Order Complete!</h3>
                        <div class="mb-4 max-h-48 overflow-y-auto border-b border-gray-100 pb-4">
                            <div v-for="item in orderDetails?.orderItems" :key="item.id" class="mb-1.5 flex justify-between text-sm">
                                <span class="text-gray-700">{{ item.product.affichage_name || item.product.name }} × {{ item.quantity }}</span>
                                <span class="font-medium">{{ formatPrice(item.price) }}</span>
                            </div>
                        </div>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between rounded-lg bg-green-50 p-2.5 font-semibold text-gray-900">
                                <span>Total</span>
                                <span>{{ formatPrice(orderDetails?.total) }}</span>
                            </div>
                            <div v-if="(orderDetails?.discount ?? 0) > 0" class="flex justify-between text-green-600">
                                <span>Discount Applied</span>
                                <span class="font-medium">-{{ formatPrice(orderDetails?.discount) }}</span>
                            </div>
                            <div class="flex justify-between text-gray-600">
                                <span>Amount Received</span>
                                <span class="font-medium text-gray-900">{{ formatPrice(orderDetails?.mnt_recu) }}</span>
                            </div>
                            <div class="flex justify-between text-green-600">
                                <span>Change</span>
                                <span class="font-medium">{{ formatPrice(orderDetails?.mnt_rendu) }}</span>
                            </div>
                        </div>
                        <button
                            @click="printReceipt"
                            class="mt-6 mb-3 flex w-full items-center justify-center rounded-xl bg-blue-600 px-6 py-3 font-medium text-white shadow-sm hover:bg-blue-700"
                        >
                            <Printer class="mr-2 h-5 w-5" />
                            Print Receipt
                        </button>
                        <button
                            @click="closeSuccessModal"
                            class="w-full rounded-xl bg-green-600 px-6 py-3 font-medium text-white shadow-sm hover:bg-green-700"
                        >
                            New Order
                        </button>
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
                            Clear
                        </button>
                        <button
                            type="button"
                            @click="closeNumpadSheet"
                            class="col-span-2 rounded-2xl bg-green-600 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-green-700"
                        >
                            Done
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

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
import PosLayout from '@/layouts/PosLayout.vue';
import axios from 'axios';
import {
    AlertCircle,
    Banknote,
    Calculator,
    Check,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Database,
    Delete,
    Image,
    LayoutGrid,
    List,
    LoaderCircle,
    Maximize2,
    Minimize2,
    Minus,
    Plus,
    Printer,
    Search,
    ShoppingCart,
    Tag,
    Trash2,
    UtensilsCrossed,
    X,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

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
    category?: Category;
}

interface CartItem {
    product: Product;
    quantity: number;
}

interface OrderDetails {
    id: number;
    total: number;
    mnt_recu: number;
    mnt_rendu: number;
    discount: number;
    discount_type?: string;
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

const props = defineProps<{
    categories: Category[];
}>();

const selectedCategory = ref<number | null>(null);
const showAllProducts = ref<boolean>(false);
const searchQuery = ref<string>('');
const viewMode = ref<'grid' | 'list'>('grid');
const categoriesScrollRef = ref<HTMLElement | null>(null);
const cart = ref<CartItem[]>([]);
const amountReceived = ref<number>(0);
const showSuccessModal = ref<boolean>(false);
const showConfirmModal = ref<boolean>(false);
const showCartModal = ref<boolean>(false);
const showNumpadSheet = ref<boolean>(false);
const numpadInput = ref<string>('');
const isFullscreen = ref<boolean>(false);
const openingDrawer = ref<boolean>(false);
const orderDetails = ref<OrderDetails | null>(null);
const processing = ref<boolean>(false);
const errorMessage = ref<string>('');
const canziDiscount = ref<boolean>(false);
const glovoDiscount = ref<boolean>(false);
const ohayDiscount = ref<boolean>(false);
const saveOrder = ref<boolean>(true);

const scrollCategories = (offset: number) => {
    categoriesScrollRef.value?.scrollBy({ left: offset, behavior: 'smooth' });
};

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
    return cart.value.reduce((sum: number, item: CartItem) => sum + item.product.price * item.quantity, 0);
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

const canSubmitOrder = computed(() => cart.value.length > 0 && amountReceived.value >= total.value);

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

const toggleSaveOrder = () => {
    saveOrder.value = !saveOrder.value;
};

const printReceipt = async () => {
    if (!orderDetails.value) {
        showError('Order details are not available for printing');
        return;
    }

    try {
        let response;

        if (orderDetails.value.id.toString().startsWith('TEMP_')) {
            response = await axios.post('/customer-order/temporary-receipt', {
                order_data: {
                    items: orderDetails.value.orderItems.map((item) => ({
                        product: item.product,
                        quantity: item.quantity,
                        price: item.price,
                        subtotal: item.subtotal,
                    })),
                    total: orderDetails.value.total,
                    discount: orderDetails.value.discount,
                    mnt_recu: orderDetails.value.mnt_recu,
                    mnt_rendu: orderDetails.value.mnt_rendu,
                },
            });
        } else {
            response = await axios.get(`/customer-order/receipt/${orderDetails.value.id}`);
        }

        if (response.data.success) {
            const receipt = response.data.receipt;
            const discountPlatform = canziDiscount.value
                ? 'Canzi'
                : glovoDiscount.value
                  ? 'Glovo'
                  : ohayDiscount.value
                    ? 'Ohay'
                    : null;

            const formattedDate = `${new Date(receipt.date).toLocaleDateString('fr-FR', { timeZone: 'Africa/Casablanca' })} ${new Date(receipt.date).toLocaleTimeString('fr-FR', { timeZone: 'Africa/Casablanca' })}`;

            const printResponse = await axios.post('/customer-order/direct-print', {
                items: receipt.items,
                subtotal: receipt.subtotal,
                discount: receipt.discount,
                total: receipt.total,
                amount_received: receipt.amount_received,
                change: receipt.change,
                date: formattedDate,
                discount_platform: discountPlatform,
            });

            if (!printResponse.data.success) {
                throw new Error(printResponse.data.message || 'Direct print failed');
            }
        } else {
            throw new Error('Failed to fetch receipt data');
        }
    } catch (error) {
        console.error('Printing error:', error);
        showError('Failed to generate receipt. Please try again.');
    }
};

const addToCart = (product: Product) => {
    const existingItem = cart.value.find((item: CartItem) => item.product.id === product.id);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.value.push({ product, quantity: 1 });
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

const incrementQuantity = (item: CartItem) => {
    item.quantity++;
};

const decrementQuantity = (item: CartItem) => {
    if (item.quantity > 1) {
        item.quantity--;
    } else {
        cart.value = cart.value.filter((cartItem: CartItem) => cartItem.product.id !== item.product.id);
    }
};

const formatPrice = (price: number | undefined) => {
    if (price === undefined) return 'MAD 0.00';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'MAD',
    }).format(price);
};

const submitOrder = async () => {
    if (!canSubmitOrder.value) return;

    try {
        processing.value = true;
        showConfirmModal.value = false;

        const discount = discountAmount.value;
        const discountType = activeDiscountType.value;

        const response = await axios.post('/customer-order', {
            items: cart.value.map((item: CartItem) => ({
                product_id: item.product.id,
                quantity: item.quantity,
            })),
            discount: discount,
            discount_type: discountType,
            mnt_recu: amountReceived.value,
            save_order: saveOrder.value,
        });

        if (response.data.success) {
            orderDetails.value = response.data.order;
            showSuccessModal.value = true;
        } else {
            throw new Error(response.data.message || 'Order could not be completed');
        }
    } catch (error: any) {
        console.error('Order submission error:', error);
        showError(error.response?.data?.message || error.message || 'An error occurred while processing your order');
    } finally {
        processing.value = false;
    }
};

const closeSuccessModal = () => {
    showSuccessModal.value = false;
    cart.value = [];
    amountReceived.value = 0;
    orderDetails.value = null;
    canziDiscount.value = false;
    glovoDiscount.value = false;
    ohayDiscount.value = false;
    customDiscount.value = false;
    saveOrder.value = true;
};

const getProductQuantity = (productId: number) => {
    const item = cart.value.find((item) => item.product.id === productId);
    return item ? item.quantity : 0;
};

const incrementProductQuantity = (product: Product) => {
    const existingItem = cart.value.find((item) => item.product.id === product.id);
    if (existingItem) {
        existingItem.quantity++;
    } else {
        cart.value.push({ product, quantity: 1 });
    }
    animateProduct(product.id);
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

const openCashDrawer = async () => {
    if (openingDrawer.value) return;
    try {
        openingDrawer.value = true;
        const response = await axios.post('/customer-order/open-drawer');
        if (!response.data.success) {
            showError(response.data.message || 'Failed to open cash drawer');
        }
    } catch (error: any) {
        console.error('Open cash drawer error:', error);
        showError(error.response?.data?.message || 'Failed to open cash drawer');
    } finally {
        openingDrawer.value = false;
    }
};

const handleFullscreenChange = () => {
    isFullscreen.value = Boolean(document.fullscreenElement);
};

onMounted(() => {
    isFullscreen.value = Boolean(document.fullscreenElement);
    window.addEventListener('keydown', handleNumpadKeydown);
    document.addEventListener('fullscreenchange', handleFullscreenChange);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleNumpadKeydown);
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
