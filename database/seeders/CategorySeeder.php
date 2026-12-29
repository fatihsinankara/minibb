<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Safe for production: adds missing categories and never changes existing ones. */
class CategorySeeder extends Seeder
{
    /** [name, description, staff only, children as name => description] */
    private const CATEGORIES = [
        ['Duyurular', 'Forumla ilgili resmi duyurular.', true, []],
        ['Genel', 'Sunucular, teknoloji ve topluluk üzerine sohbet.', false, [
            'Tanışma' => 'Yeni üyeler kendini tanıtsın.',
            'Haberler' => 'Hosting ve teknoloji dünyasından gelişmeler.',
        ]],
        ['Teklifler', 'Sunucu, hosting ve alan adı fırsatları.', false, [
            'VPS Teklifleri' => 'Sanal sunucu kampanyaları.',
            'Dedicated Teklifleri' => 'Fiziksel sunucu kampanyaları.',
            'Hosting ve Alan Adı' => 'Paylaşımlı hosting, reseller ve alan adı fırsatları.',
        ]],
        ['Sağlayıcılar', 'Firmalar hakkında deneyim, soru ve görüşler.', false, []],
        ['Yardım', 'Takıldığın yerde topluluğa sor.', false, [
            'Linux ve Sunucu Yönetimi' => 'Kurulum, yapılandırma ve sorun giderme.',
            'Ağ ve Güvenlik' => 'DNS, güvenlik duvarı, DDoS ve sertifikalar.',
            'Web ve Yazılım' => 'Web sunucuları, veritabanları ve kod.',
        ]],
        ['İncelemeler', 'Test sonuçları ve uzun süreli kullanım yorumları.', false, []],
        ['Rehberler', 'Adım adım anlatımlar.', false, []],
        ['Konu Dışı', 'Gündelik her şey.', false, []],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $position => [$name, $description, $staffOnly, $children]) {
            $parent = $this->add($name, $description, $position, null, $staffOnly);

            foreach (array_keys($children) as $childPosition => $child) {
                $this->add($child, $children[$child], $childPosition, $parent->id, false);
            }
        }
    }

    private function add(string $name, string $description, int $position, ?int $parentId, bool $staffOnly): Category
    {
        return Category::firstOrCreate(['slug' => Str::slug($name, '-', 'tr')], [
            'name' => $name,
            'description' => $description,
            'position' => $position,
            'parent_id' => $parentId,
            'is_staff_only' => $staffOnly,
        ]);
    }
}
