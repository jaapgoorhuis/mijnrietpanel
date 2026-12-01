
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
                    <a href="/companys" class="inline-flex items-center md:ms-2 text-sm font-medium text-gray-700 hover:text-[#C0A16E] ">
                        Bedrijven
                    </a>
                </div>
            </li>

            <li>
                <div class="flex items-center">
                    <i class="fa-solid fa-angle-right"></i>
                    <p class="ms-1 text-sm font-medium text-gray-700 md:ms-2">{{$company->bedrijfsnaam}}</p>
                </div>
            </li>

            <li>
                <div class="flex items-center">
                    <i class="fa-solid fa-angle-right"></i>
                    <p class="ms-1 text-sm font-medium text-gray-700 md:ms-2">Gebruikers</p>
                </div>
            </li>
        </ol>
    </nav>
</x-slot>


<div class="py-12">

    <div class="max-w-9xl mx-auto sm:px-6 lg:px-8">
        @if(Session::has('success'))
            <div id="alert-3" class="flex items-center p-4 mb-4 text-green-800 rounded-lg bg-green-50" role="alert">
                <svg class="shrink-0 w-4 h-4" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M10 .5a9.5 9.5 0 1 0 9.5 9.5A9.51 9.51 0 0 0 10 .5ZM9.5 4a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3ZM12 15H8a1 1 0 0 1 0-2h1v-3H8a1 1 0 0 1 0-2h2a1 1 0 0 1 1 1v4h1a1 1 0 0 1 0 2Z"/>
                </svg>
                <span class="sr-only">Info</span>
                <div class="ms-3 text-sm font-medium">
                    {{ session('success') }}
                </div>
                <button type="button" class="ms-auto -mx-1.5 -my-1.5 bg-green-50 text-green-500 rounded-lg focus:ring-2 focus:ring-green-400 p-1.5 hover:bg-green-200 inline-flex items-center justify-center h-8 w-8" data-dismiss-target="#alert-3" aria-label="Close">
                    <span class="sr-only">Close</span>
                    <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 14 14">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6"/>
                    </svg>
                </button>
            </div>
        @endif
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 text-gray-900">
                <div class="relative">
                </div>
                <br/>

                <div class="relative">
                    <div class="relative left-0 top-0">
                        @admin
                        <button wire:click="newUser()" type="button" class="w-full sm:w-auto text-white bg-gray-800 hover:bg-gray-900 focus:outline-none focus:ring-4 focus:ring-gray-300 font-medium rounded-lg text-sm px-5 py-2.5  ">
                            <i class="fa fa-plus hover:cursor-pointer"></i> Gebruiker aanmaken
                        </button>
                        @endadmin

                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="user-table" class="custom-datatable w-full text-sm text-left text-gray-500  mt-[25px]">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 ">
                        <tr>
                            <th scope="col" class="px-4 py-3">ID</th>
                            <th scope="col" class="px-4 py-3">Gebruikersnaam</th>
                            <th scope="col" class="px-4 py-3">Email</th>
                            <th scope="col" class="px-4 py-3">Telefoonnummer</th>
                            <th scope="col" class="px-4 py-3">Bedrijf</th>
                            <th scope="col" class="px-4 py-3">Land</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Admin</th>
                            <th scope="col" class="px-4 py-3">Rol</th>
                            <th scope="col" class="px-4 py-3">Laatst ingelogd</th>
                            <th scope="col" class="px-4 py-3">Laatst actief</th>
                            <th scope="col" class="px-4 py-3 text-right">
                                <span>Actie's</span>
                            </th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($this->users as $user)
                            <tr class="border-b ">
                                <th scope="row" class="px-4 py-3 font-medium text-gray-900 whitespace-nowrap">{{$user->id}}</th>
                                <td class="px-4 py-3">{{$user->name}}</td>
                                <td class="px-4 py-3">{{$user->email}} </td>
                                <td class="px-4 py-3">{{$user->phone}} </td>
                                <td class="px-4 py-3">{{$company->bedrijfsnaam}} </td>

                                <td class="px-4 py-3">
                                    @if($user->lang == 'nl')
                                        Nederlands
                                    @else
                                        Buitenlands
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($user->is_active)
                                        Actief
                                    @else
                                        Non actief
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if($user->is_admin)
                                        Ja
                                    @else
                                        Nee
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    @if($user->is_architect)
                                        Architect
                                    @elseif($user->is_production_employee)
                                        Productie medewerker
                                    @else
                                        Gebruiker
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    @if($user->last_login_at)
                                        {{ $user->last_login_at->format('d-m-Y H:i') }}
                                    @else
                                        Nog niet ingelogd
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    @if($user->last_activity_at)
                                        {{ $user->last_activity_at->format('d-m-Y H:i') }}
                                    @else
                                        Niet actief
                                    @endif
                                </td>

                                <td  class="px-4 py-3 flex items-center justify-end">
                                    <button wire:ignore.self id="{{$user->id}}-dropdown-button" data-dropdown-toggle="{{$user->id}}-dropdown" class="inline-flex items-center p-0.5 text-sm font-medium text-center text-gray-500 hover:text-gray-800 rounded-lg focus:outline-none " type="button">
                                        <svg class="w-5 h-5" aria-hidden="true" fill="currentColor" viewbox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M6 10a2 2 0 11-4 0 2 2 0 014 0zM12 10a2 2 0 11-4 0 2 2 0 014 0zM16 12a2 2 0 100-4 2 2 0 000 4z" />
                                        </svg>
                                    </button>
                                    <div wire:ignore.self id="{{$user->id}}-dropdown" class="hidden z-10 w-auto bg-white rounded divide-y divide-gray-100 shadow block " style="position: absolute; inset: 0px auto auto 0px; margin: 0px; transform: translate(1412px, 425px);" data-popper-placement="bottom">
                                        <ul class="py-1 text-sm text-gray-700 " aria-labelledby="{{$user->id}}-dropdown-button">
                                            <li>
                                                <button
                                                    class="block py-2  px-4 text-left w-full hover:bg-gray-100 disabled:cursor-not-allowed disabled:text-[#16a34a54]"
                                                    wire:click="editUser({{$user->id}})">
                                                    <i class="fa-solid fa-pen-to-square"></i> Bewerken
                                                </button>

                                                <button
                                                    class="block py-2  px-4 text-left w-full hover:bg-gray-100 disabled:cursor-not-allowed disabled:text-[#16a34a54]"
                                                    wire:click="removeUser({{$user->id}})">
                                                    <i class="fa-solid fa-trash"></i> Verwijderen
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

