<?php

use App\Enums\UserRole;
use App\Models\Item;
use App\Models\Store;
use App\Models\StoreItemPrice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function searchMember(): User
{
    return User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]);
}

/**
 * @return array{0: Item, 1: Item}
 */
function makePricedItems(): array
{
    $store = Store::create([
        'name' => 'Test Store',
        'address' => 'Poblacion',
        'city' => 'Villasis',
        'latitude' => 15.9017,
        'longitude' => 120.5883,
        'is_active' => true,
    ]);

    $cheap = Item::create([
        'name' => 'Cheap Bond Paper',
        'sku' => 'PAP-CHEAP',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);
    $expensive = Item::create([
        'name' => 'Expensive Bond Paper',
        'sku' => 'PAP-EXP',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);

    StoreItemPrice::create([
        'store_id' => $store->id,
        'item_id' => $cheap->id,
        'price' => 100,
        'is_available' => true,
    ]);
    StoreItemPrice::create([
        'store_id' => $store->id,
        'item_id' => $expensive->id,
        'price' => 500,
        'is_available' => true,
    ]);

    return [$cheap, $expensive];
}

it('sorts catalog results by the lowest price by default', function () {
    [$cheap, $expensive] = makePricedItems();

    $response = $this->actingAs(searchMember())
        ->get(route('canvass.create'))
        ->assertOk()
        ->assertSee('automatically sorted by price');

    $html = $response->getContent();

    expect(strpos($html, $cheap->name))->toBeLessThan(strpos($html, $expensive->name))
        ->and($html)->toContain('₱100.00')
        ->and($html)->toContain('from 1 stores');
});

it('honors an explicit highest-price sort', function () {
    [$cheap, $expensive] = makePricedItems();

    $response = $this->actingAs(searchMember())
        ->get(route('canvass.create', ['sort' => 'price_desc']))
        ->assertOk();

    $html = $response->getContent();

    expect(strpos($html, $expensive->name))->toBeLessThan(strpos($html, $cheap->name));
});

it('suggests matching items ordered by price', function () {
    [$cheap, $expensive] = makePricedItems();

    $response = $this->actingAs(searchMember())
        ->getJson(route('canvass.suggest', ['q' => 'bond']))
        ->assertOk()
        ->assertJsonCount(2)
        ->assertJsonPath('0.name', $cheap->name)
        ->assertJsonPath('1.name', $expensive->name);

    expect((float) $response->json('0.lowest_price'))->toBe(100.0)
        ->and((int) $response->json('0.store_count'))->toBe(1);
});

it('does not run autocomplete for a one-character query', function () {
    makePricedItems();

    $this->actingAs(searchMember())
        ->getJson(route('canvass.suggest', ['q' => 'b']))
        ->assertOk()
        ->assertJson([]);
});

it('returns freshly sorted HTML from the dynamic results endpoint', function () {
    [$cheap, $expensive] = makePricedItems();

    $response = $this->actingAs(searchMember())
        ->getJson(route('canvass.results', ['q' => 'bond', 'sort' => 'price_asc']))
        ->assertOk()
        ->assertJsonPath('count', 2)
        ->assertJsonPath('term', 'bond');

    $html = $response->json('html');

    expect($html)->toContain($cheap->name)
        ->and($html)->toContain($expensive->name)
        ->and($html)->toContain('Lowest price')
        ->and(strpos($html, $cheap->name))->toBeLessThan(strpos($html, $expensive->name));
});

it('does not carry the item name back into the search box', function () {
    [$cheap] = makePricedItems();

    $response = $this->actingAs(searchMember())
        ->get(route('canvass.item', $cheap))
        ->assertOk();

    $html = $response->getContent();

    expect($html)->not->toContain('q='.urlencode($cheap->name))
        ->and($html)->toContain(route('canvass.create'));
});

it('shows the item-to-canvass search in the header for members', function () {
    $this->actingAs(searchMember())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="topbarSearchForm"', false)
        ->assertSee('Search item to canvass');
});

it('does not show the canvass header search to heads', function () {
    $head = User::factory()->create([
        'role' => UserRole::Head,
        'is_active' => true,
    ]);

    $this->actingAs($head)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('topbarSearchForm');
});

it('requires authentication for the live search endpoints', function () {
    $this->getJson(route('canvass.suggest', ['q' => 'bond']))->assertUnauthorized();
    $this->getJson(route('canvass.results', ['q' => 'bond']))->assertUnauthorized();
});
