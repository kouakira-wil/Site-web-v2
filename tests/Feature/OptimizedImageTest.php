<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\TeamMember;
use App\Support\OptimizedImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OptimizedImageTest extends TestCase
{
    use RefreshDatabase;

    private function png(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, 200, 30, 40));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    public function test_uploaded_image_is_stored_as_resized_webp(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('photo.png', $this->png(3000, 1500));

        $path = OptimizedImage::store($file, 'entetes');

        $this->assertStringStartsWith('entetes/', $path);
        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1920, 960], [$width, $height]);
    }

    public function test_small_image_keeps_its_size(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('portrait.png', $this->png(600, 800));

        $path = OptimizedImage::store($file, 'equipe', 800);

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([600, 800], [$width, $height]);
    }

    public function test_unconvertible_file_is_stored_unchanged(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent('anim.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));

        $path = OptimizedImage::store($file, 'entetes');

        $this->assertStringEndsWith('.gif', $path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_command_converts_existing_images_and_updates_database(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('equipe/ancienne.png', $this->png(1200, 1200));
        $member = TeamMember::factory()->create(['photo' => 'equipe/ancienne.png']);

        $this->artisan('images:optimiser')->assertSuccessful();

        $this->assertSame('equipe/ancienne.webp', $member->fresh()->photo);
        Storage::disk('public')->assertExists('equipe/ancienne.webp');
        Storage::disk('public')->assertExists('equipe/ancienne.png');
    }

    public function test_dry_run_changes_nothing(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('equipe/ancienne.png', $this->png(400, 400));
        $member = TeamMember::factory()->create(['photo' => 'equipe/ancienne.png']);

        $this->artisan('images:optimiser', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame('equipe/ancienne.png', $member->fresh()->photo);
        Storage::disk('public')->assertMissing('equipe/ancienne.webp');
    }
}
