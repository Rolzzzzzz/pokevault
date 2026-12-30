<?php

namespace Database\Seeders;

use App\Models\Card;
use App\Models\CardSet;
use App\Models\Certification;
use App\Models\Listing;
use App\Models\Offer;
use App\Models\PastHolding;
use App\Models\User;
use App\Models\VaultItem;
use App\Models\WishlistItem;
use App\Services\Alerts;
use App\Services\Pricing;
use App\Support\Catalog;
use App\Support\Grading;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo data: catalog (card photos from the 30th Celebration zip), 52 weeks of prices,
 * sales history, collectors, vault items, listings, offers and a wishlist.
 * Prices, cert numbers and sellers are sample data only.
 */
class PokeVaultSeeder extends Seeder
{
    protected const WEEKS = 53;

    /** slug => [name, set, number, rarity, type] */
    protected array $catalog = [
        'charizard-classic' => ['Charizard', 'classic', '4/102', 'classic', 'Fire'],
        'jirachi-ex-sir' => ['Jirachi ex', '30th', '155', 'sir', 'Metal'],
        'mewtwo-ex-sir' => ['Mewtwo ex', '30th', '151', 'sir', 'Psychic'],
        'greninja-ex-sir' => ['Greninja ex', '30th', '148', 'sir', 'Water'],
        'sylveon-ex-sir' => ['Sylveon ex', '30th', '153', 'sir', 'Psychic'],
        'gengar-ex-sir' => ['Gengar ex', '30th', '154', 'sir', 'Darkness'],
        'salamence-ex-sir' => ['Salamence ex', '30th', '156', 'sir', 'Dragon'],
        'mew-ex-sir' => ['Mew ex', '30th', '152', 'sir', 'Psychic'],
        'fuecoco-ex-sir' => ['Fuecoco ex', '30th', '147', 'sir', 'Fire'],
        'gholdengo-ir' => ['Gholdengo', '30th', '142', 'ir', 'Metal'],
        'articuno-ir' => ['Articuno', '30th', '132', 'ir', 'Water'],
        'lapras-ir' => ['Lapras', '30th', '131', 'ir', 'Water'],
        'zorua-ir' => ['Hisuian Zorua', '30th', '145', 'ir', 'Colorless'],
        'umbreon-ex' => ['Umbreon ex', '30th', '092', 'double', 'Darkness'],
        'pikachu' => ['Pikachu', '30th', null, null, 'Lightning'],
        'lugia-classic' => ['Lugia', 'classic', null, 'classic', 'Colorless'],
        'espeon' => ['Espeon', '30th', null, 'common', 'Psychic'],

        // Rest of the anniversary set
        'pikachu-ex-149' => ['Pikachu ex', '30th', '149', 'sir', 'Lightning'],
        'pikachu-ex-150' => ['Pikachu ex', '30th', '150', 'sir', 'Lightning'],
        'mewtwo-ex-157' => ['Mewtwo ex', '30th', '157', 'secret', 'Psychic'],
        'mew-ex-158' => ['Mew ex', '30th', '158', 'secret', 'Psychic'],
        'alolan-exeggutor-ir' => ['Alolan Exeggutor', '30th', '129', 'ir', 'Grass'],
        'moltres-ir' => ['Moltres', '30th', '130', 'ir', 'Fire'],
        'zapdos-ir' => ['Zapdos', '30th', '133', 'ir', 'Lightning'],
        'toxtricity-ir' => ['Toxtricity', '30th', '134', 'ir', 'Lightning'],
        'morpeko-ir' => ['Morpeko', '30th', '135', 'ir', 'Lightning'],
        'drifloon-ir' => ['Drifloon', '30th', '136', 'ir', 'Psychic'],
        'chandelure-ir' => ['Chandelure', '30th', '137', 'ir', 'Psychic'],
        'lycanroc-ir' => ['Lycanroc', '30th', '138', 'ir', 'Fighting'],
        'alolan-meowth-ir' => ['Alolan Meowth', '30th', '139', 'ir', 'Darkness'],
        'scraggy-ir' => ['Scraggy', '30th', '140', 'ir', 'Darkness'],
        'galarian-meowth-ir' => ['Galarian Meowth', '30th', '141', 'ir', 'Metal'],
        'kommo-o-ir' => ['Kommo-o', '30th', '143', 'ir', 'Dragon'],
        'meowth-ir' => ['Meowth', '30th', '144', 'ir', 'Colorless'],
        'maushold-ir' => ['Maushold', '30th', '146', 'ir', 'Colorless'],
        'fuecoco-ex' => ['Fuecoco ex', '30th', '015', 'double', 'Fire'],
        'greninja-ex' => ['Greninja ex', '30th', '021', 'double', 'Water'],
        'mewtwo-ex' => ['Mewtwo ex', '30th', '064', 'double', 'Psychic'],
        'mew-ex' => ['Mew ex', '30th', '066', 'double', 'Psychic'],
        'espeon-ex' => ['Espeon ex', '30th', '070', 'double', 'Psychic'],
        'sylveon-ex' => ['Sylveon ex', '30th', '071', 'double', 'Psychic'],
        'gengar-ex' => ['Gengar ex', '30th', '090', 'double', 'Darkness'],
        'jirachi-ex' => ['Jirachi ex', '30th', '102', 'double', 'Metal'],
        'salamence-ex' => ['Salamence ex', '30th', '109', 'double', 'Dragon'],
        'reshiram' => ['Reshiram', '30th', '014', 'rare', 'Fire'],
        'palkia' => ['Palkia', '30th', '020', 'rare', 'Water'],
        'zekrom' => ['Zekrom', '30th', '056', 'rare', 'Lightning'],
        'victini' => ['Victini', '30th', '013', 'common', 'Fire'],
        'zeraora' => ['Zeraora', '30th', '057', 'common', 'Lightning'],
        'marill' => ['Marill', '30th', '067', 'common', 'Psychic'],
        'nidorina' => ['Nidorina', '30th', '088', 'common', 'Darkness'],
        'umbreon' => ['Umbreon', '30th', '091', 'common', 'Darkness'],
        'kangaskhan' => ['Kangaskhan', '30th', '114', 'common', 'Colorless'],
        'eevee-117' => ['Eevee', '30th', '117', 'common', 'Colorless'],
        'eevee-118' => ['Eevee', '30th', '118', 'common', 'Colorless'],

        // Classic reprints
        'pikachu-classic' => ['Pikachu', 'classic', '58/102', 'classic', 'Lightning'],
        'dark-tyranitar-classic' => ['Dark Tyranitar', 'classic', '19/109', 'classic', 'Darkness'],
        'gengar-classic' => ['Gengar', 'classic', '94/102', 'classic', 'Psychic'],
        'rayquaza-ex-classic' => ['Rayquaza EX', 'classic', '85/124', 'classic', 'Dragon'],
        'raikou-classic' => ['Raikou', 'classic', '050/185', 'classic', 'Lightning'],
        'pikachu-zekrom-gx-classic' => ['Pikachu & Zekrom GX', 'classic', '33/181', 'classic', 'Lightning'],
        'solgaleo-gx-classic' => ['Solgaleo GX', 'classic', '89/149', 'classic', 'Metal'],
        'magikarp-classic' => ['Magikarp', 'classic', '203/193', 'classic', 'Water'],
        'scizor-ex-classic' => ['Scizor ex', 'classic', '108/115', 'classic', 'Metal'],
        'uxie-classic' => ['Uxie', 'classic', '43/146', 'classic', 'Psychic'],
        'misty-classic' => ['Misty', 'classic', '18/132', 'classic', null],
    ];

