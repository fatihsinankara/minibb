<?php

namespace Tests\Feature\Admin;

use App\Models\Ad;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Forum\ForumTestCase;

class AdTest extends ForumTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->actingAs(User::factory()->admin()->create());
    }

    public function test_image_and_url_are_validated(): void
    {
        $data = ['name' => 'Sponsor', 'placement' => 'sidebar', 'url' => 'javascript:alert(1)',
            'starts_at' => '2027-01-02 10:00', 'ends_at' => '2027-01-01 10:00'];

        $this->post('/yonetim/reklamlar', $data)->assertSessionHasErrors(['url', 'image', 'ends_at']);

        foreach ([
            UploadedFile::fake()->createWithContent('a.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->image('big.png')->size(1025),
        ] as $file) {
            $this->post('/yonetim/reklamlar', ['image' => $file] + $data)->assertSessionHasErrors('image');
        }

        $this->assertDatabaseCount('ads', 0);
    }

    public function test_dates_must_fit_a_timestamp_column(): void
    {
        $this->post('/yonetim/reklamlar', ['starts_at' => '2038-01-01 00:00', 'ends_at' => '2040-05-05 00:00'])
            ->assertSessionHasErrors(['starts_at', 'ends_at']);
    }

    public function test_old_files_are_deleted(): void
    {
        $data = ['name' => 'Sponsor', 'placement' => 'footer', 'url' => 'https://example.com', 'is_active' => '1'];

        $this->post('/yonetim/reklamlar', $data + ['image' => UploadedFile::fake()->image('a.png')])->assertSessionHasNoErrors();
        $ad = Ad::sole();
        $first = $ad->image_path;
        Storage::disk('public')->assertExists($first);

        $this->put("/yonetim/reklamlar/{$ad->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame($first, $ad->refresh()->image_path);

        $this->put("/yonetim/reklamlar/{$ad->id}", $data + ['image' => UploadedFile::fake()->image('b.gif')])->assertSessionHasNoErrors();
        $second = $ad->refresh()->image_path;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->delete("/yonetim/reklamlar/{$ad->id}")->assertRedirect();
        Storage::disk('public')->assertMissing($second);
        $this->assertModelMissing($ad);
    }

    public function test_schedule_round_trips_through_the_form(): void
    {
        $ad = Ad::factory()->create();

        $this->put("/yonetim/reklamlar/{$ad->id}", [
            'name' => 'Sponsor', 'placement' => 'footer', 'url' => 'https://example.com', 'starts_at' => '2027-01-02T10:00',
        ])->assertSessionHasNoErrors();

        $this->assertSame('2027-01-02 10:00:00', $ad->refresh()->starts_at->toDateTimeString());
        $this->get("/yonetim/reklamlar/{$ad->id}/duzenle")->assertSee('2027-01-02T10:00');
    }
}
