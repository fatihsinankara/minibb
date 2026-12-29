<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\User;
use Tests\Feature\Forum\ForumTestCase;

class CategoryTest extends ForumTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_slug_is_generated_editable_and_unique(): void
    {
        $this->post('/yonetim/kategoriler', ['name' => 'Şık Işıklar'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['slug' => 'sik-isiklar', 'position' => 0, 'is_staff_only' => false]);

        $this->post('/yonetim/kategoriler', ['name' => 'Şık ışıklar'])->assertSessionHasErrors('slug');

        $this->put('/yonetim/kategoriler/sik-isiklar', ['name' => 'Işık', 'slug' => 'lamba', 'position' => 3, 'is_staff_only' => '1'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['slug' => 'lamba', 'position' => 3, 'is_staff_only' => true]);
    }

    public function test_only_two_levels_and_no_cycles(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $other = Category::factory()->create();
        $update = fn (Category $category, int $parentId) => $this->put(
            "/yonetim/kategoriler/{$category->slug}",
            ['name' => $category->name, 'slug' => $category->slug, 'parent_id' => $parentId],
        );

        $update($other, $child->id)->assertSessionHasErrors('parent_id');
        $update($other, $other->id)->assertSessionHasErrors('parent_id');
        $update($parent, $other->id)->assertSessionHasErrors('parent_id');
        $update($other, $parent->id)->assertSessionHasNoErrors();

        $this->get("/yonetim/kategoriler/{$parent->slug}/duzenle")->assertViewHas('parents', fn ($parents) => $parents->isEmpty());
    }

    public function test_only_an_empty_category_can_be_deleted(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        $discussion = $this->discussion(category: $child);
        $discussion->delete();

        $this->delete("/yonetim/kategoriler/{$parent->slug}")
            ->assertSessionHasErrors(['category' => __('admin.category_has_children')]);
        $this->delete("/yonetim/kategoriler/{$child->slug}")
            ->assertSessionHasErrors(['category' => __('admin.category_has_discussions')]);

        $discussion->forceDelete();
        $this->delete("/yonetim/kategoriler/{$child->slug}")->assertSessionHasNoErrors();
        $this->assertModelMissing($child);
    }
}
