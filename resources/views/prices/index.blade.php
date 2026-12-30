@extends(auth()->check() ? 'layouts.app' : 'layouts.guest')

@section('title', 'Price guide')
@section('mobile-title', 'Price guide')

@section('content')
    @php
        $sorts = \App\Http\Controllers\PriceGuideController::SORTS;
        $filtered = request()->hasAny(['set', 'rarity', 'type', 'q']);
        $cents = fn ($v) => Format::money($v, $v < 100 ? 2 : 0);
    @endphp

    @include('partials.topbar', [
        'title' => 'Price guide',
        'sub' => $rows->total().' '.Str::plural('card', $rows->total()).($updated ? ', prices from '.$updated->format('M j, Y') : ''),
        'action' => route('prices.index'),
        'placeholder' => 'Search by name, set or number',
    ])

    <div class="filters mt-0">
        <a href="{{ route('prices.index') }}" @class(['chip', 'active' => ! $filtered])>All cards</a>
        <x-filter-menu param="set" icon="layers" label="Set" all="All sets" :options="$sets->pluck('name', 'slug')->all()" />
        <x-filter-menu param="rarity" icon="star" label="Rarity" all="All rarities" :options="$rarities->mapWithKeys(fn ($r) => [$r => Catalog::rarityLabel($r)])->all()" />
        <x-filter-menu param="type" icon="sparkles" label="Type" all="All types" :options="$types->mapWithKeys(fn ($t) => [$t => $t])->all()" />
        <div class="right"><x-filter-menu param="sort" icon="sort" :label="$sorts[$sort]" :options="$sorts" :current="$sort" end /></div>
    </div>

    @if (request('q'))
        <p class="text-mist fs-14">Results for "{{ request('q') }}". <a href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}">Clear search</a></p>
    @endif

    @if ($rows->isEmpty())
        <div class="empty">
            <span class="ic"><x-icon name="search" class="i i-lg" /></span>
            <h3>No cards found</h3>
            <p>Check the spelling, or try the card number without the set total.</p>
            <a href="{{ route('prices.index') }}" class="btn btn-outline-secondary">Show all cards</a>
        </div>
    @else
        <div class="panel p-0 guide">
            <table class="table align-middle guide-table">
                <thead>
                    <tr><th>Card</th><th class="text-end g-raw">Raw</th><th class="text-end">Top grade</th><th class="text-end">30 days</th><th class="text-end g-sale">For sale</th></tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>
                                <div class="g-card">
                                    <x-card-visual :card="$row->card" size="v-xs" />
                                    <div class="min-w-0">
                                        <a class="stretched-link g-name" href="{{ route('prices.show', $row->card) }}">{{ $row->card->name }}</a>
                                        <span class="g-meta">{{ $row->card->meta }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end num g-raw">{{ $row->raw !== null ? $cents($row->raw) : '–' }}</td>
                            <td class="text-end">
                                @if ($row->top !== null)
                                    <span class="num d-block">{{ $cents($row->top) }}</span><small class="text-mist">{{ $row->key === 'RAW' ? 'Raw' : $row->key }}</small>
                                @else
                                    <small class="text-faint">No sales yet</small>
                                @endif
                            </td>
                            <td class="text-end">@if ($row->change !== null)<x-delta :value="$row->change" />@endif</td>
                            <td class="text-end g-sale">@if ($row->listed)<span class="pill pill-gold">{{ $row->listed }} listed</span>@else<span class="text-faint">None</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex flex-column align-items-center gap-2 mt-4">
            {{ $rows->links() }}
        </div>
    @endif
@endsection
