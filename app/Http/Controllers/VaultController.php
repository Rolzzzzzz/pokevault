<?php

namespace App\Http\Controllers;

use App\Models\Certification;
use App\Models\Sale;
use App\Models\VaultItem;
use App\Services\Alerts;
use App\Services\Portfolio;
use App\Services\Pricing;
use App\Services\Trade;
use App\Support\Chart;
use App\Support\Grading;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class VaultController extends Controller
{
    /** Chart ranges in weekly points */
    public const RANGES = ['1m' => 5, '3m' => 13, '1y' => 53];

    /** Page 2: dashboard and vault collection */
    public function index(Request $request)
    {
        $all = $request->user()->vaultItems()->with(['card.cardSet', 'activeListing'])->get();

        $range = $this->range($request);
        $summary = Portfolio::summary($all, static::RANGES[$range], $request->user()->pastHoldings);

        // Filters
        $items = $all;
        if ($set = $request->query('set')) {
            $items = $items->filter(fn ($i) => $i->card->cardSet->slug === $set);
        }
        if ($rarity = $request->query('rarity')) {
            $items = $items->filter(fn ($i) => $i->card->rarity === $rarity);
        }
        if ($grader = $request->query('grader')) {
            $items = $grader === 'raw'
                ? $items->filter(fn ($i) => ! $i->isGraded())
                : $items->filter(fn ($i) => strtolower((string) $i->grader) === strtolower($grader));
        }
        if ($q = trim((string) $request->query('q'))) {
            $needle = strtolower($q);
            $items = $items->filter(fn ($i) => str_contains(strtolower($i->card->name.' '.$i->card->cardSet->name.' '.$i->cert_number), $needle));
        }

        // Sorting
        $sort = (string) $request->query('sort', 'value_desc');
        $items = match ($sort) {
            'value_asc' => $items->sortBy(fn ($i) => $i->market_value),
            'newest' => $items->sortByDesc(fn ($i) => $i->created_at),
            'name' => $items->sortBy(fn ($i) => $i->card->name),
            'change' => $items->sortByDesc(fn ($i) => $i->change),
            default => $items->sortByDesc(fn ($i) => $i->market_value),
        };

        $perPage = 15;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $paged = new LengthAwarePaginator(
            $items->values()->forPage($page, $perPage),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('vault.index', [
            'summary' => $summary,
            'items' => $paged,
            'total' => $all->count(),
            'range' => $range,
            'sort' => $sort,
            'sets' => $all->map(fn ($i) => $i->card->cardSet)->unique('id')->sortBy('name')->values(),
            'rarities' => $all->map(fn ($i) => $i->card->rarity)->filter()->unique()->values(),
            'updated' => Pricing::lastUpdated(),
        ]);
    }

    /** Page 3: card detail */
    public function show(Request $request, VaultItem $item)
    {
        $this->authorizeItem($request, $item);
        $item->load(['card.cardSet', 'activeListing']);

        $range = $this->range($request);
        $weeks = static::RANGES[$range];
        $history = Pricing::history($item->card_id, $item->grade_key, $weeks);
        $values = array_column($history, 'price');
        $labels = $values ? Chart::labels(array_column($history, 'date'), 7, $weeks > 20 ? 'M' : 'M j') : [];
        if (! $values) {
            $values = [$item->purchase_price, $item->purchase_price];
        }

        $year = array_column(Pricing::history($item->card_id, $item->grade_key, 53), 'price');
        $sales = Sale::where('card_id', $item->card_id)->where('grade_key', $item->grade_key)->latest('sold_at')->get();
        $last30 = $sales->filter(fn ($s) => $s->sold_at->greaterThanOrEqualTo(now()->subDays(30)));

        $cert = ($item->isGraded() && $item->cert_number)
            ? Certification::where('grader', $item->grader)->where('cert_number', $item->cert_number)->first()
            : null;

        return view('vault.show', [
            'item' => $item,
            'values' => $values,
            'labels' => $labels,
            'range' => $range,
            'recentSales' => $sales->take(5),
            'cert' => $cert,
            'stats' => [
                'avg30' => $last30->count() ? $last30->avg('price') : $item->market_value,
                'count30' => $last30->count(),
                'low' => $year ? min($year) : null,
                'high' => $year ? max($year) : null,
                'last' => $sales->first(),
                'total' => $sales->count(),
            ],
        ]);
    }

    public function edit(Request $request, VaultItem $item)
    {
        $this->authorizeItem($request, $item);
        $item->load('card.cardSet');

        return view('vault.edit', ['item' => $item]);
    }

    public function update(Request $request, VaultItem $item)
    {
        $this->authorizeItem($request, $item);

        $data = $request->validate([
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'fees' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'purchased_at' => ['nullable', 'date', 'before_or_equal:today'],
            'purchased_from' => ['nullable', 'string', 'max:120'],
            'storage_location' => ['nullable', 'string', 'max:120'],
            'price_alert' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'condition' => ['nullable', Rule::in(array_keys(Grading::CONDITIONS))],
            'track_price' => ['boolean'],
            'is_public' => ['boolean'],
            'front_photo' => ['nullable', 'image', 'max:10240'],
            'back_photo' => ['nullable', 'image', 'max:10240'],
        ]);

        foreach (['front' => 'front_photo', 'back' => 'back_photo'] as $side => $field) {
            unset($data[$field]);
            if ($request->hasFile($field)) {
                if ($item->{$side.'_image'}) {
                    Storage::disk('public')->delete($item->{$side.'_image'});
                }
                $data[$side.'_image'] = $request->file($field)->store('vault', 'public');
            }
        }

        $data['fees'] = $data['fees'] ?? 0;
        $data['track_price'] = $request->boolean('track_price');
        $data['is_public'] = $request->boolean('is_public');
        if ($item->isGraded()) {
            unset($data['condition']);
        }

        $item->fill($data);
        if ($item->isDirty('price_alert')) {
            $item->price_alerted_at = null; // a new alert value starts over
        }
        $item->save();
        Alerts::checkPriceAlert($item);

        return redirect()->route('vault.show', $item)->with('status', 'Changes saved.');
    }

    public function destroy(Request $request, VaultItem $item)
    {
        $this->authorizeItem($request, $item);

        $photos = array_filter([$item->front_image, $item->back_image]);
        $name = $item->card->name;

        DB::transaction(function () use ($item) {
            Trade::release($item);
            $item->update(['front_image' => null, 'back_image' => null, 'notes' => null, 'is_public' => false]);
            $item->delete();
        });
        Storage::disk('public')->delete($photos);

        return redirect()->route('vault.index')->with('status', $name.' was removed from your vault.');
    }

    protected function authorizeItem(Request $request, VaultItem $item): void
    {
        abort_unless((int) $item->user_id === (int) $request->user()->id, 404);
    }

    protected function range(Request $request): string
    {
        $range = (string) $request->query('range', '1y');

        return isset(static::RANGES[$range]) ? $range : '1y';
    }
}
