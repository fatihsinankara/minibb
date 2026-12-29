<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Local demo content: 25 users, 80 discussions, 600 comments. Does nothing if discussions already exist. */
class DemoSeeder extends Seeder
{
    private const USERS = [
        'mertkaya', 'zeynep_a', 'sunucucu', 'kernelpanik', 'ayse_dev', 'bulutbey', 'root_emre', 'pingci', 'selin_y',
        'debianci', 'nginxsever', 'hakan34', 'elifnet', 'vpsavcisi', 'tahsin', 'gokce_o', 'iptables', 'burak_s',
        'derya_k', 'yedekci', 'onur_ops', 'cemile', 'tunahan', 'fiber_fan', 'nihat06',
    ];

    private const PROVIDERS = ['Anadolu Bulut', 'Marmara Host', 'Toros Server', 'Ege Network', 'Kuzey VDS', 'Poyraz DC'];

    private const SUBJECTS = [
        'Nginx', 'Debian 13', 'MariaDB', 'Redis', 'WireGuard', 'Docker', 'PHP-FPM', 'ZFS', 'Postfix', 'fail2ban',
    ];

    /** Title templates and opening posts per category slug. {p} = provider, {s} = software. */
    private const TOPICS = [
        'duyurular' => [
            ['Forum kuralları güncellendi', 'Teklif bölümünde paylaşım kurallarını netleştirdik. Açmadan önce bir göz atın.'],
            ['Planlı bakım duyurusu', 'Bu hafta gece saatlerinde kısa bir bakım yapılacak. Birkaç dakikalık kesinti olabilir.'],
        ],
        'tanisma' => [['Herkese selam, yeni üyeyim', 'Bir süredir okuyordum, sonunda üye oldum. Evde küçük bir sunucuyla uğraşıyorum.']],
        'haberler' => [
            ['{p} yeni İstanbul lokasyonunu açtı', 'Duyuruya göre ilk hafta kurulum ücreti alınmayacakmış. Deneyen var mı?'],
            ['{s} için yeni güvenlik güncellemesi yayınlandı', 'Sunucularınızı güncellemeyi unutmayın. Ben sabah geçtim, sorun çıkmadı.'],
        ],
        'vps-teklifleri' => [['{p}: 2 vCPU 4 GB NVMe VPS kampanyası', 'Yıllık ödemede indirim var. Trafik 2 TB, lokasyon İstanbul.']],
        'dedicated-teklifleri' => [['{p} fiziksel sunucuda stok fiyatı', 'Ryzen işlemcili birkaç makine kalmış. Kurulum aynı gün yapılıyor.']],
        'hosting-ve-alan-adi' => [['{p} reseller paketi fırsatı', 'İlk üç ay indirimli. Panel dahil, yedekleme haftalık.']],
        'saglayicilar' => [
            ['{p} kullanan var mı?', 'Fiyatlar iyi görünüyor ama destek hızını merak ediyorum. Deneyiminizi yazar mısınız?'],
            ['{p} destek süresi hakkında', 'Açtığım talebe iki gündür dönüş yok. Sizde de böyle mi?'],
        ],
        'linux-ve-sunucu-yonetimi' => [['{s} güncellemesinden sonra servis başlamıyor', 'Loglara baktım ama net bir hata göremedim. Nereden başlamalıyım?']],
        'ag-ve-guvenlik' => [['{s} ile güvenli erişim nasıl kurulur?', 'Sunucuya sadece kendi cihazlarımdan bağlanmak istiyorum. Önerisi olan var mı?']],
        'web-ve-yazilim' => [['{s} bellek kullanımı çok yüksek', '4 GB makinede sürekli takas alanına düşüyor. Ayar önerisi olan?']],
        'incelemeler' => [['{p} VPS: üç aylık kullanım notlarım', 'Disk hızı tutarlı, ağ tarafı akşamları biraz yavaşlıyor. Genel olarak memnunum.']],
        'rehberler' => [['Sıfırdan {s} kurulumu', 'Temiz bir sunucuda adımları sırayla anlattım. Eksik gördüğünüz yeri yazın.']],
        'konu-disi' => [
            ['Evde kullandığınız mini bilgisayar hangisi?', 'Sessiz ve az elektrik harcayan bir şey arıyorum.'],
            ['Bugün sunucuda ne bozdunuz?', 'Ben güvenlik duvarında kendimi dışarıda bıraktım. Sizinkiler?'],
        ],
    ];

