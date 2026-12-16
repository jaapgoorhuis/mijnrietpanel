
<div class="min-h-screen bg-gray-100">
    @if($currentModal === 'first')
        <div id="update-modal" tabindex="-1" class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full flex" aria-modal="true" role="dialog">
            <div class="relative p-4 w-full max-w-lg max-h-full">
                <div class="relative bg-white rounded-lg shadow-sm ">
                    <div class="p-4 md:p-5 text-center">
                        <svg class="mx-auto mb-4 text-gray-400 w-12 h-12 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                        </svg>
                        <h3 class="mb-5 text-lg font-normal text-gray-500 ">
                            order #{{$order->order_id}} bevestigen
                        </h3>

                        <h5 class="text-md font-normal text-gray-500 "> Opmerkingen klant:</h5>
                        @if($order->comment)
                            {!! nl2br(e($order->comment)) !!}
                        @else
                            De klant heeft geen op/aanmerkingen
                       @endif<br/><br/>

                        <h5 class="text-md font-normal text-gray-500 ">
                            Prijs invloed:
                            <div class="tooltip">
                                <div class="tooltip-content">
                                    Beschrijf in eigen woorden de wens van de klant. Doe dit zo kort en duidelijk mogelijk.
                                    Jouw beschrijving komt op de pakketlijst, fabriekslijst en bevestigde order te staan.
                                    De prijs komt bovenop de normale prijs van de order.
                                    Heeft de klant geen opmerking? Laat de regel en prijs dan leeg.
                                </div>
                                <i wire:click.prevent="" class="fa-solid fa-circle-info hover:cursor-pointer" id="tooltip-marge"></i>
                            </div>
                        </h5>

                        @foreach($priceRules as $index => $priceRule)
                            <div class="border border-gray-200 rounded-lg p-3 mb-4">
                                <div class="grid md:grid-cols-2 md:gap-6">
                                    <div class="relative z-0 w-full mb-5 group">
                                        <label class="text-gray-400">Regel:</label>
                                        <input
                                            type="text"
                                            wire:model="priceRules.{{ $index }}.rule"
                                            class="block py-2.5 px-0 w-full text-md text-gray-900 border-0 border-b-2 border-gray-300 appearance-none dark:text-gray-900 dark:border-gray-600 focus:outline-none focus:ring-0 focus:border-b-[#C0A16E]"
                                            placeholder=" "
                                        />
                                        <div class="text-red-500">
                                            @error("priceRules.$index.rule") {{ $message }} @enderror
                                        </div>
                                    </div>

                                    <div class="relative z-0 w-full mb-5 group">
                                        <label class="text-gray-400">Prijs:</label>
                                        <input
                                            type="number"
                                            step=".01"
                                            wire:model="priceRules.{{ $index }}.price"
                                            class="block py-2.5 px-0 w-full text-md text-gray-900 border-0 border-b-2 border-gray-300 appearance-none dark:text-gray-900 dark:border-gray-600 focus:outline-none focus:ring-0 focus:border-b-[#C0A16E]"
                                            placeholder=" "
                                        />
                                        <div class="text-red-500">
                                            @error("priceRules.$index.price") {{ $message }} @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="relative z-0 w-full mb-2 group flex items-center justify-between">
                                    <label class="text-gray-400">
                                        <input
                                            wire:model="priceRules.{{ $index }}.show_orderlist"
                                            type="checkbox"
                                            class="w-4 h-4 border border-default-medium rounded-xs bg-neutral-secondary-medium focus:ring-2 focus:ring-brand-soft"
                                        >
                                        Laat opmerking op de inkooporder zien
                                    </label>

                                    @if($index > 0)
                                        <button
                                            type="button"
                                            wire:click="removePriceRule({{ $index }})"
                                            class="text-red-600 text-sm font-medium"
                                        >
                                            Verwijderen
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        <button
                            type="button"
                            wire:click="addPriceRule"
                            class="mb-5 text-sm text-blue-600 font-medium"
                        >
                            + Extra prijsregel toevoegen
                        </button>

                        @if($priceComparison && $priceComparison['differs'])
                            @php
                                $euro = fn ($bedrag) => '€ ' . number_format($bedrag, 2, ',', '.');
                                $verschil = $priceComparison['new']['total'] - $priceComparison['old']['total'];
                            @endphp
                            <div class="border border-gray-200 rounded-lg p-3 mb-4 text-left">
                                <strong>De prijzen zijn gewijzigd sinds deze order is berekend.</strong>
                                <p class="text-sm text-gray-500 mb-2">Met welke prijs wil je de order bevestigen? Bedragen zijn incl. 21% btw, zonder de extra prijsregels hierboven.</p>

                                <label class="flex items-center border border-gray-200 rounded-lg p-3 mb-2 hover:cursor-pointer">
                                    <input type="radio" wire:model="priceChoice" value="old" name="priceChoice">
                                    <span style="margin-left:10px;">
                                        Oude prijs houden: <strong>{{ $euro($priceComparison['old']['total']) }}</strong>
                                    </span>
                                </label>

                                <label class="flex items-center border border-gray-200 rounded-lg p-3 hover:cursor-pointer">
                                    <input type="radio" wire:model="priceChoice" value="new" name="priceChoice">
                                    <span style="margin-left:10px;">
                                        Nieuwe prijs gebruiken: <strong>{{ $euro($priceComparison['new']['total']) }}</strong>
                                        ({{ $verschil >= 0 ? '+' : '-' }} {{ $euro(abs($verschil)) }})
                                    </span>
                                </label>

                                <div class="text-red-500 text-sm mt-2">@error('priceChoice') {{ $message }} @enderror</div>
                            </div>
                        @endif

                        <br/>
                        <div class="relative z-0 w-full mb-5 group">
                            <label for="requested_delivery_date" class="text-gray-400">Leverdatum orderbevestiging naar klant:</label>

                            <input
                                type="text"
                                class="datepicker block w-full bg-neutral-secondary-medium text-center border-0 border-b-2 border-gray-300 appearance-none dark:text-gray-900 dark:border-gray-600 focus:outline-none focus:ring-0 focus:border-b-[#C0A16E]"
                                wire:model="delivery_date"
                                placeholder="Selecteer datum"
                            />
                            <div class="text-red-500">@error('delivery_date') {{ $message }} @enderror</div>
                        </div>

                        <button wire:click="NextModal({{$order->id}})" type="button" class="text-white bg-red-600 hover:bg-red-800 focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center">
                            Volgende
                        </button>
                        <button wire:click="cancelUpdateOrder()" type="button" class="py-2.5 px-5 ms-3 text-sm font-medium text-gray-900 focus:outline-none bg-white rounded-lg border border-gray-200 hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:ring-gray-100 ">Annuleren</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    @if($currentModal === 'next')
            <div id="next-modal" tabindex="-1" class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full flex" aria-modal="true" role="dialog">
                <div class="relative p-4 w-full max-w-lg max-h-full">
                    <div class="relative bg-white rounded-lg shadow-sm ">
                        <div class="p-4 md:p-5 text-center">
                            <svg class="mx-auto mb-4 text-gray-400 w-12 h-12 " aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                                <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                            </svg>
                            <h3 class="mb-5 text-lg font-normal text-gray-500 ">
                                Inkoop order #{{$order->order_id}} verzenden naar leverancier <strong> {{$this->existing_purchage_order_suplier}}</strong>
                            </h3>


                            <div class="relative z-0 w-full mb-5 group">
                                <label for="new_purchage_order_email" class="text-gray-400">Leverancier E-mail:</label><br/>
                                <input type="text"  wire:model="new_purchage_order_email" name="new_purchage_order_email" id="new_purchage_order_email" class="text-center w-full text-md text-gray-900 border-0 border-b-2 border-gray-300 appearance-none dark:text-gray-900 dark:border-gray-600 focus:outline-none focus:ring-0 focus:border-b-[#C0A16E]" placeholder=" " required />
                                <div class="text-red-500">@error('new_purchage_order_email') {{ $message }} @enderror</div>
                            </div>

                            <div class="relative z-0 w-full mb-5 group">
                                <label for="rietpanel_comment" class="text-gray-400">Opmerking vanuit Rietpanel®:</label><br/>
                                <small>Deze opmerking is alleen op de inkooporder te zien.</small>
                                <textarea wire:model="rietpanel_comment" name="rietpanel_comment" id="rietpanel_comment" class="block py-2.5 px-0 w-full text-md text-gray-900 border-0 border-b-2 border-gray-300 appearance-none dark:text-gray-900 dark:border-gray-600 focus:outline-none focus:ring-0 focus:border-b-[#C0A16E]" placeholder=" "></textarea>
                            <div class="text-red-500">@error('rietpanel_comment') {{ $message }} @enderror</div>
                            </div>

                            <button wire:click="updateOrder({{$order->id}})" wire:loading.attr="disabled" wire:target="updateOrder" type="button" class="text-white bg-red-600 hover:bg-red-800 disabled:opacity-60 disabled:cursor-not-allowed focus:ring-4 focus:outline-none focus:ring-red-300 font-medium rounded-lg text-sm inline-flex items-center px-5 py-2.5 text-center">
                                <span wire:loading.remove wire:target="updateOrder">Order versturen & bevestigen</span>
                                <span wire:loading wire:target="updateOrder"><i class="fa-solid fa-spinner fa-spin"></i> Bezig met versturen...</span>
                            </button>
                            <button wire:click="cancelNextModal()" type="button" class="py-2.5 px-5 ms-3 text-sm font-medium text-gray-900 focus:outline-none bg-white rounded-lg border border-gray-200 hover:bg-gray-100 hover:text-blue-700 focus:z-10 focus:ring-4 focus:ring-gray-100 ">Vorige</button>
                        </div>
                    </div>
                </div>
            </div>
    @endif

</div>
