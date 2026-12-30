<x-filament-widgets::widget>
    <x-filament::section>
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 3rem; min-height: 2.75rem;">
            <x-filament::button :href="url('/dashboard')" color="gray" outlined icon="heroicon-o-globe-alt" tag="a">
                Home
            </x-filament::button>
            <x-filament::button :href="url('/')" color="gray" outlined icon="heroicon-o-globe-alt" tag="a">
                Landing Page
            </x-filament::button>
            <x-filament::button :href="url('/docs')" color="gray" outlined icon="heroicon-o-book-open" tag="a">
                Documentation
            </x-filament::button>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
