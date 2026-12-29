<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AvatarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_an_upload_becomes_a_small_square_and_replaces_the_old_file(): void
    {
        $user = User::factory()->create()->fresh();

        $this->actingAs($user)->post('/ayarlar/avatar', ['avatar' => UploadedFile::fake()->image('ben.jpg', 600, 400)])
            ->assertSessionHasNoErrors();
        $first = $user->fresh()->avatar_path;

        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($first));
        $this->assertSame([256, 256, IMAGETYPE_WEBP], [$width, $height, $type]);
        $this->assertStringNotContainsString('ben', $first);

        $this->post('/ayarlar/avatar', ['avatar' => UploadedFile::fake()->image('yeni.png', 100, 100)]);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($user->fresh()->avatar_path);
    }

    public function test_the_avatar_can_be_removed(): void
    {
        $user = User::factory()->create()->fresh();
        $user->forceFill(['avatar_path' => 'avatars/eski.webp'])->save();
        Storage::disk('public')->put('avatars/eski.webp', 'x');

        $this->actingAs($user)->delete('/ayarlar/avatar')->assertSessionHas('status', 'avatar-removed');

        $this->assertNull($user->fresh()->avatar_path);
        Storage::disk('public')->assertMissing('avatars/eski.webp');
    }

    #[DataProvider('unsuitableFiles')]
    public function test_unsuitable_files_are_refused(callable $file): void
    {
        $user = User::factory()->create()->fresh();

        $this->actingAs($user)->post('/ayarlar/avatar', ['avatar' => $file()])->assertSessionHasErrorsIn('avatar', 'avatar');

        $this->assertNull($user->fresh()->avatar_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** @return array<string, array{callable(): UploadedFile}> */
    public static function unsuitableFiles(): array
    {
        return [
            'gif' => [fn () => UploadedFile::fake()->image('a.gif', 100, 100)],
            'script named as an image' => [fn () => UploadedFile::fake()->createWithContent('a.jpg', '<?php echo 1;')],
            'too heavy' => [fn () => UploadedFile::fake()->image('a.jpg', 100, 100)->size(2049)],
            'too small' => [fn () => UploadedFile::fake()->image('a.png', 40, 40)],
            'too large' => [fn () => UploadedFile::fake()->image('a.png', 4097, 64)],
        ];
    }
}
