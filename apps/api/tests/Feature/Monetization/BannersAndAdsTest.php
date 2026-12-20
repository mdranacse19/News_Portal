<?php

use App\Enums\AdPlacement;
use App\Enums\MediaType;
use App\Models\Advertisement;
use App\Models\Banner;
use App\Models\MediaFile;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

function bannerPayload(array $overrides = []): array
{
    return [
        'title' => 'Election special',
        'placement' => AdPlacement::HOME_TOP->value,
        'media_file_id' => MediaFile::factory()->create()->id,
        'link_url' => 'https://example.com/election',
        'open_in_new_tab' => true,
        'locale' => null,
        'starts_at' => null,
        'ends_at' => null,
        'is_active' => true,
        'sort_order' => 0,
        ...$overrides,
    ];
}

function adPayload(array $overrides = []): array
{
    return [
        'name' => 'Bank campaign',
        'placement' => AdPlacement::SIDEBAR_TOP->value,
        'type' => 'image',
        'media_file_id' => MediaFile::factory()->create()->id,
        'link_url' => 'https://bank.example',
        'html_code' => null,
        'adsense_slot' => null,
        'locale' => null,
        'device' => 'all',
        'starts_at' => null,
        'ends_at' => null,
        'is_active' => true,
        'priority' => 10,
        ...$overrides,
    ];
}

test('admins manage banners', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->post(route('banners.store'), bannerPayload(['starts_at' => now()->addDay()->toIso8601String()]))
        ->assertRedirect(route('banners.index'))
        ->assertInertiaFlash('toast.type', 'success');

    $banner = Banner::query()->sole();

    expect($banner)
        ->title->toBe('Election special')
        ->placement->toBe(AdPlacement::HOME_TOP)
        ->open_in_new_tab->toBeTrue();

    $this->actingAs($admin)
        ->get(route('banners.index', ['placement' => 'home_top']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/banners/Index')
            ->where('banners.data.0.status', 'scheduled')
            ->has('placements', count(AdPlacement::cases())));

    $this->actingAs($admin)
        ->get(route('banners.edit', $banner))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/banners/Edit')
            ->where('banner.media.id', $banner->media_file_id));

    $this->actingAs($admin)
        ->put(route('banners.update', $banner), bannerPayload(['title' => 'Budget 2027', 'is_active' => false]))
        ->assertRedirect(route('banners.index'));

    expect($banner->refresh())->title->toBe('Budget 2027')->is_active->toBeFalse();

    $this->actingAs($admin)->delete(route('banners.destroy', $banner))->assertRedirect();

    expect(Banner::query()->count())->toBe(0);
});

test('banners need an image and a valid schedule', function () {
    $video = MediaFile::factory()->create(['type' => MediaType::VIDEO]);

    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('banners.store'), bannerPayload([
            'media_file_id' => $video->id,
            'placement' => 'nowhere',
            'link_url' => 'javascript:alert(1)',
            'starts_at' => now()->toIso8601String(),
            'ends_at' => now()->subDay()->toIso8601String(),
        ]))
        ->assertSessionHasErrors(['media_file_id', 'placement', 'link_url', 'ends_at']);

    expect(Banner::query()->count())->toBe(0);
});

test('admins manage ads and only the chosen type is stored', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)
        ->post(route('advertisements.store'), adPayload([
            'type' => 'html',
            'html_code' => '<div>Telecom</div>',
            'adsense_slot' => '1234567890',
        ]))
        ->assertRedirect(route('advertisements.index'));

    $ad = Advertisement::query()->sole();

    expect($ad)
        ->type->toBe('html')
        ->html_code->toBe('<div>Telecom</div>')
        ->media_file_id->toBeNull()
        ->link_url->toBeNull()
        ->adsense_slot->toBeNull();

    $ad->forceFill(['impressions' => 200, 'clicks' => 3])->save();

    $this->actingAs($admin)
        ->get(route('advertisements.index', ['type' => 'html']))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/advertisements/Index')
            ->where('ads.data.0.ctr', 1.5)
            ->where('ads.data.0.status', 'live')
            ->has('types', 3)
            ->has('devices', 3));

    $this->actingAs($admin)
        ->put(route('advertisements.update', $ad), adPayload(['type' => 'adsense', 'adsense_slot' => '9876543210']))
        ->assertRedirect(route('advertisements.index'));

    expect($ad->refresh())
        ->type->toBe('adsense')
        ->adsense_slot->toBe('9876543210')
        ->html_code->toBeNull()
        ->media_file_id->toBeNull();

    $this->actingAs($admin)->delete(route('advertisements.destroy', $ad))->assertRedirect();

    expect(Advertisement::query()->count())->toBe(0);
});

test('a banner can be switched on and off from the list', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)->post(route('banners.store'), bannerPayload());
    $banner = Banner::query()->sole();

    $this->actingAs($admin)->post(route('banners.toggle', $banner))->assertRedirect();

    expect($banner->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->get(route('banners.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('banners.data.0.is_active', false)
            ->where('banners.data.0.status', 'off'));

    $this->actingAs($admin)->post(route('banners.toggle', $banner));

    expect($banner->refresh()->is_active)->toBeTrue();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('banners.toggle', $banner))
        ->assertForbidden();
});

test('an ad can be switched on and off from the list', function () {
    $admin = makeUser(RoleService::ADMIN);

    $this->actingAs($admin)->post(route('advertisements.store'), adPayload());
    $ad = Advertisement::query()->sole();

    expect($ad->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->post(route('advertisements.toggle', $ad))
        ->assertRedirect();

    expect($ad->refresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->get(route('advertisements.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('ads.data.0.is_active', false)
            ->where('ads.data.0.status', 'off'));

    $this->actingAs($admin)->post(route('advertisements.toggle', $ad));

    expect($ad->refresh()->is_active)->toBeTrue();

    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('advertisements.toggle', $ad))
        ->assertForbidden();
});

test('each ad type requires its own content', function (string $type, string $field) {
    $this->actingAs(makeUser(RoleService::ADMIN))
        ->post(route('advertisements.store'), adPayload([
            'type' => $type,
            'media_file_id' => null,
            'link_url' => null,
        ]))
        ->assertSessionHasErrors($field);
})->with([
    'image needs a creative' => ['image', 'media_file_id'],
    'image needs a link' => ['image', 'link_url'],
    'html needs code' => ['html', 'html_code'],
    'adsense needs a slot' => ['adsense', 'adsense_slot'],
]);

test('monetization screens are limited to their permissions', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->get(route('banners.index'))->assertForbidden();
    $this->actingAs($editor)->get(route('advertisements.index'))->assertForbidden();
    $this->actingAs($editor)->post(route('advertisements.store'), adPayload())->assertForbidden();

    $viewer = makeUserWithPermissions(['banner_access']);

    $this->actingAs($viewer)->get(route('banners.index'))->assertOk();
    $this->actingAs($viewer)->get(route('banners.create'))->assertForbidden();
    $this->actingAs($viewer)->post(route('banners.store'), bannerPayload())->assertForbidden();

    expect(Banner::query()->count())->toBe(0);
});
