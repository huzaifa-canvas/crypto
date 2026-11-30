@props(['action', 'confirm' => 'Are you sure you want to delete this item?', 'icon' => 'trash', 'label' => 'Delete'])

<form action="{{ $action }}" method="POST" class="inline" onsubmit="return confirm(@js($confirm));">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => 'icon-btn icon-btn-danger']) }} title="{{ $label }}" aria-label="{{ $label }}">
        <x-icon :name="$icon" class="h-[18px] w-[18px]" />
    </button>
</form>