    private const REPLIES = [
        'Ben de aynısını yaşadım, güncellemeyle düzeldi.',
        'Loglardan ilgili satırları paylaşır mısın? Ona göre bakalım.',
        'Altı aydır kullanıyorum, şimdilik bir sorun yaşamadım.',
        'Fiyat güzel ama yenileme ücretine dikkat et.',
        'Destek tarafı hafta sonu yavaş kalıyor.',
        'Önce yedek al, sonra dene.',
        'Bence en temiz yol sıfırdan kurmak.',
        'Teşekkürler, tam aradığım şeydi.',
        'Takip ediyorum, sonucu yazarsan sevinirim.',
        'Ayar dosyasını kontrol ettin mi? Bende bir satır eksikmiş.',
        'Test IP adresi veriyorlar mı acaba?',
        'Bu bütçeye gayet makul görünüyor.',
        'Disk testi sonucunu da ekleyebilir misin?',
        'Akşam saatlerinde gecikme biraz artıyor, onun dışında iyi.',
        'Dokümantasyonda anlatılıyor ama örnek az.',
        'Ben başka bir sağlayıcıya geçtim, daha memnunum.',
        'Elinize sağlık, güzel anlatım.',
        'Kesin bir şey söylemek zor, sürüm numarası nedir?',
    ];

    public function run(): void
    {
        if (Discussion::withTrashed()->exists()) {
            $this->command?->warn('Discussions already exist, demo content skipped.');

            return;
        }

        DB::transaction(function () {
            $users = $this->users();
            $this->content($users);
        });

        Artisan::call('forum:recount');
    }

    /** @return list<User> */
    private function users(): array
    {
        return array_map(function (string $username, int $i) {
            $joined = now()->subDays(random_int(100, 500));

            $user = User::firstOrNew(['username' => $username]);

            if (! $user->exists) {
                $user->forceFill([
                    'email' => str_replace('.', '_', $username).'@example.com',
                    'email_verified_at' => $joined,
                    // Nobody can sign in as a demo user.
                    'password' => Hash::make(Str::random(64)),
                    'role' => $i < 2 ? Role::Moderator : Role::Member,
                    'created_at' => $joined,
                    'updated_at' => $joined,
                ])->save();
            }

            return $user;
        }, self::USERS, array_keys(self::USERS));
    }

    /** @param list<User> $users */
    private function content(array $users): void
    {
        $categories = Category::whereIn('slug', array_keys(self::TOPICS))->get()->keyBy('slug');
        $slugs = $categories->keys()->all();
        $discussions = [];

        for ($i = 0; $i < 80; $i++) {
            $slug = $slugs[$i % count($slugs)];
            $category = $categories[$slug];
            [$title, $body] = self::TOPICS[$slug][intdiv($i, count($slugs)) % count(self::TOPICS[$slug])];
            $title = strtr($title, ['{p}' => $this->pick(self::PROVIDERS), '{s}' => $this->pick(self::SUBJECTS)]);
            $createdAt = now()->subMinutes(random_int(60, 90 * 24 * 60));

            $discussion = new Discussion(['title' => $title, 'body' => $body]);
            $discussion->forceFill([
                'category_id' => $category->id,
                // The first two users are moderators; only they post announcements.
                'user_id' => $users[$category->is_staff_only ? random_int(0, 1) : random_int(0, count($users) - 1)]->id,
                'views_count' => random_int(15, 900),
                'pinned_at' => $i === 0 ? $createdAt : null,
                'locked_at' => in_array($i, [13, 41], true) ? $createdAt : null,
                'last_activity_at' => $createdAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ])->save();

            $discussions[] = $discussion;
        }

        // 600 comments: everyone gets a few, the first ones are busy enough to have several pages.
        $perDiscussion = array_fill(0, 80, 0);
        $perDiscussion[1] = 55;
        $perDiscussion[2] = 34;

        for ($left = 600 - 89; $left > 0; $left--) {
            $perDiscussion[random_int(3, 79)]++;
        }

        foreach ($discussions as $i => $discussion) {
            $start = $discussion->created_at->getTimestamp();
            $times = [];

            for ($n = 0; $n < $perDiscussion[$i]; $n++) {
                $times[] = random_int($start + 1, now()->getTimestamp());
            }

            sort($times);

            foreach ($times as $time) {
                $at = Carbon::createFromTimestamp($time, config('app.timezone'));

                (new Comment(['body' => $this->pick(self::REPLIES)]))->forceFill([
                    'discussion_id' => $discussion->id,
                    'user_id' => $users[random_int(0, count($users) - 1)]->id,
                    'created_at' => $at,
                    'updated_at' => $at,
                ])->save();
            }
        }
    }

    /** @param list<string> $items */
    private function pick(array $items): string
    {
        return $items[random_int(0, count($items) - 1)];
    }
}
