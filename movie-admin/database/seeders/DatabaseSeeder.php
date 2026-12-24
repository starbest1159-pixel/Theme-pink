<?php

namespace Database\Seeders;

use App\Models\Bank;
use App\Models\Genre;
use App\Models\Member;
use App\Models\Movie;
use App\Models\News;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1) บัญชีผู้ดูแลสูงสุด (อ่านจาก .env)
        User::firstOrCreate(
            ['email' => env('ADMIN_SEED_EMAIL', 'admin@example.com')],
            ['name' => 'ผู้ดูแลระบบ', 'role' => 'super_admin', 'is_active' => true,
                'password' => env('ADMIN_SEED_PASSWORD', 'ChangeMe!2026')]
        );

        // 2) หมวดหมู่หนัง
        $genreNames = ['แอ็คชัน', 'ดราม่า', 'ตลก', 'สยองขวัญ', 'ไซไฟ', 'โรแมนติก', 'แอนิเมชัน', 'ระทึกขวัญ'];
        foreach ($genreNames as $i => $name) {
            Genre::firstOrCreate(['name' => $name], ['slug' => Genre::makeUniqueSlug($name), 'sort_order' => $i]);
        }

        // ข้อมูลตัวอย่างจะสร้างเมื่อ APP_ENV=local เท่านั้น
        if (! app()->environment('local') || Movie::exists()) {
            return;
        }

        // 3) บัญชีธนาคาร
        $bank = Bank::create(['bank_name' => 'ธนาคารกสิกรไทย', 'account_name' => 'บริษัท มูฟวี่ เดโม่ จำกัด', 'account_no' => '123-4-56789-0', 'branch' => 'สยามพารากอน']);
        Bank::create(['bank_name' => 'ธนาคารไทยพาณิชย์', 'account_name' => 'บริษัท มูฟวี่ เดโม่ จำกัด', 'account_no' => '987-6-54321-0', 'branch' => 'เซ็นทรัลเวิลด์']);

        // 4) หนังตัวอย่าง
        $samples = [
            ['เงาในหมอก', 'Shadow in the Fog', 2024, 118, '15+', 7.4, 'แอ็คชัน', 'ระทึกขวัญ', 0],
            ['รักสุดท้ายที่ปลายฟ้า', 'Last Love Beyond the Sky', 2023, 104, 'PG', 8.1, 'โรแมนติก', 'ดราม่า', 59],
            ['บ้านเลขที่ 13', 'House No. 13', 2025, 97, '18+', 6.8, 'สยองขวัญ', 'ระทึกขวัญ', 79],
            ['ดาวเคราะห์ไร้เสียง', 'Silent Planet', 2025, 142, '13+', 8.6, 'ไซไฟ', 'แอ็คชัน', 99],
            ['วันหยุดสุดป่วน', 'Chaos Holiday', 2022, 95, 'G', 6.9, 'ตลก', 'แอนิเมชัน', 0],
            ['ครอบครัวกลางพายุ', 'Family in the Storm', 2021, 126, '13+', 7.9, 'ดราม่า', 'ดราม่า', 49],
            ['นักล่าเงา', 'Shadow Hunter', 2026, 110, '15+', 7.1, 'แอ็คชัน', 'ไซไฟ', 99],
            ['ป่าเวหา', 'Forest of Skies', 2024, 88, 'G', 7.7, 'แอนิเมชัน', 'ตลก', 39],
            ['คืนสุดท้ายที่โรงแรม', 'Last Night at the Hotel', 2023, 101, '18+', 7.0, 'สยองขวัญ', 'ระทึกขวัญ', 69],
            ['รักวุ่นวายสุดสัปดาห์', 'Weekend Mess', 2025, 99, '13+', 6.5, 'ตลก', 'โรแมนติก', 0],
            ['จดหมายจากอนาคต', 'Letters from Tomorrow', 2026, 121, 'PG', 8.3, 'ไซไฟ', 'ดราม่า', 89],
            ['ฉบับร่าง: โปรเจกต์ลับ', 'Project Untitled', 2027, 100, '15+', null, 'แอ็คชัน', 'แอ็คชัน', 0],
        ];
        $genreIds = Genre::pluck('id', 'name');
        $movies = [];
        foreach ($samples as $i => [$title, $en, $year, $min, $age, $score, $g1, $g2, $price]) {
            $draft = $i === count($samples) - 1;
            $m = Movie::create([
                'title' => $title, 'original_title' => $en, 'slug' => Movie::makeUniqueSlug($en),
                'synopsis' => "เรื่องย่อของ \"{$title}\" — ข้อมูลตัวอย่างสำหรับทดสอบระบบหลังบ้าน",
                'release_year' => $year, 'duration_min' => $min, 'age_rating' => $age, 'imdb_score' => $score,
                'director' => 'ผู้กำกับตัวอย่าง', 'country' => 'ไทย', 'language' => 'ไทย',
                'is_premium' => $price > 0, 'price' => $price, 'is_featured' => $i < 3,
                'status' => $draft ? 'draft' : 'published', 'views' => $draft ? 0 : random_int(120, 9800),
                'published_at' => $draft ? null : now()->subDays(random_int(5, 300)),
            ]);
            $m->genres()->sync(array_unique([$genreIds[$g1], $genreIds[$g2]]));
            if (! $draft) {
                $movies[] = $m;
            }
        }

        // 5) สมาชิก
        $members = [];
        foreach ([['สมชาย', 'ใจดี'], ['สมหญิง', 'รักหนัง'], ['วิชัย', 'มั่นคง'], ['มาลี', 'สุขสันต์'], ['ธนากร', 'เจริญสุข'], ['พิมพ์ชนก', 'วงศ์ทอง']] as $i => [$f, $l]) {
            $members[] = Member::create([
                'first_name' => $f, 'last_name' => $l, 'email' => "member".($i + 1)."@example.com",
                'phone' => '08'.random_int(10000000, 99999999), 'gender' => $i % 2 ? 'female' : 'male',
                'password' => 'password1234', 'status' => 'active',
            ]);
        }

        // 6) คำสั่งซื้อย้อนหลัง 6 เดือน (ให้กราฟรายได้มีข้อมูล)
        $paidMovies = array_values(array_filter($movies, fn ($m) => $m->price > 0));
        for ($i = 0; $i < 40; $i++) {
            $movie = $paidMovies[array_rand($paidMovies)];
            $date = now()->subDays(random_int(0, 180));
            $status = ['paid', 'paid', 'paid', 'pending', 'cancelled'][random_int(0, 4)];
            Order::unguarded(fn () => Order::create([
                'order_no' => Order::generateNumber(), 'member_id' => $members[array_rand($members)]->id,
                'movie_id' => $movie->id, 'bank_id' => $bank->id, 'type' => random_int(0, 1) ? 'rent' : 'buy',
                'amount' => $movie->price, 'status' => $status,
                'paid_at' => $status === 'paid' ? $date : null,
                'created_at' => $date, 'updated_at' => $date,
            ]));
        }

        // 7) ข่าว
        News::create(['title' => 'เปิดให้บริการระบบเช่าหนังออนไลน์', 'slug' => News::makeUniqueSlug('opening'), 'excerpt' => 'พบกับหนังใหม่ทุกสัปดาห์',
            'body' => '<p>ขอต้อนรับสู่บริการใหม่ของเรา ข้อความตัวอย่างสำหรับทดสอบระบบ</p>', 'is_published' => true, 'published_at' => now()->subDays(3)]);
    }
}
