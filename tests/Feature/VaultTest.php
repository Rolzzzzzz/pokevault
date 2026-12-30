<?php

namespace Tests\Feature;

use App\Models\Card;
use App\Models\Listing;
use App\Models\VaultItem;
use App\Services\Portfolio;
use App\Support\Chart;
use App\Support\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VaultTest extends TestCase
{
    private function form(array $extra = []): array
    {
        return array_merge([
            'grader' => 'PSA', 'grade' => '10', 'cert_number' => '90412233', 'card_name' => 'Charizard', 'set_name' => 'Celebration Classic',
            'number' => '4/102', 'year' => 2026, 'language' => 'English', 'purchase_price' => 900, 'fees' => 20, 'track_price' => 1,
        ], $extra);
    }

    public function test_cert_lookup_finds_a_slab(): void
    {
        $this->actingAs($this->user('alex'));

        $this->getJson('/vault/lookup?grader=PSA&cert=90412233')->assertOk()->assertJsonPath('card.name', 'Articuno')->assertJsonPath('already_owned', false);
        $this->getJson('/vault/lookup?grader=PSA&cert=84239017')->assertOk()->assertJsonPath('already_owned', true);
        $this->getJson('/vault/lookup?grader=PSA&cert=000')->assertNotFound()->assertJsonPath('found', false);
    }

    public function test_catalog_search_returns_cards_with_prices(): void
    {
        $this->actingAs($this->user('alex'));

        $cards = $this->getJson('/vault/search?q=charizard')->assertOk()->json('cards');
        $this->assertSame('Charizard', $cards[0]['name']);
        $this->assertArrayHasKey('PSA 10', $cards[0]['prices']);
        $this->getJson('/vault/search?q=%25%25')->assertOk()->assertJsonCount(0, 'cards'); // % is text, not a wildcard
    }

    public function test_a_graded_card_with_photos_is_added(): void
    {
        Storage::fake('public');
        $alex = $this->user('alex');
        $card = $this->card('Charizard', '4/102');

        $this->actingAs($alex)->post('/vault', $this->form(['card_id' => $card->id, 'front_photo' => UploadedFile::fake()->image('front.jpg', 600, 840)]))
            ->assertSessionHasNoErrors();

        $item = $alex->vaultItems()->latest('id')->first();
        $this->assertSame([$card->id, 'PSA 10', 920.0], [$item->card_id, $item->grade_key, (float) $item->purchase_price + $item->fees]);
        Storage::disk('public')->assertExists($item->front_image);
        $this->get('/vault/'.$item->id)->assertOk()->assertSee('Charizard');
    }

    public function test_a_price_too_large_for_the_database_is_refused(): void
    {
        $alex = $this->user('alex');
        $item = $alex->vaultItems()->first();
        $huge = ['purchase_price' => 99999999999, 'fees' => 99999999999, 'price_alert' => 99999999999];

        $this->actingAs($alex)->post('/vault', $this->form($huge))->assertSessionHasErrors(array_keys($huge));
        $this->put('/vault/'.$item->id, $huge)->assertSessionHasErrors(array_keys($huge));
        $this->post('/wishlist', ['card_id' => $item->card_id, 'max_price' => 99999999999])->assertSessionHasErrors('max_price');
    }

    public function test_chart_axis_labels_are_all_different(): void
    {
        $this->assertSame(['$38.4k', '$20k', '$900', '$0'], Format::ticks([38400, 20000, 900, 0]));
        $this->assertSame(['$1.17k', '$1.12k', '$1.08k', '$1.04k'], Format::ticks([1170, 1120, 1080, 1040]));
        $this->assertSame(['$5.10', '$5.00', '$4.90', '$4.80'], Format::ticks([5.1, 5, 4.9, 4.8]));
        $this->assertCount(4, array_unique(Format::ticks(Chart::make([0, 0])['ticks'])));
    }

    public function test_a_card_outside_the_catalog_can_be_typed_in(): void
    {
        $alex = $this->user('alex');

        $this->actingAs($alex)->post('/vault', $this->form(['grader' => 'RAW', 'grade' => null, 'cert_number' => null, 'condition' => 'LP',
            'card_name' => 'Snorlax', 'set_name' => 'Jungle', 'number' => '11/64']))->assertSessionHasNoErrors();

        $item = $alex->vaultItems()->latest('id')->first();
        $this->assertSame(['Snorlax', 'Jungle', 'RAW'], [$item->card->name, $item->card->cardSet->name, $item->grade_key]);
        $this->assertSame(900.0, (float) $item->market_value); // no guide price yet, so it counts at what was paid
        $this->get('/vault/'.$item->id)->assertOk();
        $this->get('/prices/'.$item->card_id)->assertOk();
        $this->get('/vault')->assertOk();
    }

    public function test_the_form_explains_what_is_missing(): void
    {
        $before = VaultItem::count();

        $this->actingAs($this->user('alex'))->post('/vault', $this->form(['grade' => null, 'card_name' => '', 'purchase_price' => -5, 'purchased_at' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors(['grade', 'card_name', 'purchase_price', 'purchased_at']);
        $this->assertSame($before, VaultItem::count());
    }

    public function test_a_wrong_card_id_does_not_attach_another_card(): void
    {
        $alex = $this->user('alex');
        $wrong = $this->card('Charizard', '4/102');

        $this->actingAs($alex)->post('/vault', $this->form(['card_id' => $wrong->id, 'card_name' => 'Pikachu Promo']))->assertSessionHasNoErrors();
        $this->assertSame('Pikachu Promo', $alex->vaultItems()->latest('id')->first()->card->name);
    }

    public function test_only_the_owner_can_open_change_or_delete_a_card(): void
    {
        $item = $this->user('alex')->vaultItems()->first();
        $this->actingAs($this->user('ken'));

        $this->get('/vault/'.$item->id)->assertNotFound();
        $this->get('/vault/'.$item->id.'/edit')->assertNotFound();
        $this->put('/vault/'.$item->id, ['purchase_price' => 1])->assertNotFound();
        $this->delete('/vault/'.$item->id)->assertNotFound();
        $this->post('/vault/'.$item->id.'/listing', ['price' => 5])->assertNotFound();
    }

    public function test_removing_a_card_closes_its_listing_and_the_offers_that_used_it(): void
    {
        $alex = $this->user('alex');
        $listed = Listing::active()->where('seller_id', $alex->id)->first();
        $offered = $alex->vaultItems()->whereHas('card', fn ($q) => $q->where('name', 'Espeon'))->first();

        $this->actingAs($alex)->delete('/vault/'.$listed->vault_item_id)->assertRedirect('/vault');
        $this->delete('/vault/'.$offered->id)->assertRedirect('/vault');

        $this->assertSame('cancelled', $listed->fresh()->status);
        $this->assertDatabaseMissing('offers', ['listing_id' => $listed->id, 'status' => 'pending']);
        $this->assertDatabaseHas('offers', ['trade_item_id' => $offered->id, 'status' => 'withdrawn']);
        $this->get('/vault/'.$offered->id)->assertNotFound();
        $this->get('/marketplace?tab=offers')->assertOk();
    }

    public function test_a_new_card_only_changes_the_value_chart_from_the_day_it_was_bought(): void
    {
        $alex = $this->user('alex');
        $summary = fn (int $weeks) => Portfolio::summary($alex->vaultItems()->with('card')->get(), $weeks);
        $before = [5 => $summary(5), 13 => $summary(13), 53 => $summary(53)];

        $today = $this->vaultItem($alex, $this->card('Charizard', '4/102'), 'PSA 10', ['purchased_at' => now()->toDateString()]);
        $this->assertGreaterThan(0, $today->guide_price);

        foreach ($before as $weeks => $old) {
            $new = $summary($weeks);
            $this->assertSame(array_slice($old['values'], 0, -1), array_slice($new['values'], 0, -1)); // the past stays the same
            $this->assertEqualsWithDelta(end($old['values']) + $today->guide_price, end($new['values']), 0.01);
            $this->assertEqualsWithDelta($new['value'], end($new['values']), 0.01); // the line ends on the total shown above it
            $this->assertEqualsWithDelta($old['monthChange'] + $today->guide_price, $new['monthChange'], 0.01);
        }

        // A card bought ten days ago shows up on that exact day
        $base = $summary(5)['values'];
        $this->vaultItem($alex, $this->card('Charizard', '4/102'), 'PSA 10', ['purchased_at' => now()->subDays(10)->toDateString()]);
        $added = array_map(fn ($new, $old) => $new - $old, $summary(5)['values'], $base);
        $this->assertSame(0.0, max(array_slice($added, 0, -11)));
        $this->assertGreaterThan(0, min(array_slice($added, -11)));
    }

    public function test_a_card_without_a_purchase_date_counts_from_the_day_it_was_added(): void
    {
        $item = $this->vaultItem($this->user('alex'), $this->card('Charizard', '4/102'));

        $this->assertTrue($item->ownedOn(now()));
        $this->assertFalse($item->ownedOn(now()->subDay()));
    }

    public function test_the_value_chart_starts_at_zero_and_never_shows_a_negative_amount(): void
    {
        $chart = Chart::make([0, 0, 0, 1280, 1300], 300);

        $this->assertSame(0.0, end($chart['ticks']));
        preg_match_all('/[\d.-]+ ([\d.-]+)/', $chart['line'], $points);
        $this->assertLessThanOrEqual(300, max(array_map('floatval', $points[1]))); // no dip below the $0 line before the jump
    }

    public function test_a_price_alert_is_sent_once(): void
    {
        $alex = $this->user('alex');
        $item = $this->vaultItem($alex, $this->card('Charizard', '4/102'));
        $value = $item->guide_price;
        $before = $alex->notifications()->count();

        $this->actingAs($alex)->put('/vault/'.$item->id, ['purchase_price' => 100, 'price_alert' => $value + 50, 'track_price' => 1]);
        $this->assertSame($before, $alex->notifications()->count());

        $this->put('/vault/'.$item->id, ['purchase_price' => 100, 'price_alert' => $value - 50, 'track_price' => 1]);
        $this->put('/vault/'.$item->id, ['purchase_price' => 101, 'price_alert' => $value - 50, 'track_price' => 1]);
        $this->assertSame($before + 1, $alex->notifications()->count());
    }
}
