<x-filament-panels::page>
    <x-filament::section>
        <form wire:submit="calculate">
            {{ $this->form }}

            <div class="mt-4">
                <x-filament::button type="submit">
                    Calculate Metrics
                </x-filament::button>
            </div>
        </form>
    </x-filament::section>

    @if($hasCalculated)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
            <x-filament::section>
                <div class="flex flex-col items-center justify-center p-4">
                    <h2 class="text-xl font-semibold text-gray-500 dark:text-gray-400">Total Stock Cost</h2>
                    <p class="text-4xl font-bold text-red-600 mt-4">{{ number_format($totalStockCost, 2) }} MAD</p>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="flex flex-col items-center justify-center p-4">
                    <h2 class="text-xl font-semibold text-gray-500 dark:text-gray-400">Total Revenue</h2>
                    <p class="text-4xl font-bold text-green-600 mt-4">{{ number_format($totalRevenue, 2) }} MAD</p>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="flex flex-col items-center justify-center p-4">
                    <h2 class="text-xl font-semibold text-gray-500 dark:text-gray-400">Net Profit</h2>
                    <p class="text-4xl font-bold {{ $profit >= 0 ? 'text-blue-600' : 'text-red-500' }} mt-4">{{ number_format($profit, 2) }} MAD</p>
                </div>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
