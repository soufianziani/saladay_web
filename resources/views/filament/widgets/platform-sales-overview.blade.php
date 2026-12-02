<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Ventes et commissions des plateformes</x-slot>

        <label class="inline-flex items-center gap-2 text-sm">
            Mois
            <x-filament::input.wrapper>
                <x-filament::input type="month" wire:model.live="month" />
            </x-filament::input.wrapper>
        </label>

        @foreach ($this->periods() as $period)
            <div class="mt-4 overflow-x-auto">
                <h3 class="mb-2 font-semibold">
                    {{ $period['start']->format('d/m/Y') }} – {{ $period['end']->subDay()->format('d/m/Y') }}
                    · {{ now()->gte($period['end']) ? 'Clôturée' : (now()->lt($period['start']) ? 'À venir' : 'En cours') }}
                </h3>
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="p-2">Plateforme</th>
                            <th class="p-2 text-right">Commandes</th>
                            <th class="p-2 text-right">Total client</th>
                            <th class="p-2 text-right">Commission</th>
                            <th class="p-2 text-right">Net Saladay</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach (\App\Services\PlatformSales::RATES as $name => $rate)
                            @php($amounts = $period['totals'][$name] ?? ['orders_count' => 0, 'gross' => 0, 'commission' => 0, 'net' => 0])
                            <tr class="border-b">
                                <th scope="row" class="p-2 text-left">{{ $name }}</th>
                                <td class="p-2 text-right">{{ $amounts['orders_count'] }}</td>
                                <td class="p-2 text-right">{{ number_format($amounts['gross'], 2, ',', ' ') }} DH</td>
                                <td class="p-2 text-right">{{ number_format($amounts['commission'], 2, ',', ' ') }} DH</td>
                                <td class="p-2 text-right font-semibold">{{ number_format($amounts['net'], 2, ',', ' ') }} DH</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </x-filament::section>
</x-filament-widgets::widget>
