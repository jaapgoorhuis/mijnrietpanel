@props(['src', 'alt' => '', 'title' => null, 'wrapperClass' => 'inline-block'])

{{-- Afbeelding die bij een klik vergroot wordt weergegeven (sluiten: klik ernaast, Esc of kruisje) --}}
<div x-data="{ open: false }" @keydown.escape.window="open = false"
     class="group relative cursor-zoom-in overflow-hidden rounded-md {{ $wrapperClass }}" @click="open = true">
    <img src="{{ $src }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'block']) }}>

    {{-- Subtiele hover: lichte overlay met klein vergrootglas rechtsonder --}}
    <span class="pointer-events-none absolute inset-0 bg-black/0 transition-colors duration-200 group-hover:bg-black/15"></span>
    <span class="pointer-events-none absolute bottom-2 right-2 flex h-7 w-7 items-center justify-center rounded-full bg-white/90 text-xs text-gray-700 opacity-0 shadow transition-opacity duration-200 group-hover:opacity-100">
        <i class="fa-solid fa-magnifying-glass-plus"></i>
    </span>

    <template x-teleport="body">
        <div x-show="open" style="display: none;" x-transition.opacity @click="open = false"
             class="fixed inset-0 z-[9999] flex cursor-zoom-out items-center justify-center bg-black/80 p-6">
            <button type="button" @click.stop="open = false" aria-label="Sluiten"
                    class="absolute right-5 top-5 flex h-10 w-10 items-center justify-center rounded-full bg-white text-lg text-gray-700 shadow-md transition hover:bg-gray-100 hover:text-gray-900">
                <i class="fa-solid fa-xmark"></i>
            </button>
            <figure class="max-h-full max-w-full" @click.stop>
                <img src="{{ $src }}" alt="{{ $alt }}" class="max-h-[85vh] max-w-full rounded-lg object-contain shadow-2xl">
                @if($title)
                    <figcaption class="mt-3 text-center text-sm text-white/90">{{ $title }}</figcaption>
                @endif
            </figure>
        </div>
    </template>
</div>
