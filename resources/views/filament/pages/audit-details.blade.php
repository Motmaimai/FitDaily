<x-filament-panels::page>
    <div class="admin-audit-sections">
        @foreach (array_filter($sections) as $section => $fields)
            <x-filament::section>
                <x-slot name="heading">{{ $section }}</x-slot>
                <dl class="admin-audit-detail">
                    @foreach ($fields as $label => $value)
                        <div>
                            <dt>{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
