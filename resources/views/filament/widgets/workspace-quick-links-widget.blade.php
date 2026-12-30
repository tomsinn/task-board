<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex flex-wrap items-center gap-3">
            <x-filament::button :href="url('/')" color="gray" outlined icon="heroicon-o-globe-alt" tag="a">
                Landing Page
            </x-filament::button>
            <x-filament::button :href="url('/docs')" color="gray" outlined icon="heroicon-o-book-open" tag="a">
                Documentation
            </x-filament::button>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
