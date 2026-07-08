<div {{ $attributes->merge(['class' => 'bg-white shadow-md rounded-lg overflow-hidden']) }}>
    <div class="px-6 py-4">
        {{ $slot }}
    </div>
</div>