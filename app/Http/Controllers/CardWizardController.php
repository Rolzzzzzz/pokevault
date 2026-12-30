<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardSet;
use App\Models\Certification;
use App\Models\VaultItem;
use App\Services\Alerts;
use App\Services\Pricing;
use App\Support\Catalog;
use App\Support\Grading;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CardWizardController extends Controller
{
    /** Page 4: add new card wizard */
    public function create(Request $request)
    {
        // "Add to vault" on a price guide page opens the wizard with that card filled in
        $picked = $request->integer('card') ? Card::with('cardSet')->find($request->integer('card')) : null;

        return view('vault.create', [
            'sets' => CardSet::orderBy('name')->get(),
            'cardNames' => Card::orderBy('name')->distinct()->pluck('name'),
            'picked' => $picked ? $this->cardData($picked) : null,
        ]);
    }

    /** Step 1: search the catalog by name, set or number (JSON) */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['cards' => []]);
        }

        $cards = Card::with('cardSet')->search($q)->orderBy('name')->orderBy('number')->take(12)->get();
        Pricing::prime($cards->pluck('id'));

        return response()->json(['cards' => $cards->map(fn (Card $card) => $this->cardData($card))]);
    }

    /** Step 1: certification lookup (JSON, called by public/js/pokevault.js) */
    public function lookup(Request $request)
    {
        $grader = strtoupper((string) $request->query('grader'));
        $number = preg_replace('/\s+/', '', (string) $request->query('cert'));

        $cert = Certification::with('card.cardSet')
            ->where('grader', $grader)
            ->where('cert_number', $number)
            ->first();

        if (! $cert) {
            return response()->json([
                'found' => false,
                'message' => "We couldn't find {$grader} cert {$number}. Check the number, or fill in the card details yourself.",
            ], 404);
        }

        $card = $cert->card;

        return response()->json([
            'found' => true,
            'card' => $this->cardData($card),
            'grader' => $cert->grader,
            'grade' => Grading::fmt($cert->grade),
            'grade_label' => $cert->grade_label,
            'population' => $cert->population,
            'already_owned' => VaultItem::where('user_id', $request->user()->id)
                ->where('grader', $cert->grader)
                ->where('cert_number', $cert->cert_number)
                ->exists(),
        ]);
    }

    /** Steps 2-4: save the card into the vault */
    public function store(Request $request)
    {
        $data = $request->validate([
            'grader' => ['required', Rule::in(['PSA', 'BGS', 'CGC', 'RAW'])],
            'cert_number' => ['nullable', 'string', 'max:40'],
            'card_id' => ['nullable', 'integer', 'exists:cards,id'],
            'card_name' => ['required', 'string', 'max:120'],
            'set_name' => ['required', 'string', 'max:120'],
            'number' => ['nullable', 'string', 'max:20'],
            'year' => ['nullable', 'integer', 'min:1996', 'max:2100'],
            'language' => ['required', Rule::in(Catalog::LANGUAGES)],
            'rarity' => ['nullable', Rule::in(array_keys(Catalog::RARITIES))],
            'type' => ['nullable', Rule::in(array_keys(Catalog::TYPES))],
            'grade' => ['nullable', 'required_unless:grader,RAW', Rule::in(Grading::GRADES)],
            'condition' => ['nullable', Rule::in(array_keys(Grading::CONDITIONS))],
            'finish' => ['nullable', 'array'],
            'finish.*' => [Rule::in(Catalog::FINISHES)],
            'front_photo' => ['nullable', 'image', 'max:10240'],
            'back_photo' => ['nullable', 'image', 'max:10240'],
            'purchase_price' => ['required', 'numeric', 'min:0', 'max:10000000'],
            'fees' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'purchased_at' => ['nullable', 'date', 'before_or_equal:today'],
            'purchased_from' => ['nullable', 'string', 'max:120'],
            'storage_location' => ['nullable', 'string', 'max:120'],
            'price_alert' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'track_price' => ['boolean'],
            'is_public' => ['boolean'],
        ], [
            'grade.required_unless' => 'Pick the grade printed on the slab label.',
        ]);

        $card = $this->resolveCard($data);
        $graded = $data['grader'] !== 'RAW';

        $item = VaultItem::create([
            'user_id' => $request->user()->id,
            'card_id' => $card->id,
            'grader' => $graded ? $data['grader'] : null,
            'grade' => $graded ? (float) $data['grade'] : null,
            'grade_label' => $graded ? Grading::label($data['grader'], $data['grade']) : null,
            'cert_number' => $graded ? ($data['cert_number'] ?? null) : null,
            'condition' => $graded ? null : ($data['condition'] ?? 'NM'),
            'finish' => ! empty($data['finish']) ? implode(', ', $data['finish']) : null,
            'front_image' => $request->file('front_photo')?->store('vault', 'public'),
            'back_image' => $request->file('back_photo')?->store('vault', 'public'),
            'purchase_price' => $data['purchase_price'],
            'fees' => $data['fees'] ?? 0,
            'purchased_at' => $data['purchased_at'] ?? null,
            'purchased_from' => $data['purchased_from'] ?? null,
            'storage_location' => $data['storage_location'] ?? null,
            'price_alert' => $data['price_alert'] ?? null,
            'track_price' => $request->boolean('track_price'),
            'is_public' => $request->boolean('is_public'),
        ]);

        Alerts::checkPriceAlert($item);

        return redirect()->route('vault.show', $item)->with('status', $card->name.' is in your vault.');
    }

    /** Card details the wizard needs to fill in the form and show the estimated value. */
    protected function cardData(Card $card): array
    {
        return [
            'id' => $card->id,
            'name' => $card->name,
            'set' => $card->cardSet->name,
            'number' => $card->number,
            'year' => $card->year,
            'rarity' => $card->rarity,
            'type' => $card->type,
            'language' => $card->language,
            'image' => $card->image_url,
            'meta' => $card->meta,
            'prices' => (object) Pricing::grades($card->id),
        ];
    }

    /** Use the catalog card from the lookup, or find / create one from the typed details. */
    protected function resolveCard(array $data): Card
    {
        if (! empty($data['card_id'])) {
            $card = Card::find($data['card_id']);
            if ($card && strcasecmp($card->name, trim($data['card_name'])) === 0) {
                return $card;
            }
        }

        $setName = trim($data['set_name']);
        $set = CardSet::where('name', $setName)->first();
        if (! $set) {
            $slug = Str::slug($setName) ?: 'set';
            $base = $slug;
            $n = 2;
            while (CardSet::where('slug', $slug)->exists()) {
                $slug = $base.'-'.$n++;
            }
            $set = CardSet::create(['name' => $setName, 'slug' => $slug, 'symbol' => 'set-genesis-vault.svg', 'year' => $data['year'] ?? null]);
        }

        return Card::firstOrCreate(
            ['card_set_id' => $set->id, 'name' => trim($data['card_name']), 'number' => $data['number'] ?? null],
            [
                'rarity' => $data['rarity'] ?? null,
                'type' => $data['type'] ?? null,
                'year' => $data['year'] ?? null,
                'language' => $data['language'],
            ]
        );
    }
}
