<x-slot name="header">
    <nav class="flex" aria-label="Breadcrumb">
        <ol class="inline-flex items-center space-x-1 md:space-x-2 rtl:space-x-reverse">
            <li class="inline-flex items-center">
                <a href="/dashboard" class="inline-flex items-center text-sm font-medium text-gray-700 hover:text-[#C0A16E]">
                    Mijn Rietpanel®
                </a>
            </li>
            <li>
                <div class="flex items-center">
                    <i class="fa-solid fa-angle-right"></i>
                    <p class="ms-1 text-sm font-medium text-gray-700 md:ms-2">Productplanning</p>
                </div>
            </li>
        </ol>
    </nav>
</x-slot>

<div class="py-12">
    <input type="hidden" wire:model="limitExceededOrder">
    <input type="hidden" wire:model="limitExceededDate">

    <div class="max-w-9xl mx-auto sm:px-6 lg:px-8 relative">

        {{-- Alerts --}}
        @if(Session::has('success'))
            <div id="alert-success" class="flex items-center p-4 mb-4 text-green-800 rounded-lg bg-green-50 dark:bg-gray-800 dark:text-green-400" role="alert">
                <svg class="shrink-0 w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                </svg>
                <span class="sr-only">Info</span>
                <div class="ms-3 text-sm font-medium">{{ session('success') }}</div>
                <button type="button" class="ms-auto -mx-1.5 -my-1.5 bg-green-50 text-green-500 rounded-lg focus:ring-2 focus:ring-green-400 p-1.5 hover:bg-green-200 inline-flex items-center justify-center h-8 w-8" data-dismiss-target="#alert-success" aria-label="Close">
                    <span class="sr-only">Close</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                </button>
            </div>
        @endif

        @if(Session::has('error'))
            <div id="alert-error" class="flex items-center p-4 mb-4 text-white rounded-lg bg-red-500" role="alert">
                <svg class="shrink-0 w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                </svg>
                <span class="sr-only">Info</span>
                <div class="ms-3 text-sm font-medium">{{ session('error') }}</div>
                <button type="button" class="ms-auto -mx-1.5 -my-1.5 bg-red-500 text-white rounded-lg focus:ring-2 focus:ring-red-400 p-1.5 hover:bg-red-200 inline-flex items-center justify-center h-8 w-8" data-dismiss-target="#alert-error" aria-label="Close">
                    <span class="sr-only">Close</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                </button>
            </div>
        @endif

        @php
            function getContrastColor($hexColor) {
                if (!$hexColor) return 'black';

                // verwijder #
                $color = ltrim($hexColor, '#');

                // short hex (#fff)
                if (strlen($color) === 3) {
                    $r = hexdec($color[0].$color[0]);
                    $g = hexdec($color[1].$color[1]);
                    $b = hexdec($color[2].$color[2]);
                } elseif (strlen($color) === 6) {
                    $r = hexdec(substr($color, 0, 2));
                    $g = hexdec(substr($color, 2, 2));
                    $b = hexdec(substr($color, 4, 2));
                } else {
                    return 'black'; // fallback
                }

                // brightness formule
                $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;

                return $brightness > 155 ? 'black' : 'white';
            }
        @endphp

        <div class="mb-4 flex items-center gap-3">
            <label for="startDate" class="font-medium">Van:</label>
            <input type="date" id="startDate" wire:model="printStartDate" class="border rounded px-2 py-1">

            <label for="endDate" class="font-medium">Tot:</label>
            <input type="date" id="endDate" wire:model="printEndDate" class="border rounded px-2 py-1">

            <button wire:click="downloadOrders" class="w-full sm:w-auto text-white bg-gray-800 hover:bg-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-5 py-2">
                Download orders
            </button>
            <button wire:click="downloadPakketlijst" class="w-full sm:w-auto text-white bg-gray-800 hover:bg-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-5 py-2">
                Download pakketlijsten
            </button>
            <button wire:click="downloadFabriekslijst" class="w-full sm:w-auto text-white bg-gray-800 hover:bg-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-5 py-2">
                Download fabriekslijsten
            </button>
        </div>

        <div class="flex relative bg-white">
            {{-- Linker sidebar: fixed / sticky --}}
            <div id="external-orders-list"
                 class="w-1/4 p-4 border bg-white fixed top-16 bottom-0 overflow-y-auto z-10">
                <button wire:click="showSettingModal()"><i class="fa-solid fa-cog"></i></button>
                <h2 class="fc-toolbar-title mb-4">Ongeplande Orders</h2>

                @foreach($unplannedOrders as $order)
                    @php
                        $bgColor = $order->kerndikte_color ?? '#6b7280';
                        $textColor = getContrastColor($bgColor);
                    @endphp
                    <div class="fc-event p-2 mb-2 cursor-pointer"
                         style="background-color: {{ $bgColor }}; color: {{ $textColor }}; border:1px solid rgba(0,0,0,0.6); box-shadow: 0 0 0 1px rgba(255,255,255,0.6) inset;"
                         data-id="{{ $order->id }}"
                         data-title="{{ $order->bedrijfsnaam . ' - ' . $order->project_naam . ' (' . $order->total_m2 . ' m²)' }}"
                         data-color="{{ $bgColor }}">
                        {{ $order->bedrijfsnaam }} - {{ $order->project_naam }} ({{ $order->total_m2 }} m²)
                        @if($order->status === 'Bevestigd')
                            <span title="Deze order is al bevestigd, maar nog niet ingepland">
                                <i class="fa-solid fa-circle-check"></i>
                            </span>
                        @endif
                    </div>
                @endforeach

                <br/><br/>
                <h2 class="fc-toolbar-title mb-4">Blokkeer dag</h2>
                <div id="blocked-days-list" data-outside="true">
                    <div class="fc-event p-2 mb-2 cursor-pointer"
                         style="background-color: #dc3545; color: white; border: 2px solid rgba(0,0,0,0.6); border-radius: 4px;"
                         data-id="block-1"
                         data-title="Blokkeer dag"
                         data-type="manual-block">
                        Sleep om dag te blokkeren
                    </div>
                </div>


                <h2 class="fc-toolbar-title mb-4">Notitie toevoegen</h2>
                <div id="notes-days-list" data-outside="true">
                    <div class="fc-event p-2 mb-2 cursor-pointer"
                         style="background-color: orange; color: black; border: 2px solid rgba(0,0,0,0.6); border-radius: 4px;"
                         data-id="note-{{ time() }}"
                         data-title="Lege notitie"
                         data-type="note-block">
                        Sleep notitie
                    </div>

                    @foreach($savedNoteTemplates as $template)
                        <div class="fc-event p-2 mb-2 cursor-pointer"
                             style="background-color: {{ $template->color }}; color: {{ getContrastColor($template->color) }}; border: 2px solid rgba(0,0,0,0.6); border-radius: 4px;"
                             data-id="tpl-{{ $template->id }}"
                             data-title="{{ $template->title }}"
                             data-color="{{ $template->color }}"
                             data-blocks="{{ $template->blocks_day ? '1' : '0' }}"
                             data-type="note-block">
                            {{ $template->title }}
                            @if($template->blocks_day)
                                <i class="fa-solid fa-lock ms-1" title="Blokkeert de dag"></i>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kalender rechts: schuif naar rechts ivm fixed sidebar --}}
            <div id="calendar" class="w-3/4" wire:ignore
                 data-events='@json($this->getOrders())'
                 data-max-m2="{{ $settings->max_m2_per_day }}"
                 data-events-url="{{ route('livewire.product-planning.events') }}"
                 data-blocked-week-days='@json($settings->blocked_days)'>
            </div>
        </div>
    </div>
    <!-- Limiet overschreden modal -->
    <div id="limitModal" wire:ignore.self class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full hidden" aria-modal="true" role="dialog">
        <div class="relative p-4 w-full max-w-lg max-h-full">
            <div class="relative bg-white rounded-lg shadow-sm">
                <div class="p-4 md:p-5 text-center">
                    <svg class="mx-auto mb-4 text-gray-400 w-12 h-12" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                    </svg>
                    <h3 class="mb-5 text-lg font-normal text-gray-500">
                        Het daglimiet van <strong>{{ $settings->max_m2_per_day }} m²</strong> wordt met
                        <strong>{{ $limitExceededAmount ?? 0 }} m²</strong> overschreden.

                    </h3>

                    <p class="mb-5">Wat wil je doen?</p>
                    <button type="button" wire:click="confirmPlanOrder('nextDay')"
                            class="py-2.5 px-5 mb-2 w-full text-sm font-medium text-white bg-black rounded-lg border border-black hover:bg-gray-800 focus:outline-none focus:ring-4 focus:ring-gray-300">
                        Splits op en verplaats naar eerstvolgende beschikbare dag
                    </button>

                    <button type="button" wire:click="confirmPlanOrder('sameDay')"
                            class="py-2.5 px-5 mb-2 w-full text-sm font-medium text-black bg-white rounded-lg border border-black hover:bg-gray-200 focus:outline-none focus:ring-4 focus:ring-gray-300">
                        Doorgaan op dezelfde dag (overschrijdt het limiet)
                    </button>

                    <button type="button" wire:click="confirmPlanOrder('split')"
                            class="py-2.5 px-5 w-full text-sm font-medium text-white bg-gray-700 rounded-lg border border-gray-700 hover:bg-gray-600 focus:outline-none focus:ring-4 focus:ring-gray-300">
                        Splitsen
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bevestigde order verplaatsen modal -->
    <div id="reconfirmModal" wire:ignore.self class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full hidden" aria-modal="true" role="dialog">
        <div class="relative p-4 w-full max-w-lg max-h-full">
            <div class="relative bg-white rounded-lg shadow-sm">
                <div class="p-4 md:p-5 text-center">
                    <svg class="mx-auto mb-4 text-orange-400 w-12 h-12" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                    </svg>
                    <h3 class="mb-5 text-lg font-normal text-gray-500">
                        Let op: deze order is al bevestigd met een leverdatum van
                        <strong>{{ $pendingConfirmedMoveDeliveryDate ? \Carbon\Carbon::parse($pendingConfirmedMoveDeliveryDate)->format('d-m-Y') : '-' }}</strong>.
                        Weet je zeker dat je dit wilt wijzigen?
                    </h3>

                    <button type="button" wire:click="confirmRescheduleConfirmedOrder()"
                            class="py-2.5 px-5 mb-2 w-full text-sm font-medium text-white bg-red-600 rounded-lg border border-red-600 hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-300">
                        Ja, wijzigen
                    </button>

                    <button type="button" wire:click="cancelRescheduleConfirmedOrder()"
                            class="py-2.5 px-5 w-full text-sm font-medium text-black bg-white rounded-lg border border-black hover:bg-gray-200 focus:outline-none focus:ring-4 focus:ring-gray-300">
                        Annuleren
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bevestigde order uitplannen modal -->
    <div id="unplanConfirmModal" wire:ignore.self class="overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 justify-center items-center w-full md:inset-0 h-[calc(100%-1rem)] max-h-full hidden" aria-modal="true" role="dialog">
        <div class="relative p-4 w-full max-w-lg max-h-full">
            <div class="relative bg-white rounded-lg shadow-sm">
                <div class="p-4 md:p-5 text-center">
                    <svg class="mx-auto mb-4 text-orange-400 w-12 h-12" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 11V6m0 8h.01M19 10a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                    </svg>
                    <h3 class="mb-5 text-lg font-normal text-gray-500">
                        Let op: deze order is al bevestigd met een leverdatum van
                        <strong>{{ $pendingUnplanDeliveryDate ? \Carbon\Carbon::parse($pendingUnplanDeliveryDate)->format('d-m-Y') : '-' }}</strong>.
                        Weet je zeker dat je hem wilt uitplannen?
                    </h3>

                    <button type="button" wire:click="confirmUnplanConfirmedOrder()"
                            class="py-2.5 px-5 mb-2 w-full text-sm font-medium text-white bg-red-600 rounded-lg border border-red-600 hover:bg-red-700 focus:outline-none focus:ring-4 focus:ring-red-300">
                        Ja, uitplannen
                    </button>

                    <button type="button" wire:click="cancelUnplanConfirmedOrder()"
                            class="py-2.5 px-5 w-full text-sm font-medium text-black bg-white rounded-lg border border-black hover:bg-gray-200 focus:outline-none focus:ring-4 focus:ring-gray-300">
                        Annuleren
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="settingModal" wire:ignore.self class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-40">

        ```
        <div class="bg-white rounded-xl shadow-xl w-full max-w-xl max-h-[90vh] overflow-y-auto">

            <!-- Header -->
            <div class="flex items-center justify-between border-b px-6 py-4">
                <h2 class="text-lg font-semibold">Productplanning instellingen</h2>

                <button onclick="document.getElementById('settingModal').classList.add('hidden')"
                        class="text-gray-400 hover:text-gray-600">
                    ✕
                </button>
            </div>

            <!-- Body -->
            <div class="p-6 space-y-6">

                <!-- Geblokkeerde dagen -->
                <div>
                    <label class="block text-sm font-medium mb-2">
                        Geblokkeerde dagen
                    </label>

                    <select wire:model="blockedDays" multiple class="w-full border rounded-lg p-2">
                        <option value="zaterdag">Zaterdag</option>
                        <option value="zondag">Zondag</option>
                    </select>

                    <p class="text-xs text-gray-500 mt-1">
                        Houd CTRL / CMD ingedrukt om meerdere dagen te selecteren
                    </p>
                </div>


                <!-- Limiet -->
                <div>
                    <label class="block text-sm font-medium mb-2">
                        Limiet m² per dag
                    </label>

                    <input type="number"
                           wire:model="max_m2_per_day"
                           class="w-full border rounded-lg p-2"
                           placeholder="Bijv. 120">
                </div>


                <!-- Kerndikte kleuren -->
                <div>
                    <label class="block text-sm font-medium mb-3">
                        Kleur per kerndikte
                    </label>

                    <div class="grid grid-cols-2 gap-4">

                        @foreach($this->coreThickness as $kerndikte)

                            <div class="flex items-center justify-between border rounded-lg p-3">
                                <span>{{ $kerndikte->kerndikte }}</span>

                                <input
                                    type="color"
                                    wire:model="coreThicknessColors.{{ $kerndikte->id }}"
                                    class="w-10 h-10 p-0 border-0"
                                >
                            </div>
                        @endforeach

                    </div>
                </div>

                <!-- Standaard notities -->
                <div>
                    <label class="block text-sm font-medium mb-3">
                        Standaard notities
                    </label>

                    <div class="space-y-3">
                        @foreach($noteTemplates as $i => $noteTemplate)
                            <div class="border rounded-lg p-3" wire:key="note-template-{{ $i }}">
                                <div class="flex items-center gap-3">
                                    <input type="text"
                                           wire:model="noteTemplates.{{ $i }}.title"
                                           maxlength="60"
                                           class="flex-1 border rounded-lg p-2"
                                           placeholder="Naam, bijv. Onderhoud">

                                    <input type="color"
                                           wire:model="noteTemplates.{{ $i }}.color"
                                           class="w-10 h-10 p-0 border-0">

                                    <button type="button"
                                            wire:click="removeNoteTemplate({{ $i }})"
                                            class="text-red-500 hover:text-red-700"
                                            title="Verwijderen">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </div>

                                <label class="flex items-center gap-2 mt-2 text-sm text-gray-600">
                                    <input type="checkbox"
                                           wire:model="noteTemplates.{{ $i }}.blocks_day"
                                           class="w-4 h-4 rounded">
                                    Blokkeert de dag (er kunnen geen orders op gepland worden)
                                </label>

                                @error('noteTemplates.'.$i.'.title')
                                    <div class="text-red-500 text-sm mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <button type="button"
                            wire:click="addNoteTemplate"
                            class="mt-3 text-sm text-blue-600 font-medium">
                        + Standaard notitie toevoegen
                    </button>

                    <p class="text-xs text-gray-500 mt-1">
                        Na het opslaan verschijnen ze in de zijbalk onder "Notitie toevoegen", om op een dag te slepen.
                    </p>
                </div>

            </div>


            <!-- Footer -->
            <div class="flex justify-end gap-3 border-t px-6 py-4">

                <button onclick="document.getElementById('settingModal').classList.add('hidden')"
                        wire:click="resetNoteTemplates"
                        class="w-full sm:w-auto mt-[10px] text-black bg-white hover:bg-white border border-black focus:outline-none focus:ring-4 focus:ring-white font-medium rounded-lg text-sm px-5 py-2.5">
                    Annuleren
                </button>

                <button wire:click="saveSettings"
                        class="w-full sm:w-auto mt-[10px] text-white bg-gray-800 hover:bg-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-5 py-2.5">
                    Opslaan
                </button>

            </div>

        </div>
        ```

    </div>

    <div wire:ignore x-data="{ open: @entangle('showNoteModal') }">
        <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50">

            <div class="bg-white p-6 rounded-xl w-96">

                <h2 class="text-lg font-bold mb-4">Notitie bewerken</h2>

                <!-- Titel -->
                <label class="block text-sm mb-1">Titel</label>
                <input type="text"
                       wire:model="editingNoteTitle"
                       class="w-full border rounded px-2 py-1 mb-4">

                <!-- Kleur -->
                <label class="block text-sm mb-1">Kleur</label>
                <input type="color"
                       wire:model="editingNoteColor"
                       class="w-16 h-10 p-0 border-0 mb-4">

                <!-- Blokkeert de dag -->
                <label class="flex items-center gap-2 text-sm mb-2">
                    <input type="checkbox"
                           wire:model="editingNoteBlocksDay"
                           class="w-4 h-4 rounded">
                    Blokkeert de dag (er kunnen geen orders op gepland worden)
                </label>
                <p class="text-red-500 text-sm mb-3"
                   x-show="$wire.editingNoteBlockError"
                   x-text="$wire.editingNoteBlockError"></p>

                <div class="flex justify-end gap-2">
                    <button @click="open = false"
                            class="border px-4 py-2 rounded">
                        Annuleren
                    </button>

                    <button wire:click="updateNote"
                            class="bg-black text-white px-4 py-2 rounded">
                        Opslaan
                    </button>
                </div>

            </div>
        </div>
    </div>


    <div wire:ignore x-data="{ open: @entangle('showBlockedModal') }">
        <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center bg-black bg-opacity-50 z-50 transition-opacity">
            <div class="bg-white p-4 rounded w-96">
                <h2 class="text-lg font-bold mb-2">Pas titel aan</h2>
                <input type="text" wire:model="editingBlockedTitle" class="w-full border px-2 py-1 rounded mb-4">
                <div class="flex justify-end gap-2">
                    <button @click="open = false" class="w-full sm:w-auto mt-[10px] text-black bg-white hover:bg-white border border-black focus:outline-none focus:ring-4 focus:ring-white font-medium rounded-lg text-sm px-5 py-2.5">Annuleren</button>
                    <button wire:click="updateBlockedTitle"
                            class="w-full sm:w-auto mt-[10px] text-white bg-gray-800 hover:bg-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-5 py-2.5">
                        Opslaan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div id="limitDecisionModal" class="hidden fixed inset-0 flex items-center justify-center bg-black bg-opacity-50">
        <div class="bg-white p-4 rounded shadow">
            <p class="modal-message mb-4"></p>
            <button class="btn-override bg-green-500 text-white px-4 py-2 mr-2 rounded">Overschrijven</button>
            <button class="btn-split bg-yellow-500 text-white px-4 py-2 rounded">Splitsen</button>
        </div>
    </div>

</div>





<script>
    window.blockedDays = @json($settings->blocked_days); // vaste dagen blokkeren
    window.blockedDates = @json($blockedDates ?? []);     // losse datums
</script>
