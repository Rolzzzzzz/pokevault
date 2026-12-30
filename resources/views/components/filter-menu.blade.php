{{-- Filter chip with a menu. Keeps every other filter in the URL. --}}
@props(['param', 'label', 'options' => [], 'icon' => 'filter', 'all' => null, 'current' => null, 'end' => false])
@php($active = (string) ($current ?? request($param)))
<div class="dropdown">
    <button @class(['chip', 'active' => $current === null && $active !== '' && isset($options[$active])]) type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <x-icon :name="$icon" />{{ $options[$active] ?? $label }}<x-icon name="chevron-down" />
    </button>
    <ul @class(['dropdown-menu', 'dropdown-menu-end' => $end])>
        @if ($all)
            <li><a @class(['dropdown-item', 'active' => $active === '']) href="{{ request()->fullUrlWithQuery([$param => null, 'page' => null, 'listing' => null]) }}">{{ $all }}</a></li>
        @endif
        @foreach ($options as $key => $text)
            <li><a @class(['dropdown-item', 'active' => $active === (string) $key]) href="{{ request()->fullUrlWithQuery([$param => $key, 'page' => null, 'listing' => null]) }}">{{ $text }}</a></li>
        @endforeach
    </ul>
</div>