    /** Current market price per grade key */
    protected array $prices = [
        'charizard-classic' => ['PSA 10' => 1280, 'PSA 9' => 640, 'RAW' => 210],
        'jirachi-ex-sir' => ['CGC 10' => 640, 'PSA 10' => 690, 'RAW' => 95],
        'mewtwo-ex-sir' => ['BGS 9.5' => 910, 'PSA 10' => 980, 'RAW' => 120],
        'greninja-ex-sir' => ['PSA 10' => 720, 'RAW' => 88],
        'sylveon-ex-sir' => ['PSA 9' => 385, 'PSA 10' => 615, 'RAW' => 70],
        'gengar-ex-sir' => ['CGC 9' => 340, 'PSA 10' => 560, 'BGS 10' => 1150, 'RAW' => 64],
        'salamence-ex-sir' => ['PSA 9' => 310, 'PSA 10' => 640, 'RAW' => 55],
        'mew-ex-sir' => ['CGC 10' => 600, 'PSA 10' => 640, 'RAW' => 72],
        'fuecoco-ex-sir' => ['BGS 9.5' => 255, 'RAW' => 40],
        'gholdengo-ir' => ['PSA 10' => 140, 'RAW' => 22],
        'articuno-ir' => ['PSA 10' => 134, 'RAW' => 26],
        'lapras-ir' => ['RAW' => 38, 'PSA 10' => 150],
        'zorua-ir' => ['RAW' => 24.5, 'PSA 10' => 110],
        'umbreon-ex' => ['RAW' => 31, 'PSA 10' => 120, 'CGC 9.5' => 96],
        'pikachu' => ['RAW' => 6.8, 'PSA 10' => 45],
        'lugia-classic' => ['PSA 10' => 465, 'RAW' => 90],
        'espeon' => ['RAW' => 4.5],

        'pikachu-ex-149' => ['PSA 10' => 890, 'PSA 9' => 420, 'RAW' => 165],
        'pikachu-ex-150' => ['PSA 10' => 845, 'CGC 10' => 780, 'RAW' => 158],
        'mewtwo-ex-157' => ['PSA 10' => 1120, 'BGS 9.5' => 930, 'RAW' => 240],
        'mew-ex-158' => ['PSA 10' => 1060, 'CGC 9.5' => 610, 'RAW' => 225],
        'alolan-exeggutor-ir' => ['PSA 10' => 88, 'RAW' => 14],
        'moltres-ir' => ['PSA 10' => 142, 'RAW' => 28],
        'zapdos-ir' => ['PSA 10' => 156, 'RAW' => 31],
        'toxtricity-ir' => ['PSA 10' => 96, 'RAW' => 17],
        'morpeko-ir' => ['PSA 10' => 82, 'RAW' => 12.5],
        'drifloon-ir' => ['PSA 10' => 105, 'RAW' => 19],
        'chandelure-ir' => ['PSA 10' => 118, 'CGC 9.5' => 64, 'RAW' => 21],
        'lycanroc-ir' => ['PSA 10' => 90, 'RAW' => 15],
        'alolan-meowth-ir' => ['PSA 10' => 112, 'RAW' => 20],
        'scraggy-ir' => ['PSA 10' => 74, 'RAW' => 11],
        'galarian-meowth-ir' => ['PSA 10' => 108, 'RAW' => 18.5],
        'kommo-o-ir' => ['PSA 10' => 79, 'RAW' => 12],
        'meowth-ir' => ['PSA 10' => 128, 'RAW' => 24],
        'maushold-ir' => ['PSA 10' => 94, 'RAW' => 16],
        'fuecoco-ex' => ['PSA 10' => 42, 'RAW' => 5.5],
        'greninja-ex' => ['PSA 10' => 68, 'RAW' => 9],
        'mewtwo-ex' => ['PSA 10' => 76, 'RAW' => 11],
        'mew-ex' => ['PSA 10' => 71, 'RAW' => 10.5],
        'espeon-ex' => ['PSA 10' => 66, 'RAW' => 9.5],
        'sylveon-ex' => ['PSA 10' => 62, 'RAW' => 8.5],
        'gengar-ex' => ['PSA 10' => 84, 'RAW' => 13],
        'jirachi-ex' => ['PSA 10' => 48, 'RAW' => 6.5],
        'salamence-ex' => ['PSA 10' => 44, 'RAW' => 6],
        'reshiram' => ['PSA 10' => 32, 'RAW' => 3.2],
        'palkia' => ['PSA 10' => 30, 'RAW' => 2.9],
        'zekrom' => ['PSA 10' => 33, 'RAW' => 3.4],
        'victini' => ['RAW' => 1.8],
        'zeraora' => ['RAW' => 1.6],
        'marill' => ['RAW' => 2.1],
        'nidorina' => ['RAW' => 1.2],
        'umbreon' => ['PSA 10' => 38, 'RAW' => 5.2],
        'kangaskhan' => ['RAW' => 1.4],
        'eevee-117' => ['PSA 10' => 29, 'RAW' => 3.8],
        'eevee-118' => ['PSA 10' => 31, 'RAW' => 4.1],
        'pikachu-classic' => ['PSA 10' => 540, 'PSA 9' => 215, 'RAW' => 78],
        'dark-tyranitar-classic' => ['PSA 10' => 230, 'RAW' => 41],
        'gengar-classic' => ['PSA 10' => 385, 'CGC 9.5' => 210, 'RAW' => 66],
        'rayquaza-ex-classic' => ['PSA 10' => 310, 'RAW' => 52],
        'raikou-classic' => ['PSA 10' => 95, 'RAW' => 14],
        'pikachu-zekrom-gx-classic' => ['PSA 10' => 280, 'BGS 9.5' => 235, 'RAW' => 48],
        'solgaleo-gx-classic' => ['PSA 10' => 88, 'RAW' => 13],
        'magikarp-classic' => ['PSA 10' => 420, 'RAW' => 84],
        'scizor-ex-classic' => ['PSA 10' => 165, 'RAW' => 27],
        'uxie-classic' => ['PSA 10' => 72, 'RAW' => 11],
        'misty-classic' => ['PSA 10' => 140, 'RAW' => 23],
    ];

