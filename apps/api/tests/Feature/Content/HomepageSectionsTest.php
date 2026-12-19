<?php

use App\Enums\HomepageSectionType;
use App\Models\Category;
use App\Models\HomepageSection;
use App\Services\RoleService;
use Inertia\Testing\AssertableInertia as Assert;

function sectionPayload(array $overrides = []): array
{
    return [
        'type' => 'category',
        'category_id' => Category::factory()->create()->id,
        'title' => ['bn' => 'খেলা', 'en' => null],
        'limit' => 4,
        'layout' => 'list',
        'is_active' => true,
        ...$overrides,
    ];
}

test('editors arrange homepage sections', function () {
    $editor = makeUser(RoleService::EDITOR);

    $this->actingAs($editor)->post(route('homepage.sections.store'), sectionPayload())->assertRedirect();
    $this->actingAs($editor)->post(route('homepage.sections.store'), sectionPayload(['type' => 'video', 'category_id' => 999]))->assertSessionHasNoErrors();

    [$category, $video] = HomepageSection::query()->orderBy('sort_order')->get();

    expect($category)
        ->type->toBe(HomepageSectionType::CATEGORY)
        ->title->toBe(['bn' => 'খেলা'])
        ->settings->toBe(['limit' => 4, 'layout' => 'list'])
        ->and($video->category_id)->toBeNull()
        ->and($video->sort_order)->toBeGreaterThan($category->sort_order);

    $this->actingAs($editor)
        ->post(route('homepage.sections.reorder'), ['ids' => [$video->id, $category->id]])
        ->assertRedirect();

    $this->actingAs($editor)
        ->get(route('homepage.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('dashboard/homepage/Index')
            ->where('sections.0.id', $video->id)
            ->where('sections.1.layout', 'list')
            ->has('types', count(HomepageSectionType::cases())));

    $this->actingAs($editor)
        ->put(route('homepage.sections.update', $category), sectionPayload(['is_active' => false, 'limit' => 8]))
        ->assertRedirect();

    expect($category->refresh())->is_active->toBeFalse()
        ->and($category->settings['limit'])->toBe(8);

    $this->actingAs($editor)->delete(route('homepage.sections.destroy', $video))->assertRedirect();

    expect(HomepageSection::query()->count())->toBe(1);
});

test('a category section needs a category', function () {
    $this->actingAs(makeUser(RoleService::EDITOR))
        ->post(route('homepage.sections.store'), sectionPayload(['category_id' => null, 'limit' => 50]))
        ->assertSessionHasErrors(['category_id', 'limit']);
});

test('viewing the homepage layout does not allow changing it', function () {
    $viewer = makeUserWithPermissions(['homepage_section_access']);

    $this->actingAs($viewer)->get(route('homepage.index'))->assertOk();
    $this->actingAs($viewer)->post(route('homepage.sections.store'), sectionPayload())->assertForbidden();
    $this->actingAs(makeUser(RoleService::REPORTER))->get(route('homepage.index'))->assertForbidden();
});
