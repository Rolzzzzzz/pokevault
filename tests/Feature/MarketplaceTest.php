<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Offer;
use App\Models\WishlistItem;
use App\Services\Portfolio;
use App\Services\Pricing;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    private function offer(array $extra = []): array
    {
        return array_merge(['amount' => 90, 'expires_in' => '48', 'shipping' => 'Tracked and insured', 'message' => 'Deal?'], $extra);
    }

    public function test_listing_a_card_puts_it_on_the_marketplace_and_alerts_wishlists(): void
    {
        [$ken, $jun, $dimas] = [$this->user('ken'), $this->user('jun'), $this->user('dimas')];
        $item = $this->vaultItem($ken, $this->card('Charizard', '4/102'));
        WishlistItem::create(['user_id' => $jun->id, 'card_id' => $item->card_id, 'grade_key' => 'PSA 10', 'max_price' => 1000]);
        WishlistItem::create(['user_id' => $dimas->id, 'card_id' => $item->card_id, 'grade_key' => 'PSA 10', 'max_price' => 500]);

        $this->actingAs($ken)->post("/vault/{$item->id}/listing", ['price' => 990])->assertRedirect('/marketplace?tab=mine');
        $this->post("/vault/{$item->id}/listing", ['price' => 990])->assertSessionHasErrors('price'); // already listed
        $this->assertSame([1, 0], [$jun->notifications()->count(), $dimas->notifications()->count()]);

        // A lower price reaches the second wishlist
        $this->put('/listings/'.$item->activeListing()->first()->id, ['price' => 480])->assertSessionHasNoErrors();
        $this->assertSame(1, $dimas->notifications()->count());
        $this->actingAs($jun)->get('/marketplace')->assertOk()->assertSee('$480');
    }

    public function test_buying_moves_the_card_and_updates_the_price_guide(): void
    {
        [$ken, $jun] = [$this->user('ken'), $this->user('jun')];
        $item = $this->vaultItem($ken, $this->card('Charizard', '4/102'), 'PSA 10', ['notes' => 'private note', 'storage_location' => 'Safe']);
        $listing = $this->listing($item, 2000);
        $before = Pricing::value($item->card_id, 'PSA 10');

        $this->actingAs($jun)->post("/listings/{$listing->id}/buy")->assertRedirect('/vault/'.$item->id);

        $item->refresh();
        $this->assertSame([$jun->id, 2000.0, null, null], [$item->user_id, (float) $item->purchase_price, $item->notes, $item->storage_location]);
        $this->assertSame(['sold', 2000.0, $jun->id], [$listing->fresh()->status, $listing->fresh()->sold_price, $listing->fresh()->buyer_id]);
        $this->assertGreaterThan($before, Pricing::value($item->card_id, 'PSA 10'));
        $this->assertStringContainsString('was sold', $ken->notifications()->first()->data['title']);

        $this->actingAs($ken)->get('/vault/'.$item->id)->assertNotFound();
        $this->get('/marketplace?tab=mine')->assertOk()->assertSee('$2,000');
    }

    public function test_a_card_can_be_bought_only_once_and_not_by_its_seller(): void
    {
        [$ken, $jun, $mara] = [$this->user('ken'), $this->user('jun'), $this->user('mara')];
        $listing = $this->listing($this->vaultItem($ken, $this->card('Charizard', '4/102')), 900);

        $this->actingAs($ken)->post("/listings/{$listing->id}/buy")->assertSessionHasErrors('listing');
        $this->actingAs($jun)->post("/listings/{$listing->id}/buy")->assertSessionHasNoErrors();
        $this->actingAs($mara)->post("/listings/{$listing->id}/buy")->assertSessionHasErrors('listing');
        $this->assertSame($jun->id, $listing->fresh()->buyer_id);
    }

    public function test_an_accepted_trade_swaps_both_cards_and_closes_the_other_offers(): void
    {
        [$ken, $jun, $mara] = [$this->user('ken'), $this->user('jun'), $this->user('mara')];
        $item = $this->vaultItem($ken, $this->card('Charizard', '4/102'));
        $swap = $this->vaultItem($jun, $this->card('Charizard', '4/102'), 'RAW');
        $listing = $this->listing($item, 1200);

        $this->actingAs($mara)->post("/listings/{$listing->id}/offers", $this->offer(['amount' => 1000]))->assertSessionHasNoErrors();
        $this->actingAs($jun)->post("/listings/{$listing->id}/offers", $this->offer(['amount' => 950, 'trade_item_id' => $swap->id]))->assertSessionHasNoErrors();
        $offer = Offer::where('listing_id', $listing->id)->where('buyer_id', $jun->id)->first();

        $this->actingAs($jun)->post("/offers/{$offer->id}/accept")->assertNotFound(); // only the seller answers
        $this->actingAs($ken)->post("/offers/{$offer->id}/accept")->assertSessionHasNoErrors();

        $this->assertSame([$jun->id, $ken->id], [$item->fresh()->user_id, $swap->fresh()->user_id]);
        $this->assertSame('accepted', $offer->fresh()->status);
        $this->assertDatabaseHas('offers', ['listing_id' => $listing->id, 'buyer_id' => $mara->id, 'status' => 'declined']);
        $this->assertStringContainsString('someone else', $mara->notifications()->first()->data['title']);
        $this->assertStringContainsString('accepted', $jun->notifications()->first()->data['title']);

        foreach ([$ken, $jun, $mara] as $user) {
            $this->actingAs($user)->get('/marketplace?tab=offers')->assertOk();
        }
    }

    public function test_a_traded_card_stays_in_the_old_owners_value_chart_until_it_left(): void
    {
        [$alex, $rio] = [$this->user('alex'), $this->user('rio')];
        $chart = fn ($user) => Portfolio::summary($user->vaultItems()->get(), 53, $user->pastHoldings()->get());
        $offer = Offer::where('buyer_id', $rio->id)->whereNotNull('trade_item_id')->firstOrFail(); // Rio's Mew ex + $150 for Alex's Mewtwo ex
        $before = [$chart($alex), $chart($rio)];

        $this->actingAs($alex)->post("/offers/{$offer->id}/accept")->assertSessionHasNoErrors();
        Pricing::forget();

        foreach ([$alex, $rio] as $n => $user) {
            $after = $chart($user);
            $this->assertSame(array_slice($before[$n]['values'], 0, -1), array_slice($after['values'], 0, -1)); // the past stays the same
            $this->assertEqualsWithDelta($after['value'], end($after['values']), 0.01); // and the line still ends on today's total
            $this->assertNotEqualsWithDelta($before[$n]['value'], $after['value'], 1);
        }
        $this->assertDatabaseHas('past_holdings', ['user_id' => $alex->id, 'card_id' => $offer->listing->vaultItem->card_id, 'grade_key' => 'BGS 9.5', 'purchase_price' => 760, 'owned_until' => now()->toDateString()]);
        $this->actingAs($alex)->get('/vault')->assertOk();
    }

    public function test_a_new_offer_replaces_the_earlier_one(): void
    {
        $jun = $this->user('jun');
        $listing = $this->listing($this->vaultItem($this->user('ken'), $this->card('Charizard', '4/102')), 1000);

        $this->actingAs($jun)->post("/listings/{$listing->id}/offers", $this->offer(['amount' => 800]));
        $this->post("/listings/{$listing->id}/offers", $this->offer(['amount' => 850]));

        $this->assertSame([850.0], Offer::open()->where('listing_id', $listing->id)->get()->pluck('amount')->all());
    }

    public function test_offers_are_validated(): void
    {
        [$ken, $jun] = [$this->user('ken'), $this->user('jun')];
        $item = $this->vaultItem($ken, $this->card('Charizard', '4/102'));
        $listing = $this->listing($item, 1000);

        $this->actingAs($jun)->post("/listings/{$listing->id}/offers", $this->offer(['amount' => 0]))->assertSessionHasErrorsIn('offer', 'amount');
        $this->post("/listings/{$listing->id}/offers", $this->offer(['trade_item_id' => $item->id]))->assertSessionHasErrorsIn('offer', 'trade_item_id'); // not Jun's card
        $this->actingAs($ken)->post("/listings/{$listing->id}/offers", $this->offer())->assertSessionHasErrors('listing');
        $this->assertSame(0, $listing->offers()->count());
    }

    public function test_offers_can_be_declined_withdrawn_and_expire(): void
    {
        [$ken, $jun] = [$this->user('ken'), $this->user('jun')];
        $listing = $this->listing($this->vaultItem($ken, $this->card('Charizard', '4/102')), 1000);
        $make = fn (array $extra = []) => Offer::create(array_merge(['listing_id' => $listing->id, 'buyer_id' => $jun->id, 'amount' => 700, 'status' => 'pending', 'expires_at' => now()->addDay()], $extra));

        $declined = $make();
        $this->actingAs($ken)->post("/offers/{$declined->id}/decline")->assertSessionHasNoErrors();
        $this->assertSame('declined', $declined->fresh()->status);

        $withdrawn = $make();
        $this->post("/offers/{$withdrawn->id}/withdraw")->assertNotFound(); // the seller can't withdraw it
        $this->actingAs($jun)->post("/offers/{$withdrawn->id}/withdraw")->assertSessionHasNoErrors();
        $this->assertSame('withdrawn', $withdrawn->fresh()->status);

        $expired = $make(['expires_at' => now()->subHour()]);
        $this->actingAs($ken)->post("/offers/{$expired->id}/accept")->assertSessionHasErrors('offer');
        $this->assertSame('active', $listing->fresh()->status);
    }

    public function test_only_the_seller_can_change_or_cancel_a_listing(): void
    {
        [$ken, $jun] = [$this->user('ken'), $this->user('jun')];
        $listing = $this->listing($this->vaultItem($ken, $this->card('Charizard', '4/102')), 1000);

        $this->actingAs($jun)->put("/listings/{$listing->id}", ['price' => 1])->assertNotFound();
        $this->delete("/listings/{$listing->id}")->assertNotFound();
        $this->actingAs($ken)->delete("/listings/{$listing->id}")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $listing->fresh()->status);
    }

    public function test_the_owners_purchase_price_is_never_public(): void
    {
        $ken = $this->user('ken');
        $card = \App\Models\Card::create(['card_set_id' => 1, 'name' => 'Unpriced Promo', 'number' => '999', 'year' => 2026, 'language' => 'English']);
        $item = $this->vaultItem($ken, $card, 'RAW', ['purchase_price' => 4321.09, 'is_public' => true, 'notes' => 'hidden note']);
        $this->listing($item, 60);

        foreach (['/marketplace?q=unpriced', '/collectors/'.$ken->id, '/prices/'.$card->id] as $url) {
            $this->get($url)->assertOk()->assertSee('Unpriced Promo')->assertDontSee('4,321')->assertDontSee('4321')->assertDontSee('hidden note');
        }
    }

    public function test_a_public_profile_hides_private_cards(): void
    {
        $alex = $this->user('alex'); // only the listed Mewtwo is visible
        $this->get('/collectors/'.$alex->id)->assertOk()->assertSee('Mewtwo ex')->assertDontSee('Greninja ex');
    }

    public function test_wishlist_add_and_remove(): void
    {
        $jun = $this->user('jun');
        $card = $this->card('Charizard', '4/102');

        $this->actingAs($jun)->post('/wishlist', ['card_id' => $card->id, 'grade_key' => 'PSA 10', 'max_price' => 900])->assertRedirect('/marketplace?tab=wishlist');
        $this->post('/wishlist', ['card_id' => $card->id, 'grade_key' => 'PSA 10', 'max_price' => 950]);
        $wish = $jun->wishlistItems()->sole();
        $this->assertSame(950.0, (float) $wish->max_price);

        $this->actingAs($this->user('ken'))->delete('/wishlist/'.$wish->id)->assertNotFound();
        $this->actingAs($jun)->delete('/wishlist/'.$wish->id);
        $this->assertSame(0, $jun->wishlistItems()->count());
    }
}
