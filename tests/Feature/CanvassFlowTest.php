<?php

use App\Enums\CanvassStatus;
use App\Enums\UserRole;
use App\Models\Canvass;
use App\Models\Item;
use App\Models\Store;
use App\Models\StoreItemPrice;
use App\Models\User;
use App\Services\CanvassService;
use App\Services\StoreLocator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeHead(): User
{
    return User::factory()->create([
        'role' => UserRole::Head,
        'is_active' => true,
    ]);
}

function makeMember(): User
{
    return User::factory()->create([
        'role' => UserRole::Member,
        'is_active' => true,
    ]);
}

/**
 * @return array{0: Item, 1: array<int, Store>}
 */
function makeItemWithStores(int $count = 4): array
{
    $item = Item::create([
        'name' => 'Bond Paper A4',
        'sku' => 'PAP-A4',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);

    $stores = [];

    foreach (range(1, $count) as $index) {
        $store = Store::create([
            'name' => "Store {$index}",
            'address' => "{$index} Main Street",
            'city' => 'Cebu City',
            'latitude' => 10.3157 + ($index / 1000),
            'longitude' => 123.8854 + ($index / 1000),
            'is_active' => true,
        ]);

        StoreItemPrice::create([
            'store_id' => $store->id,
            'item_id' => $item->id,
            'price' => 200 + ($index * 10),
            'is_available' => true,
        ]);

        $stores[] = $store;
    }

    return [$item, $stores];
}

it('shows nearby stores with prices to a member', function () {
    [$item, $stores] = makeItemWithStores();
    $member = makeMember();

    $this->actingAs($member)
        ->get(route('canvass.item', [
            'item' => $item,
            'lat' => 10.3157,
            'lng' => 123.8854,
        ]))
        ->assertOk()
        ->assertSee($stores[0]->name)
        ->assertSee('Store 4');
});

it('arranges nearby stores from lowest to highest price', function () {
    $item = Item::create([
        'name' => 'Sorted Bond Paper',
        'sku' => 'PAP-SORT',
        'unit' => 'ream',
        'category' => 'Paper',
        'is_active' => true,
    ]);

    foreach ([300, 100, 400, 200] as $index => $price) {
        $store = Store::create([
            'name' => "Priced Store {$index}",
            'address' => 'Poblacion',
            'city' => 'Villasis',
            'latitude' => 15.9017 + ($index / 10000),
            'longitude' => 120.5883 + ($index / 10000),
            'is_active' => true,
        ]);

        StoreItemPrice::create([
            'store_id' => $store->id,
            'item_id' => $item->id,
            'price' => $price,
            'is_available' => true,
        ]);
    }

    $rows = app(StoreLocator::class)->nearbyForItem($item, 15.9017, 120.5883);

    expect($rows->pluck('price')->all())->toBe([100.0, 200.0, 300.0, 400.0]);
});

it('pre-checks the cheapest minimum stores on the item page', function () {
    [$item, $stores] = makeItemWithStores(5);

    $response = $this->actingAs(makeMember())
        ->get(route('canvass.item', [
            'item' => $item,
            'lat' => 10.3157,
            'lng' => 123.8854,
        ]))
        ->assertOk();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($response->getContent());
    libxml_clear_errors();

    $checked = [];

    foreach ($dom->getElementsByTagName('input') as $input) {
        if ($input->getAttribute('name') === 'store_ids[]' && $input->hasAttribute('checked')) {
            $checked[] = (int) $input->getAttribute('value');
        }
    }

    expect($checked)->toBe([$stores[0]->id, $stores[1]->id, $stores[2]->id]);
});

it('still shows the closest stores when the member is outside the search radius', function () {
    [$item, $stores] = makeItemWithStores();
    $member = makeMember();

    config(['canvass.radius_km' => 10]);

    $this->actingAs($member)
        ->get(route('canvass.item', [
            'item' => $item,
            'lat' => 15.89245,
            'lng' => 120.59068,
            'label' => 'Pangasinan',
        ]))
        ->assertOk()
        ->assertSee('Closest stores')
        ->assertSee($stores[0]->name)
        ->assertSee('farther than the search radius')
        ->assertSee('4 closest stores');
});

it('shows an empty state only when no store carries the item', function () {
    $item = Item::create([
        'name' => 'Whiteboard Marker (Black)',
        'sku' => 'MRK-WB',
        'unit' => 'piece',
        'category' => 'Writing',
        'is_active' => true,
    ]);

    $this->actingAs(makeMember())
        ->get(route('canvass.item', [
            'item' => $item,
            'lat' => 15.89245,
            'lng' => 120.59068,
        ]))
        ->assertOk()
        ->assertSee('No stores found')
        ->assertDontSee('Closest stores');
});

it('creates a canvass, saves a PDF and submits it for approval', function () {
    [$item, $stores] = makeItemWithStores();
    $member = makeMember();

    Storage::fake('local');

    $response = $this->actingAs($member)->post(route('canvasses.store'), [
        'item_id' => $item->id,
        'latitude' => 10.3157,
        'longitude' => 123.8854,
        'location_label' => 'Test location',
        'quantity' => 3,
        'notes' => 'Please check stock.',
        'store_ids' => collect($stores)->take(3)->pluck('id')->all(),
    ]);

    $canvass = Canvass::query()->firstOrFail();

    $response->assertRedirect(route('canvasses.show', $canvass));

    expect($canvass->status)->toBe(CanvassStatus::Submitted)
        ->and($canvass->selections)->toHaveCount(3)
        ->and($canvass->reference_no)->toStartWith('CV-')
        ->and($canvass->files)->toHaveCount(1);

    Storage::disk('local')->assertExists($canvass->latestFile()->path);

    $this->actingAs($member)
        ->get(route('canvasses.show', $canvass))
        ->assertOk()
        ->assertSee($canvass->reference_no);
});

it('streams and downloads the saved canvass file', function () {
    [$item, $stores] = makeItemWithStores();
    $member = makeMember();

    Storage::fake('local');

    $canvass = app(CanvassService::class)->create(
        member: $member,
        item: $item,
        storeIds: collect($stores)->take(3)->pluck('id')->all(),
        latitude: 10.3157,
        longitude: 123.8854,
        locationLabel: 'Test',
    );

    $file = $canvass->latestFile();

    $this->actingAs($member)
        ->get(route('canvasses.preview', $canvass))
        ->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $this->actingAs($member)
        ->get(route('canvasses.file', $canvass))
        ->assertOk()
        ->assertDownload($file->original_name);
});

it('requires at least three stores', function () {
    [$item, $stores] = makeItemWithStores();
    $member = makeMember();

    $this->actingAs($member)
        ->post(route('canvasses.store'), [
            'item_id' => $item->id,
            'latitude' => 10.3157,
            'longitude' => 123.8854,
            'quantity' => 1,
            'store_ids' => collect($stores)->take(2)->pluck('id')->all(),
        ])
        ->assertSessionHasErrors('store_ids');

    expect(Canvass::count())->toBe(0);
});

it('prevents a member from opening another member canvass', function () {
    [$item, $stores] = makeItemWithStores();
    $owner = makeMember();
    $other = makeMember();

    Storage::fake('local');

    $canvass = app(CanvassService::class)->create(
        member: $owner,
        item: $item,
        storeIds: collect($stores)->take(3)->pluck('id')->all(),
        latitude: 10.3157,
        longitude: 123.8854,
        locationLabel: 'Test',
    );

    $this->actingAs($other)
        ->get(route('canvasses.show', $canvass))
        ->assertForbidden();
});

it('lets the head approve a pending canvass and records the decision', function () {
    [$item, $stores] = makeItemWithStores();
    $member = makeMember();
    $head = makeHead();

    Storage::fake('local');

    $canvass = app(CanvassService::class)->create(
        member: $member,
        item: $item,
        storeIds: collect($stores)->take(3)->pluck('id')->all(),
        latitude: 10.3157,
        longitude: 123.8854,
        locationLabel: 'Test',
    );

    $this->actingAs($head)
        ->get(route('approvals.show', $canvass))
        ->assertOk()
        ->assertSee($canvass->reference_no);

    $this->actingAs($head)
        ->post(route('approvals.approve', $canvass), ['remarks' => 'Prices verified.'])
        ->assertRedirect(route('approvals.index', ['status' => 'approved']));

    $canvass->refresh();

    expect($canvass->status)->toBe(CanvassStatus::Approved)
        ->and($canvass->approved_by)->toBe($head->id)
        ->and($canvass->head_remarks)->toBe('Prices verified.')
        ->and($canvass->approvals)->toHaveCount(1);
});

it('keeps members out of the approval and admin areas', function () {
    $member = makeMember();

    $this->actingAs($member)->get(route('approvals.index'))->assertForbidden();
    $this->actingAs($member)->get(route('admin.users.index'))->assertForbidden();
    $this->actingAs($member)->get(route('admin.stores.index'))->assertForbidden();
});

it('allows only the head to create accounts', function () {
    $head = makeHead();

    $this->actingAs($head)
        ->post(route('admin.users.store'), [
            'name' => 'New Member',
            'email' => 'new.member@canvass.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'new.member@canvass.test')->first();

    expect($created)->not->toBeNull()
        ->and($created->role)->toBe(UserRole::Member)
        ->and($created->created_by)->toBe($head->id);
});

it('always creates new accounts as members even if a role is posted', function () {
    $head = makeHead();

    $this->actingAs($head)
        ->post(route('admin.users.store'), [
            'name' => 'Sneaky Head',
            'email' => 'sneaky@canvass.test',
            'role' => 'head',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'));

    $created = User::query()->where('email', 'sneaky@canvass.test')->first();

    expect($created?->role)->toBe(UserRole::Member);
});
