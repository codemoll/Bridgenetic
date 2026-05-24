<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\NarrationBlacklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NarrationBlacklistCrudTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin@blacklist-test.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_admin_can_view_blacklist_index(): void
    {
        NarrationBlacklist::create([
            'word' => 'GTBank',
            'category' => 'bank',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.narration-blacklist.index'));

        $response->assertStatus(200);
        $response->assertSee('GTBank');
    }

    public function test_admin_can_view_blacklist_index_as_json(): void
    {
        NarrationBlacklist::create([
            'word' => 'EFCC',
            'category' => 'government',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.narration-blacklist.index'));

        $response->assertStatus(200);
        $response->assertJsonFragment(['word' => 'EFCC']);
    }

    public function test_admin_can_filter_by_category(): void
    {
        NarrationBlacklist::create(['word' => 'GTBank', 'category' => 'bank', 'is_active' => true]);
        NarrationBlacklist::create(['word' => 'SomeGovAgency', 'category' => 'government', 'is_active' => true]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.narration-blacklist.index', ['category' => 'bank']));

        $response->assertStatus(200);
        $response->assertJsonFragment(['word' => 'GTBank']);
        $response->assertJsonMissing(['word' => 'SomeGovAgency']);
    }

    public function test_admin_can_filter_by_active_status(): void
    {
        NarrationBlacklist::create(['word' => 'ActiveWord', 'category' => 'blacklist', 'is_active' => true]);
        NarrationBlacklist::create(['word' => 'InactiveWord', 'category' => 'blacklist', 'is_active' => false]);

        $response = $this->actingAs($this->admin, 'admin')
            ->get(route('admin.narration-blacklist.index', ['is_active' => '1']));

        $response->assertStatus(200);
        $response->assertSee('ActiveWord');
        $response->assertDontSee('InactiveWord');
    }

    public function test_admin_can_search_blacklist_entries(): void
    {
        NarrationBlacklist::create(['word' => 'GTBank', 'category' => 'bank', 'is_active' => true]);
        NarrationBlacklist::create(['word' => 'EFCC', 'category' => 'government', 'is_active' => true]);

        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.narration-blacklist.search', ['q' => 'GT']));

        $response->assertStatus(200);
        $response->assertJsonFragment(['word' => 'GTBank']);
        $response->assertJsonMissing(['word' => 'EFCC']);
    }

    public function test_admin_can_create_blacklist_entry(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.narration-blacklist.store'), [
                'word' => 'NewBannedWord',
                'category' => 'blacklist',
                'is_active' => true,
            ]);

        $response->assertStatus(201);
        $response->assertJsonFragment(['word' => 'NewBannedWord']);

        $this->assertDatabaseHas('narration_blacklist', [
            'word' => 'NewBannedWord',
            'category' => 'blacklist',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_create_blacklist_entry_via_form(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->post(route('admin.narration-blacklist.store'), [
                'word' => 'FormEntry',
                'category' => 'institution',
                'is_active' => true,
            ]);

        $response->assertRedirect(route('admin.narration-blacklist.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('narration_blacklist', [
            'word' => 'FormEntry',
            'category' => 'institution',
        ]);
    }

    public function test_create_validates_required_fields(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.narration-blacklist.store'), []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['word', 'category']);
    }

    public function test_create_validates_category_enum(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->postJson(route('admin.narration-blacklist.store'), [
                'word' => 'TestWord',
                'category' => 'invalid_category',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['category']);
    }

    public function test_admin_can_update_blacklist_entry(): void
    {
        $entry = NarrationBlacklist::create([
            'word' => 'OldWord',
            'category' => 'blacklist',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.narration-blacklist.update', $entry), [
                'word' => 'UpdatedWord',
                'category' => 'bank',
                'is_active' => false,
            ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['word' => 'UpdatedWord']);

        $entry->refresh();
        $this->assertEquals('UpdatedWord', $entry->word);
        $this->assertEquals('bank', $entry->category);
        $this->assertFalse($entry->is_active);
    }

    public function test_admin_can_delete_blacklist_entry(): void
    {
        $entry = NarrationBlacklist::create([
            'word' => 'ToDelete',
            'category' => 'blacklist',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'admin')
            ->deleteJson(route('admin.narration-blacklist.destroy', $entry));

        $response->assertStatus(200);
        $response->assertJsonFragment(['message' => 'Blacklist entry deleted successfully.']);

        $this->assertDatabaseMissing('narration_blacklist', ['id' => $entry->id]);
    }

    public function test_changes_take_effect_without_restart(): void
    {
        // Create an entry
        $entry = NarrationBlacklist::create([
            'word' => 'DynamicWord',
            'category' => 'blacklist',
            'is_active' => true,
        ]);

        // Verify it's queryable immediately
        $active = NarrationBlacklist::active()->where('word', 'DynamicWord')->exists();
        $this->assertTrue($active);

        // Deactivate it
        $this->actingAs($this->admin, 'admin')
            ->putJson(route('admin.narration-blacklist.update', $entry), [
                'word' => 'DynamicWord',
                'category' => 'blacklist',
                'is_active' => false,
            ]);

        // Verify it's no longer returned by active scope immediately
        $active = NarrationBlacklist::active()->where('word', 'DynamicWord')->exists();
        $this->assertFalse($active);
    }

    public function test_search_requires_query_parameter(): void
    {
        $response = $this->actingAs($this->admin, 'admin')
            ->getJson(route('admin.narration-blacklist.search'));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['q']);
    }

    public function test_unauthenticated_user_cannot_access_blacklist(): void
    {
        $response = $this->get(route('admin.narration-blacklist.index'));

        $response->assertRedirect();
    }
}
