<?php

namespace Tests;

use App\Models\Card;
use App\Models\Listing;
use App\Models\User;
use App\Models\VaultItem;
use App\Services\Pricing;
use App\Support\Grading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

/** Every test runs on the demo data in a separate MySQL database, and is rolled back afterwards. */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function beforeRefreshingDatabase(): void
    {
        // A cached config would point the tests at the real database, which they wipe
        if (config('database.connections.mysql.database') !== 'pokevault_test') {
            throw new RuntimeException('Tests must use the pokevault_test database. Run: php artisan config:clear');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        Pricing::forget();
        $this->withoutVite();
    }

    protected function user(string $handle): User
    {
        return User::where('email', $handle.'@pokevault.test')->firstOrFail();
    }

    protected function card(string $name, string $number): Card
    {
        return Card::where('name', $name)->where('number', $number)->firstOrFail();
    }

    /** A new card in someone's vault. $key is "PSA 10" or "RAW". */
    protected function vaultItem(User $owner, Card $card, string $key = 'PSA 10', array $extra = []): VaultItem
    {
        [$grader, $grade] = $key === 'RAW' ? [null, null] : explode(' ', $key);

        return VaultItem::create(array_merge([
            'user_id' => $owner->id, 'card_id' => $card->id, 'grader' => $grader, 'grade' => $grade,
            'grade_label' => $grader ? Grading::label($grader, (float) $grade) : null,
            'condition' => $grader ? null : 'NM', 'purchase_price' => 100, 'fees' => 0, 'track_price' => true, 'is_public' => false,
        ], $extra));
    }

    protected function listing(VaultItem $item, float $price): Listing
    {
        return Listing::create(['vault_item_id' => $item->id, 'seller_id' => $item->user_id, 'price' => $price, 'status' => 'active']);
    }
}
