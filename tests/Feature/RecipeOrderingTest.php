<?php

namespace Tests\Feature;

use App\Models\Recipe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecipeOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_recipes_are_ordered_by_most_recently_viewed_or_added(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');
        $old = Recipe::create(['title' => 'Old', 'slug' => 'old']);
        Carbon::setTestNow('2026-01-02 10:00:00');
        $new = Recipe::create(['title' => 'New', 'slug' => 'new']);

        $this->getJson('/api/recipes')->assertJsonPath('data.0.id', $new->id);

        Carbon::setTestNow('2026-01-03 10:00:00');
        $this->getJson("/api/recipes/{$old->id}")->assertOk();

        $this->getJson('/api/recipes')
            ->assertJsonPath('data.0.id', $old->id)
            ->assertJsonPath('data.1.id', $new->id);

        Carbon::setTestNow('2026-01-04 10:00:00');
        $newest = Recipe::create(['title' => 'Newest', 'slug' => 'newest']);

        $this->getJson('/api/recipes')->assertJsonPath('data.0.id', $newest->id);
    }

    public function test_viewing_does_not_change_updated_at(): void
    {
        Carbon::setTestNow('2026-01-01 10:00:00');
        $recipe = Recipe::create(['title' => 'Soup', 'slug' => 'soup']);

        Carbon::setTestNow('2026-01-05 10:00:00');
        $this->getJson("/api/recipes/{$recipe->id}")->assertOk();

        $this->assertSame('2026-01-01 10:00:00', $recipe->fresh()->updated_at->toDateTimeString());
    }
}