    protected array $cards = [];

    protected array $walks = [];

    public function run(): void
    {
        mt_srand(30);

        // ---------- sets & catalog ----------
        $sets = [
            '30th' => CardSet::create(['name' => '30th Celebration', 'slug' => '30th-celebration', 'symbol' => 'set-ember-crown.svg', 'year' => 2026]),
            'classic' => CardSet::create(['name' => 'Celebration Classic', 'slug' => 'celebration-classic', 'symbol' => 'set-genesis-vault.svg', 'year' => 2026]),
        ];
        foreach ($this->catalog as $slug => [$name, $set, $number, $rarity, $type]) {
            $this->cards[$slug] = Card::create([
                'card_set_id' => $sets[$set]->id,
                'name' => $name,
                'number' => $number,
                'rarity' => $rarity,
                'type' => $type,
                'image' => 'images/cards/'.$slug.'.webp',
                'year' => 2026,
                'language' => 'English',
            ]);
        }

        // ---------- weekly price history ----------
        $rows = [];
        foreach ($this->prices as $slug => $keys) {
            foreach ($keys as $key => $end) {
                $growth = mt_rand(-8, 32) / 100;
                $walk = $this->walk($end / (1 + $growth), $end, static::WEEKS, 0.025);
                $this->walks[$slug][$key] = $walk;
                foreach ($walk as $i => $price) {
                    $rows[] = [
                        'card_id' => $this->cards[$slug]->id,
                        'grade_key' => $key,
                        'price' => round($price, 2),
                        'recorded_on' => now()->startOfDay()->subWeeks(static::WEEKS - 1 - $i)->toDateString(),
                    ];
                }
            }
        }
        foreach (array_chunk($rows, 400) as $chunk) {
            DB::table('price_points')->insert($chunk);
        }

        // ---------- sales history ----------
        $sales = [];
        foreach ($this->walks as $slug => $keys) {
            foreach ($keys as $key => $walk) {
                for ($n = 0; $n < 6; $n++) {
                    $daysAgo = mt_rand(1, 85);
                    $base = $walk[max(0, static::WEEKS - 1 - intdiv($daysAgo, 7))];
                    $sales[] = [
                        'card_id' => $this->cards[$slug]->id,
                        'grade_key' => $key,
                        'price' => round($base * (1 + mt_rand(-35, 35) / 1000), 2),
                        'source' => Catalog::SOURCES[mt_rand(0, 2)],
                        'sold_at' => now()->subDays($daysAgo)->setTime(mt_rand(9, 22), mt_rand(0, 59))->toDateTimeString(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
        }
        foreach (array_chunk($sales, 300) as $chunk) {
            DB::table('sales')->insert($chunk);
        }

        // ---------- collectors ----------
        $alex = User::create(['name' => 'Alex Tan', 'email' => 'alex@pokevault.test', 'password' => 'password', 'avatar' => 'images/avatars/avatar-1.svg', 'email_verified_at' => now()]);
        $u = [];
        foreach ([
            'mara' => ['Mara K.', 3], 'rio' => ['Rio Hartono', 4], 'jun' => ['Jun Park', 2],
            'sasha' => ['Sasha W.', 5], 'dimas' => ['Dimas P.', 6], 'ken' => ['Ken Ito', 1],
        ] as $handle => [$name, $avatar]) {
            $u[$handle] = User::create([
                'name' => $name,
                'email' => $handle.'@pokevault.test',
                'password' => 'password',
                'avatar' => 'images/avatars/avatar-'.$avatar.'.svg',
                'email_verified_at' => now(),
            ]);
        }

        // Joined on different dates, before their first purchase
        $alex->forceFill(['bio' => 'Slabs from the 30th anniversary set, plus the Classic reprints I had as a kid.', 'created_at' => now()->subMonths(11)])->save();
        foreach (array_values($u) as $i => $collector) {
            $collector->forceFill(['created_at' => now()->subMonths(8 + $i)])->save();
        }

        // ---------- Alex's vault ----------
        $charizard = $this->item($alex, 'charizard-classic', 'PSA', 10, '84239017', 1050, 31.5, 210, 'Slabline Auctions', 'Box A, row 3', [
            'notes' => 'Centering looks perfect under the loupe. Keep for the full Classic run.', 'price_alert' => 1400, 'finish' => 'Holo',
        ]);
        $mewtwo = $this->item($alex, 'mewtwo-ex-sir', 'BGS', 9.5, '0012447109', 760, 24, 160, 'CardHarbor', 'Box A, row 1');
        $greninja = $this->item($alex, 'greninja-ex-sir', 'PSA', 10, '90371266', 640, 18, 175, 'PokéVault Market', 'Box A, row 2');
        $this->item($alex, 'jirachi-ex-sir', 'CGC', 10, '4120887301', 655, 20, 130, 'CardHarbor', 'Box A, row 2');
        $this->item($alex, 'sylveon-ex-sir', 'PSA', 9, '71820455', 330, 12, 120, 'Slabline Auctions', 'Box B, row 1');
        $gengar = $this->item($alex, 'gengar-ex-sir', 'CGC', 9, '3988114020', 360, 14, 95, 'PokéVault Market', 'Box B, row 1');
        $this->item($alex, 'lapras-ir', null, null, null, 30, 0, 80, 'Local card shop', 'Binder 1');
        $this->item($alex, 'umbreon-ex', null, null, null, 34, 0, 75, 'Booster pack', 'Binder 1');
        $this->item($alex, 'zorua-ir', null, null, null, 18, 0, 60, 'Booster pack', 'Binder 1');
        $this->item($alex, 'pikachu', null, null, null, 5, 0, 40, 'Booster pack', 'Binder 2');
        $espeon = $this->item($alex, 'espeon', null, null, null, 3, 0, 30, 'Booster pack', 'Binder 2');
        $this->item($alex, 'fuecoco-ex-sir', null, null, null, 25, 0, 21, 'Local card shop', 'Binder 2', ['condition' => 'LP']);

        // ---------- other collectors + marketplace ----------
        $salamence = $this->item($u['mara'], 'salamence-ex-sir', 'PSA', 9, '66012938', 280, 10, 140, 'CardHarbor', null);
        $mew = $this->item($u['rio'], 'mew-ex-sir', 'CGC', 10, '4120991755', 520, 18, 150, 'Slabline Auctions', null);
        $lugia = $this->item($u['jun'], 'lugia-classic', 'PSA', 10, '51177302', 400, 15, 200, 'Slabline Auctions', null);
        $junPika = $this->item($u['jun'], 'pikachu', null, null, null, 4, 0, 50, 'Booster pack', null);
        $fuecoco = $this->item($u['sasha'], 'fuecoco-ex-sir', 'BGS', 9.5, '0012553081', 220, 9, 90, 'CardHarbor', null);
        $sylveon10 = $this->item($u['sasha'], 'sylveon-ex-sir', 'PSA', 10, '70114455', 540, 16, 110, 'PokéVault Market', null);
        $gholdengo = $this->item($u['dimas'], 'gholdengo-ir', 'PSA', 10, '77340126', 110, 6, 100, 'CardHarbor', null);
        $kenZard = $this->item($u['ken'], 'charizard-classic', 'PSA', 10, '84230055', 1100, 30, 190, 'Slabline Auctions', null);
        $this->item($u['ken'], 'gengar-ex-sir', 'PSA', 10, '81100293', 480, 14, 70, 'CardHarbor', null);
        $pikaParade = $this->item($u['ken'], 'pikachu-ex-149', 'PSA', 10, '92004471', 760, 22, 65, 'Slabline Auctions', null);
        $mewtwoGold = $this->item($u['mara'], 'mewtwo-ex-157', 'BGS', 9.5, '0012880416', 840, 26, 58, 'Slabline Auctions', null);
        $zapdos = $this->item($u['rio'], 'zapdos-ir', 'PSA', 10, '91550238', 120, 8, 44, 'CardHarbor', null);
        $basePika = $this->item($u['sasha'], 'pikachu-classic', 'PSA', 9, '68810925', 180, 9, 120, 'Slabline Auctions', null);
        $magikarp = $this->item($u['dimas'], 'magikarp-classic', null, null, null, 60, 0, 35, 'Booster pack', null);
        $meowth = $this->item($u['jun'], 'meowth-ir', null, null, null, 15, 0, 28, 'Booster pack', null);
        $rayquaza = $this->item($u['mara'], 'rayquaza-ex-classic', 'PSA', 10, '73390164', 260, 11, 90, 'CardHarbor', null);
        $umbreonRaw = $this->item($u['ken'], 'umbreon', null, null, null, 4, 0, 20, 'Booster pack', null);
        $chandelure = $this->item($u['rio'], 'chandelure-ir', 'CGC', 9.5, '4121003348', 55, 6, 40, 'CardHarbor', null);
        $classicGengar = $this->item($u['dimas'], 'gengar-classic', 'PSA', 10, '75528831', 330, 12, 80, 'Slabline Auctions', null);

        $list = fn (VaultItem $item, float $price, int $daysAgo) => Listing::forceCreate([
            'vault_item_id' => $item->id, 'seller_id' => $item->user_id, 'price' => $price, 'status' => 'active',
            'created_at' => now()->subDays($daysAgo), 'updated_at' => now()->subDays($daysAgo),
        ]);
        $list($salamence, 298, 1);
        $list($mew, 585, 2);
        $list($lugia, 455, 3);
        $list($fuecoco, 265, 4);
        $gholdengoListing = $list($gholdengo, 142, 5);
        $list($kenZard, 1320, 6);
        $list($sylveon10, 615, 2);
        $list($junPika, 6.80, 7);
        $list($pikaParade, 899, 1);
        $list($mewtwoGold, 945, 2);
        $list($zapdos, 149, 3);
        $list($basePika, 220, 4);
        $list($magikarp, 82, 5);
        $list($meowth, 22.50, 6);
        $list($rayquaza, 319, 8);
        $list($umbreonRaw, 5, 9);
        $alexListing = $list($mewtwo, 950, 3);

        // ---------- finished deals, so profiles and "My listings" have a history ----------
        $sold = function (VaultItem $item, User $seller) {
            $on = $item->purchased_at->copy()->setTime(14, 20);
            $item->update(['purchased_from' => 'PokéVault Market']);
            Listing::forceCreate([
                'vault_item_id' => $item->id, 'seller_id' => $seller->id, 'buyer_id' => $item->user_id,
                'price' => $item->purchase_price, 'sold_price' => $item->purchase_price, 'status' => 'sold',
                'sold_at' => $on, 'created_at' => $on->copy()->subDays(4), 'updated_at' => $on,
            ]);
            PastHolding::create([
                'user_id' => $seller->id, 'card_id' => $item->card_id, 'grade_key' => $item->grade_key,
                'purchase_price' => round($item->purchase_price * 0.9, 2),
                'owned_from' => $on->copy()->subDays(75), 'owned_until' => $on,
            ]);
        };
        $sold($greninja, $u['ken']);
        $sold($gengar, $u['rio']);
        $sold($sylveon10, $u['mara']);
        $sold($chandelure, $alex);
        $sold($classicGengar, $u['sasha']);
        $sold($zapdos, $u['ken']);
        $sold($rayquaza, $u['jun']);
        $sold($basePika, $u['dimas']);

        // ---------- offers ----------
        Offer::create([
            'listing_id' => $alexListing->id, 'buyer_id' => $u['rio']->id, 'trade_item_id' => $mew->id, 'amount' => 150,
            'message' => 'Straight swap for my Mew ex plus $150 cash? Both slabs are clean.', 'expires_at' => now()->addHours(21),
        ]);
        Offer::create([
            'listing_id' => $alexListing->id, 'buyer_id' => $u['mara']->id, 'amount' => 880,
            'message' => 'Would you take $880? Can pay today.', 'expires_at' => now()->addDays(2),
        ]);
        Offer::create([
            'listing_id' => $gholdengoListing->id, 'buyer_id' => $alex->id, 'trade_item_id' => $espeon->id, 'amount' => 130,
            'message' => 'Hi Dimas, would you take $130 plus my Espeon?', 'expires_at' => now()->addHours(36),
        ]);

        // ---------- wishlist ----------
        WishlistItem::create(['user_id' => $alex->id, 'card_id' => $this->cards['sylveon-ex-sir']->id, 'grade_key' => 'PSA 10', 'max_price' => 650]);
        WishlistItem::create(['user_id' => $alex->id, 'card_id' => $this->cards['pikachu']->id, 'grade_key' => 'RAW', 'max_price' => 10]);
        WishlistItem::create(['user_id' => $alex->id, 'card_id' => $this->cards['umbreon-ex']->id, 'grade_key' => 'PSA 10', 'max_price' => 120]);

        // ---------- notifications (what the bell shows on first sign-in) ----------
        Pricing::forget();
        Alerts::send($alex, 'trade', 'New offer on Mewtwo ex', 'Mara K. offers $880.00.', '/marketplace?tab=offers');
        Alerts::send($alex, 'trade', 'New offer on Mewtwo ex', 'Rio Hartono offers $150.00 and a card.', '/marketplace?tab=offers');
        Alerts::send($alex, 'heart', 'Sylveon ex from your wishlist is listed', 'PSA 10 for $615.00, sold by Sasha W.', '/marketplace?tab=wishlist');

        // ---------- demo grading registry (try these in the Add Card wizard) ----------
        foreach ([
            ['PSA', '90412233', 'articuno-ir', 10],
            ['PSA', '70001234', 'pikachu', 10],
            ['CGC', '4120001122', 'umbreon-ex', 9.5],
            ['BGS', '0012999001', 'gengar-ex-sir', 10],
        ] as [$grader, $cert, $slug, $grade]) {
            $this->cert($grader, $cert, $this->cards[$slug]->id, $grade);
        }
    }

    /** Random walk from $start that lands exactly on $end. */
    protected function walk(float $start, float $end, int $n, float $vol): array
    {
        $v = [$start];
        for ($i = 1; $i < $n; $i++) {
            $v[] = $v[$i - 1] * (1 + $this->gauss() * $vol);
        }
        $diff = $end - $v[$n - 1];
        for ($i = 0; $i < $n; $i++) {
            $v[$i] = max(0.5, $v[$i] + $diff * $i / ($n - 1));
        }

        return $v;
    }

    protected function gauss(): float
    {
        $u = mt_rand(1, mt_getrandmax()) / mt_getrandmax();
        $w = mt_rand(1, mt_getrandmax()) / mt_getrandmax();

        return sqrt(-2 * log($u)) * cos(2 * M_PI * $w);
    }

    protected function item(User $user, string $slug, ?string $grader, ?float $grade, ?string $cert, float $paid, float $fees, int $daysAgo, ?string $from, ?string $storage, array $extra = []): VaultItem
    {
        $item = VaultItem::create(array_merge([
            'user_id' => $user->id,
            'card_id' => $this->cards[$slug]->id,
            'grader' => $grader,
            'grade' => $grade,
            'grade_label' => Grading::label($grader, $grade),
            'cert_number' => $cert,
            'condition' => $grader ? null : 'NM',
            'purchase_price' => $paid,
            'fees' => $fees,
            'purchased_at' => now()->subDays($daysAgo)->toDateString(),
            'purchased_from' => $from,
            'storage_location' => $storage,
            'track_price' => true,
            'is_public' => $user->email !== 'alex@pokevault.test',
        ], $extra));

        if ($grader && $cert) {
            $this->cert($grader, $cert, $item->card_id, $grade);
        }

        return $item;
    }

    protected function cert(string $grader, string $cert, int $cardId, float $grade): void
    {
        Certification::firstOrCreate(
            ['grader' => $grader, 'cert_number' => $cert],
            [
                'card_id' => $cardId,
                'grade' => $grade,
                'grade_label' => Grading::label($grader, $grade),
                'graded_at' => now()->subDays(mt_rand(120, 260))->toDateString(),
                'population' => mt_rand(180, 2400),
                'population_higher' => $grade >= 10 ? 0 : mt_rand(40, 900),
            ]
        );
    }
}
