<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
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

    /** Every EXIF orientation must come out as the same upright picture. */
    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    #[TestWith([4])]
    #[TestWith([5])]
    #[TestWith([6])]
    #[TestWith([7])]
    #[TestWith([8])]
    public function test_exif_orientation_is_applied(int $orientation): void
    {
        $user = User::factory()->create()->fresh();
        $photo = UploadedFile::fake()->createWithContent('foto.jpg', $this->photo($orientation));

        $this->actingAs($user)->post('/ayarlar/avatar', ['avatar' => $photo])->assertSessionHasNoErrors();

        $avatar = imagecreatefromstring(Storage::disk('public')->get($user->fresh()->avatar_path));
        // Top left red, top right green, bottom left blue, bottom right white.
        foreach ([[64, 64, [255, 0, 0]], [192, 64, [0, 255, 0]], [64, 192, [0, 0, 255]], [192, 192, [255, 255, 255]]] as [$x, $y, $expected]) {
            $color = imagecolorsforindex($avatar, imagecolorat($avatar, $x, $y));
            $this->assertEqualsWithDelta($expected, [$color['red'], $color['green'], $color['blue']], 40, "at {$x},{$y}");
        }
    }

    /** A JPEG whose pixels are stored the way a camera with this orientation tag stores them. */
    private function photo(int $orientation): string
    {
        [$width, $height] = [96, 64];
        [$storedWidth, $storedHeight] = $orientation > 4 ? [$height, $width] : [$width, $height];
        $stored = imagecreatetruecolor($storedWidth, $storedHeight);

        for ($y = 0; $y < $storedHeight; $y++) {
            for ($x = 0; $x < $storedWidth; $x++) {
                // Where this stored pixel belongs in the upright picture, per the EXIF definition.
                [$left, $top] = match ($orientation) {
                    1 => [$x, $y],
                    2 => [$width - 1 - $x, $y],
                    3 => [$width - 1 - $x, $height - 1 - $y],
                    4 => [$x, $height - 1 - $y],
                    5 => [$y, $x],
                    6 => [$width - 1 - $y, $x],
                    7 => [$width - 1 - $y, $height - 1 - $x],
                    8 => [$y, $height - 1 - $x],
                };
                $right = $left >= $width / 2;
                imagesetpixel($stored, $x, $y, $top < $height / 2 ? ($right ? 0x00FF00 : 0xFF0000) : ($right ? 0xFFFFFF : 0x0000FF));
            }
        }

        ob_start();
        imagejpeg($stored, null, 100);
        $jpeg = ob_get_clean();

        // APP1 segment: a big-endian TIFF with the single tag 0x0112 (orientation).
        $exif = "Exif\0\0MM\0*".pack('NnnnNnnN', 8, 1, 0x0112, 3, 1, $orientation, 0, 0);

        return substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);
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
