<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminCategoryImageTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);

        $this->adminUser = User::factory()->create([
            'mobile' => '9999999998',
            'role' => 'admin',
            'status' => 'approved',
        ]);
    }

    public function test_admin_can_create_category_with_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('cement.png');

        $response = $this->actingAs($this->adminUser)
            ->post(route('admin.catalog.categories.store'), [
                'name' => 'Structural Materials',
                'code' => 'CAT_STRUCT',
                'display_order' => 1,
                'image' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $category = Category::where('code', 'CAT_STRUCT')->firstOrFail();

        $this->assertNotNull($category->image);
        Storage::disk('public')->assertExists($category->image);
        $this->assertSame(asset('storage/' . $category->image), $category->image_url);
    }

    public function test_admin_can_update_category_image_and_preserve_or_remove_it(): void
    {
        Storage::fake('public');

        $oldFile = UploadedFile::fake()->image('old.png');
        $oldPath = $oldFile->store('categories', 'public');

        $category = Category::create([
            'name' => 'Masonry',
            'code' => 'CAT_MAS',
            'slug' => 'masonry',
            'image' => $oldPath,
            'display_order' => 1,
            'is_active' => true,
        ]);

        // Update without changing image -> preserves existing image
        $this->actingAs($this->adminUser)
            ->post(route('admin.catalog.categories.update', $category->id), [
                'name' => 'Masonry Updated',
                'code' => 'CAT_MAS',
                'display_order' => 2,
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame($oldPath, $category->image);
        Storage::disk('public')->assertExists($oldPath);

        // Update with a new image -> deletes old image and stores new one
        $newFile = UploadedFile::fake()->image('new.jpg');

        $this->actingAs($this->adminUser)
            ->post(route('admin.catalog.categories.update', $category->id), [
                'name' => 'Masonry Updated',
                'code' => 'CAT_MAS',
                'display_order' => 2,
                'is_active' => true,
                'image' => $newFile,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertNotNull($category->image);
        $this->assertNotSame($oldPath, $category->image);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($category->image);

        $replacedPath = $category->image;

        // Remove image -> deletes stored image and clears column
        $this->actingAs($this->adminUser)
            ->post(route('admin.catalog.categories.update', $category->id), [
                'name' => 'Masonry Updated',
                'code' => 'CAT_MAS',
                'display_order' => 2,
                'is_active' => true,
                'remove_image' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertNull($category->image);
        $this->assertNull($category->image_url);
        Storage::disk('public')->assertMissing($replacedPath);
    }

    public function test_deleting_category_removes_its_stored_image(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('tiles.png');
        $path = $file->store('categories', 'public');

        $category = Category::create([
            'name' => 'Tiles',
            'code' => 'CAT_TILES',
            'slug' => 'tiles',
            'image' => $path,
            'display_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser)
            ->delete(route('admin.catalog.categories.destroy', $category->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_customer_categories_api_includes_category_image_and_image_url(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('steel.png');
        $path = $file->store('categories', 'public');

        $category = Category::create([
            'name' => 'Steel & Rebar',
            'code' => 'CAT_STEEL',
            'slug' => 'steel-rebar',
            'image' => $path,
            'display_order' => 1,
            'is_active' => true,
        ]);

        $expectedUrl = asset('storage/' . $path);

        $listResponse = $this->getJson('/api/customer/categories');
        $listResponse->assertStatus(200)
            ->assertJsonPath('res', 'success')
            ->assertJsonFragment([
                'id' => $category->id,
                'image' => $path,
                'image_url' => $expectedUrl,
            ]);

        $detailResponse = $this->getJson("/api/customer/categories/{$category->id}/sub-categories");
        $detailResponse->assertStatus(200)
            ->assertJsonPath('res', 'success')
            ->assertJsonPath('data.category.id', $category->id)
            ->assertJsonPath('data.category.image', $path)
            ->assertJsonPath('data.category.image_url', $expectedUrl);
    }
}
