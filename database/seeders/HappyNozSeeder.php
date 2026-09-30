<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Happy Noz range from the supplier brochure (One Venture Company Limited, 2026): the five core patch
 * series plus the other One Venture products. Safe to run again (matched by SKU): texts, specifications
 * and package photos are refreshed, while price, stock, visibility and staff-uploaded photos are kept.
 * New products start hidden with price 0 until staff set the real price and stock in the admin.
 *
 *   php artisan db:seed --class=HappyNozSeeder
 */
class HappyNozSeeder extends Seeder
{
    private const MAKER = 'One Venture Company Limited (Тайланд)';

    private const STANDARDS = 'GMP · ISO 9001:2015 · ISO 22716:2007';

    private const BRAND_TEXT = 'Happy Noz бол Тайландын уламжлалт эмийн ургамлын аргыг орчин үеийн хэрэглээнд тохируулсан брэнд юм. Эмийн ургамлаас гаргаж авсан 100% органик эфирийн тосыг олон давхар наалтад шингээсэн бөгөөд наалтаас үнэр аажмаар ялгарч, орчиндоо тархана. Хамар битүүрэхэд улаан сонгино үнэрлэдэг ардын уламжлалт аргаас санаа нь төрж, Чулалонгкорны их сургуулийн эм зүйчдийн оролцоотойгоор эфирийн тос шингээсэн наалт болгон хөгжүүлжээ.'
        ."\n\nҮйлдвэрлэгч One Venture Company Limited нь 2014 онд байгуулагдсан, эмийн ургамлын гаралтай бүтээгдэхүүн үйлдвэрлэдэг Тайландын компани бөгөөд бүтээгдэхүүнээ дэлхийн 40 оронд экспортолдог. GMP, ISO 9001:2015, ISO 22716:2007 стандартын дагуу үйлдвэрлэдэг; эфирийн тос нь USDA Organic гэрчилгээтэй.";

    /** The four oils every core series is built on: [mn, en, role]. */
    private const BASE_OILS = [
        ['Улаан сонгины тос', 'Red Onion Oil', 'Happy Noz-ын гол орц.'],
        ['Лавандагийн тос', 'Lavender Oil', 'Зөөлөн, цэцгийн үнэр өгнө.'],
        ['Гааны тос', 'Peppermint Oil', 'Сэрүүцүүлэх үнэр өгнө.'],
        ['Эвкалиптын тос', 'Eucalyptus Oil', 'Цэвэр, сэргэг үнэр өгнө.'],
    ];

    private const FEATURES = "Онцлог:\n• Олон давхаргат бүтэц — эфирийн тосыг шингээж аваад, үнэрийг нь аажмаар, удаан хугацаанд ялгаруулдаг.\n• 12 цаг хүртэл үнэртэй.\n• Дахин наах боломжтой — нэг наалтыг 20 хүртэл удаа хуулж, өөр газар дахин наана.\n• Жижиг, авсаархан — нэмэлт бэлтгэл, төхөөрөмж шаардлагагүй, өдөр бүр болон аялалд авч явахад хялбар.";

    private const PATCH_USAGE = "Хэрэглэх заавар:\n1. Савлагааг нээж, наалтын ард талын хамгаалалтын цаасыг хуулна.\n2. Хувцас, амны хаалтны гадна тал, сэнс, агааржуулагчийн тохирох хэсэг зэрэг зааварт заасан гадаргуу дээр наана.\n3. Наамагц ургамлын үнэр ялгарч эхэлнэ. Үнэр 12 цаг хүртэл хадгалагдана.\n4. Наалтыг 20 хүртэл удаа хуулж, өөр газар дахин наах боломжтой.";

    private const WARNING = "Анхааруулга:\n• Наалтыг арьс, нүд, хамрын салст бүрхүүлд шууд хүргэж болохгүй.\n• Хүүхдэд хэрэглэхдээ наалтыг хүүхэд ам руугаа хийж чадахгүй газар наана.\n• G6PD ферментийн дутагдалтай хүн, нярай хүүхэд болон үнэрт бүтээгдэхүүнд мэдрэг хүмүүс хэрэглэхээсээ өмнө эмч, мэргэжилтэнтэй зөвлөлдөнө үү.\n• Савлагаан дээрх зааврыг дагана уу.";

    /** Core series: [sku, type, color, image, key oil (mn, en) or null, purpose, key ingredient note, when to use]. */
    private const SERIES = [
        ['HN-ORIGINAL', 'Original', 'нил ягаан', 'original', null,
            'Original нь хамар битүүрэх, нус гоожих үед хэрэглэх үндсэн цуврал юм. Улаан сонгины тос дээр суурилсан дөрвөн төрлийн эфирийн тосыг нэг наалтад хослуулсан бөгөөд сэргэг, зөөлөн үнэртэй.',
            "Гол орц: улаан сонгино\nХамар битүүрэхэд улаан сонгино үнэрлэдэг уламжлалт аргыг орчин үеийн наалт хэлбэрт оруулснаар Happy Noz бий болсон. Сонгины тос нь энэ цувралын гол орц юм. Гааны сэрүүцүүлэх, эвкалиптын сэргэг үнэр түүнийг нөхөж, лаванда зөөлөн, тайван мэдрэмж өгнө.",
            'Хамар битүүрч, тунгалаг нус гоожих үед хэрэглэнэ. Ханиадны шинж тэмдэггүй үед ч өдөр бүр хэрэглэж болно.'],
        ['HN-ANTIBAC', 'Anti-Bac', 'цэнхэр', 'antibac', ['Цайны модны тос', 'Tea Tree Oil'],
            'Цайны модны тос нэмсэн, цэвэр сэргэг үнэртэй цэнхэр цуврал. Anti-Bac наалтыг өтгөн нус гарч, хамар битүүрсэн үед хэрэглэнэ.',
            "Гол орц: цайны мод\nЦайны модны тосыг нянгийн эсрэг чиглэлтэй найрлага бүрдүүлэх зорилгоор нэмсэн бөгөөд энэ нь Anti-Bac цувралын гол ялгаа юм. Улаан сонгины тос дээр эвкалипт, гааны сэргэг үнэр болон лавандагийн зөөлөн үнэрийг нэмсэн.",
            'Хамар битүүрч, шар эсвэл ногоовтор өтгөн нус гарах үед хэрэглэнэ. Ханиадны шинж тэмдэггүй үед ч өдөр бүр хэрэглэж болно.'],
        ['HN-ANTIVIRUS', 'Anti-Virus', 'ногоон', 'antivirus', ['Куркумагийн тос', 'Turmeric Oil'],
            'Куркумагийн тосыг Happy Noz-ын үндсэн найрлагатай хослуулсан ногоон цуврал. Anti-Virus наалтыг ханиад хүрч хамар битүүрэх, нус гоожих үед хэрэглэнэ.',
            "Гол орц: куркума\nКуркумагийн тосыг вирусийн эсрэг чиглэлтэй, дархлааг дэмжих зорилгоор энэ цувралд нэмсэн. Улаан сонгины тос дээр гаа, эвкалиптын сэргэг үнэрийг нэмж, лавандагаар зөөлрүүлсэн.",
            'Ханиад хүрч, хамар битүүрэх, нус гоожих үед хэрэглэнэ. Ханиадны шинж тэмдэггүй үед ч өдөр бүр хэрэглэж болно.'],
        ['HN-DETOX', 'Detox PM2.5', 'улбар шар', 'detox', ['Хадаасан цэцгийн тос', 'Clove Oil'],
            'Хотын утаа, тоостой орчинд өдөр бүр хэрэглэхэд зориулсан хадаасан цэцгийн тостой цуврал. Detox PM2.5 наалтыг утаа, тоосноос болж хамар, хоолой эвгүйрхэх үед хэрэглэнэ.',
            "Гол орц: хадаасан цэцэг\nХадаасан цэцгийн тос антиоксидант шинж чанартай тул энэ цувралын гол орцоор сонгосон. Түүний дулаан, халуун ногооны үнэрийг улаан сонгины тос, гааны сэрүүцүүлэх, эвкалиптын сэргэг, лавандагийн зөөлөн үнэртэй хослуулсан.",
            'Утаа, тоосноос болж хамар хорсох, хоолой загатнах, цочрох үед хэрэглэнэ. Ханиадны шинж тэмдэггүй үед ч өдөр бүр хэрэглэж болно.'],
        ['HN-ANTICOUGH', 'Anti-Cough', 'шар', 'anticough', ['Цагаан гааны тос', 'Ginger Oil'],
            'Ханиалгах, хоолой өвдөж загатнах үед хэрэглэх цагаан гааны тостой цуврал. Цагаан гааны дулаан үнэрийг бусад ургамлын сэргэг үнэртэй хослуулсан, шар савлагаатай наалт юм.',
            "Гол орц: цагаан гаа\nЦагаан гааны тосыг ханиалгах үед хэрэглэх, хоолойн эвгүй мэдрэмжийг намдаах зорилгоор найрлагад нэмсэн. Түүний дулаан үнэр гааны сэрүүцүүлэх, эвкалиптын сэргэг үнэртэй хослож, лаванда зөөлөн мэдрэмж өгнө.",
            'Ханиалгах, хоолой загатнах, өвдөх, цэр гарах үед хэрэглэнэ.'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $category = Category::where('slug', 'happynoz')->first()
                ?? Category::create(['name_mn' => 'Happy Noz', 'slug' => 'happynoz', 'sort_order' => 10, 'is_active' => true]);
            // All five series together; an image staff uploaded is kept.
            $category->forceFill(['image_path' => $category->image_path ?: 'images/happynoz/category.webp'])->save();
            $happyNoz = $this->brand('Happy Noz', 'happy-noz', true, 'images/happynoz/logo.webp', self::BRAND_TEXT);

            foreach (self::SERIES as $index => [$sku, $type, $color, $image, $keyOil, $purpose, $keyNote, $when]) {
                $oils = $keyOil ? [...self::BASE_OILS, [...$keyOil, "{$type} цувралын нэмэлт тос."]] : self::BASE_OILS;
                $this->product($sku, $category, $happyNoz, $index, [
                    'model' => $type,
                    'name_mn' => "Happy Noz Kids үнэрт наалт — {$type} ({$color})",
                    'name_en' => "Happy Noz Kids Runny Nose Relief Patch — {$type}".($keyOil ? " ({$keyOil[1]})" : ''),
                    'short_description_mn' => $purpose,
                ], implode("\n\n", [
                    $purpose,
                    $keyNote,
                    "Хэзээ хэрэглэх вэ?\n{$when}",
                    "Найрлага:\n".collect($oils)->map(fn ($oil) => "• {$oil[0]} ({$oil[1]}): {$oil[2]}")->implode("\n"),
                    self::FEATURES,
                    self::PATCH_USAGE,
                    self::WARNING,
                ]), [
                    ['Цуврал', "{$type} · {$color} савлагаа"],
                    ['Онцлог тос', $keyOil ? "{$keyOil[0]} ({$keyOil[1]})" : 'Үндсэн дөрвөн тос'],
                    ['Үндсэн найрлага', 'Улаан сонгино, лаванда, гаа, эвкалиптын тос'],
                    ['Хэрэглэх үе', $when],
                    ['Савлагаа', '1 хайрцагт 6 ширхэг'],
                    ['Үнэр үргэлжлэх хугацаа', '12 цаг хүртэл'],
                    ['Дахин наах', '20 хүртэл удаа'],
                    ['Наах газар', 'Хувцас, амны хаалтны гадна тал, сэнс, агааржуулагч'],
                    ['Хувилбар', 'Kids — хүүхдэд зориулсан савлагаа'],
                    ['Үйлдвэрлэгч', self::MAKER],
                    ['Стандарт', self::STANDARDS],
                ], ["{$image}.webp" => "Happy Noz Kids {$type} наалт, {$color} савлагаа", 'layers.webp' => 'Happy Noz наалтын давхаргууд ба байгалийн найрлага']);
            }

            $this->others($category, $happyNoz);
        });
    }

    /** Advanced, Focus, bath and wipes lines plus the sister brands Bug Guard and Puppy Noz. */
    private function others(Category $category, Brand $happyNoz): void
    {
        $bugGuard = $this->brand('Bug Guard', 'bug-guard', false, null, 'One Venture компанийн 2015 онд зах зээлд гаргасан анхны брэнд. Цитронелла, гуавын навч, эвкалиптын орцтой шумуул үргээх наалт.');
        $puppyNoz = $this->brand('Puppy Noz', 'puppy-noz', false, null, 'One Venture компанийн тэжээвэр амьтанд зориулсан, ургамлын орцтой шумуул үргээх наалтын брэнд.');
        $patchWarning = "Анхааруулга:\n• Наалтыг арьс, нүд, хамрын салст бүрхүүлд шууд хүргэж болохгүй.\n• G6PD ферментийн дутагдалтай хүн, нярай хүүхэд болон үнэрт бүтээгдэхүүнд мэдрэг хүмүүс хэрэглэхээсээ өмнө эмч, мэргэжилтэнтэй зөвлөлдөнө үү.\n• Савлагаан дээрх зааврыг дагана уу.";
        $patchUsage = "Хэрэглэх заавар:\n1. Савлагааг нээж, наалтын ард талын хамгаалалтын цаасыг хуулна.\n2. Хувцас эсвэл зааварт заасан гадаргуу дээр наана.\n3. Үнэр 12 цаг хүртэл хадгалагдана.";

        $items = [
            ['HN-MIGRA', $happyNoz, 'Advanced Migra', 'Happy Noz Advanced Migra Patch — ногоон цай, лаванда', 'Happy Noz Advanced Migra Patch',
                'Толгой өвдөх, мигрень хөдлөх үеийн эвгүй мэдрэмжийг хөнгөвчилж, тайвшрахад туслах зориулалттай наалт.',
                "Ногоон цай болон лавандагийн тосыг хослуулсан Advanced цувралын наалт. Толгой өвдөх, мигрень хөдлөх үеийн эвгүй мэдрэмжийг хөнгөвчилж, тайвшрахад туслах зориулалттай. Ажлын завгүй өдөр түр амсхийх эсвэл орой тайван амрахад тохиромжтой.\n\nНайрлага:\n• Ногоон цайны тос (Green Tea Oil)\n• Лавандагийн тос (Lavender Oil)\n\nНаалт жижиг, авсаархан тул өдөр бүр биедээ авч явахад хялбар.\n\n{$patchUsage}\n\n{$patchWarning}",
                [['Цуврал', 'Happy Noz Advanced'], ['Бүтээгдэхүүний хэлбэр', 'Эфирийн тос шингээсэн наалт'], ['Найрлага', 'Green Tea Oil • Lavender Oil'], ['Үнэр үргэлжлэх хугацаа', '12 цаг хүртэл'], ['Үйлдвэрлэгч', self::MAKER]],
                ['migra.webp' => 'Happy Noz Advanced Migra Patch']],
            ['HN-YLANG', $happyNoz, 'Advanced Ylang Ylang', 'Happy Noz Advanced Ylang Ylang Patch — иланг-иланг, лаванда', 'Happy Noz Advanced Ylang Ylang Patch',
                'Амарч, тайвшрахад зориулсан иланг-иланг болон лавандагийн тостой наалт.',
                "Иланг-иланг болон лавандагийн тостой Advanced цувралын наалт. Амарч, тайвшрахад зориулсан бөгөөд Чулалонгкорны их сургуулийн эм зүйчдийн оролцоотойгоор боловсруулсан.\n\nНайрлага:\n• Иланг-илангийн тос (Ylang Ylang Oil)\n• Лавандагийн тос (Lavender Oil)\n\nНаалт жижиг, авсаархан тул өдөр бүр биедээ авч явахад хялбар.\n\n{$patchUsage}\n\n{$patchWarning}",
                [['Цуврал', 'Happy Noz Advanced'], ['Бүтээгдэхүүний хэлбэр', 'Эфирийн тос шингээсэн наалт'], ['Найрлага', 'Ylang Ylang Oil • Lavender Oil'], ['Үнэр үргэлжлэх хугацаа', '12 цаг хүртэл'], ['Үйлдвэрлэгч', self::MAKER]],
                ['ylang-ylang.webp' => 'Happy Noz Advanced Ylang Ylang Patch']],
            ['HN-FOCUS', $happyNoz, 'Focus Patch', 'Happy Noz Focus Patch — анхаарал төвлөрүүлэх наалт', 'Happy Noz Focus Patch',
                'Хичээл хийх, ажиллах, ном унших үед хэрэглэх, анхаарал төвлөрүүлэхэд зориулсан эфирийн тостой наалт.',
                "Хичээл хийх, ажиллах, ном унших үед хэрэглэхэд тохиромжтой. Focus Patch нь нимбэг, розмарин, гаа, лаванда, улаан сонгины тосыг хослуулсан, анхаарал төвлөрүүлэхэд зориулсан наалт юм.\n\nНайрлага:\n• Нимбэгийн тос (Lemon Oil), розмарины тос (Rosemary Oil) — нимбэгийн сэргэг, розмарины ургамлын үнэр\n• Гааны тос (Peppermint Oil), лавандагийн тос (Lavender Oil) — гааны сэрүүн, лавандагийн зөөлөн үнэр\n• Улаан сонгины тос (Special Red Onion Oil) — Happy Noz-ын үндсэн тос\n\nСудалгаа:\nFocus Patch-ийн судалгааны мэдээлэлд Mae Fah Luang их сургуулийн Neuroscience Center-ийн танин мэдэхүйн үнэлгээ болон тархины цахилгаан бичлэгийн (EEG) хэмжилтийг дурдсан байна. Бүтээгдэхүүнийг дөрвөн долоо хоног тасралтгүй хэрэглэсний дараах сэргэг байдал, хариу үйлдлийн хурд, анхаарал төвлөрөлтийг хэмжсэн. Үр дүн хүн бүрт харилцан адилгүй байж болно.\n\n{$patchUsage}\n\n{$patchWarning}",
                [['Бүтээгдэхүүний хэлбэр', 'Эфирийн тос шингээсэн наалт'], ['Найрлага', 'Lemon • Rosemary • Peppermint • Lavender • Red Onion Oil'], ['Зориулалт', 'Хичээл хийх, ажиллах, ном унших үед'], ['Үнэр үргэлжлэх хугацаа', '12 цаг хүртэл'], ['Үйлдвэрлэгч', self::MAKER]],
                ['focus.webp' => 'Happy Noz Focus Patch-ийн найрлага']],
            ['HN-BATHBOMB', $happyNoz, 'Bath Bombs', 'Happy Noz Bath Bombs — эфирийн тостой ванны бөмбөлөг', 'Happy Noz Bath Bombs',
                'Усанд хийхэд уусаж, зөөлөн хөөс, тааламжтай үнэр ялгаруулдаг эфирийн тостой ванны бөмбөлөг.',
                "Happy Noz Bath Bombs нь усанд хийхэд уусаж, зөөлөн хөөс, тааламжтай үнэр ялгаруулдаг ванны бөмбөлөг юм. Гэртээ амарч, алжаалаа тайлахад зориулсан.\n\nҮнэрийн сонголт:\n• Lavender — лавандагийн зөөлөн, тайвшруулах үнэр\n• Turmeric — куркумагийн ургамлын үнэр\n• Tea Tree — цайны модны цэвэр, сэргэг үнэр\n• Clove — хадаасан цэцгийн дулаан, халуун ногооны үнэр\n• Ginger — цагаан гааны дулаан үнэр\n• Rose & Ylang Ylang — сарнай, иланг-илангийн цэцгийн үнэр\n• Royal Thai Massage — Тайландын спа төвийг санагдуулах үнэр\n\nХэрэглэх заавар:\n1. Ваннд бүлээн ус дүүргэнэ.\n2. Бөмбөлгийг усанд хийж, бүрэн уустал хүлээнэ.\n3. Үнэр, хөөсөөр амарч, усанд орно.\n\nАнхааруулга: нүдэнд орохоос сэргийлнэ. Арьс цочирвол хэрэглэхээ зогсооно. Хүүхдийн гар хүрэхгүй газар хадгална.",
                [['Бүтээгдэхүүний хэлбэр', 'Ванны бөмбөлөг'], ['Үнэрийн сонголт', 'Lavender, Turmeric, Tea Tree, Clove, Ginger, Rose & Ylang Ylang, Royal Thai Massage'], ['Үйлдвэрлэгч', self::MAKER]],
                ['bath-bombs.webp' => 'Happy Noz Bath Bombs ванны бөмбөлөг']],
            ['HN-POPWIPES', $happyNoz, 'Cool Fresh Pop Wipes', 'Happy Noz Cool Fresh Pop Wipes — сэрүүцүүлэх нойтон салфетка', 'Happy Noz Cool Fresh Pop Wipes',
                'Капсулыг дарж идэвхжүүлдэг, нүүр, биеэ арчихад зориулсан сэрүүцүүлэх нойтон салфетка.',
                "Cool Fresh Pop Wipes нь нүүр, биеэ арчихад зориулсан сэрүүцүүлэх нойтон салфетка юм. Савлагаан дахь жижиг капсулыг дарж идэвхжүүлээд хэрэглэнэ. Авсаархан тул өдөр бүр болон аялалд авч явахад тохиромжтой.\n\nНайрлага:\n• Centella Asiatica, нимбэг (Lemon), гаа (Peppermint) — арьсыг сэрүүцүүлж, сэргэг мэдрэмж өгнө.\n• Chamomile, Licorice — арьсыг чийгшүүлж, зөөлөн байлгахад тусална.\n• 100% байгальд задардаг материал. Спирт, парабен агуулаагүй.\n\nХэрэглэх заавар:\n1. Савлагаан дээрх капсулыг дарж салфеткийг идэвхжүүлнэ.\n2. Салфеткийг гаргаж, нүүр, биеэ арчина.\n\nАнхааруулга: нүдэнд хүргэхгүй. Арьс цочирвол хэрэглэхээ зогсооно.",
                [['Бүтээгдэхүүний хэлбэр', 'Сэрүүцүүлэх нойтон салфетка'], ['Найрлага', 'Centella Asiatica, Lemon, Peppermint, Chamomile, Licorice'], ['Материал', '100% байгальд задардаг'], ['Агуулаагүй', 'Спирт, парабен'], ['Үйлдвэрлэгч', self::MAKER]],
                ['pop-wipes.webp' => 'Happy Noz Cool Fresh Pop Wipes']],
            ['BG-PATCH', $bugGuard, 'Bug Guard', 'Bug Guard шумуул үргээх наалт', 'Bug Guard Mosquito Repellent Sticker',
                'Цитронелла, гуавын навч, эвкалиптын орцтой, 24 цаг хүртэл үйлчилдэг шумуул үргээх наалт.',
                "Bug Guard бол One Venture компанийн 2015 онд зах зээлд гаргасан анхны бүтээгдэхүүн юм. Гурван төрлийн ургамлын орцтой энэ наалтыг хувцас болон тохирох гадаргуу дээр наан хэрэглэнэ. Цэцэрлэгт хүрээлэнд алхах, аялалд явах, гадаа амрахдаа авч явахад хялбар.\n\nНайрлага:\n• Цитронелла (Citronella)\n• Гуавын навч (Guava Leaf)\n• Эвкалипт (Eucalyptus)\n\nОнцлог:\n• 24 цаг хүртэл үйлчилнэ.\n• Aedes болон Culex төрлийн шумуулыг үргээх үйлчилгээг нь туршилтаар шалгасан.\n\nХэрэглэх заавар:\n1. Наалтын ард талын хамгаалалтын цаасыг хуулна.\n2. Хувцас эсвэл зааварт заасан гадаргуу дээр наана.\n\nАнхааруулга: арьс, нүдэнд шууд хүргэхгүй. Хүүхдийн гар хүрэхгүй газар хадгална. Савлагаан дээрх зааврыг дагана уу.",
                [['Бүтээгдэхүүний хэлбэр', 'Шумуул үргээх наалт'], ['Найрлага', 'Citronella • Guava Leaf • Eucalyptus'], ['Үйлчлэх хугацаа', '24 цаг хүртэл'], ['Наах газар', 'Хувцас, тохирох гадаргуу'], ['Үйлдвэрлэгч', self::MAKER]],
                ['bug-guard.webp' => 'Bug Guard шумуул үргээх наалт ба найрлага']],
            ['PN-PATCH', $puppyNoz, 'Puppy Noz', 'Puppy Noz тэжээвэр амьтны шумуул үргээх наалт', 'Puppy Noz Mosquito Repellent Patch for Pets',
                'Тэжээвэр амьтанд зориулсан, ургамлын орцтой, 24 цаг хүртэл үйлчилдэг шумуул үргээх наалт.',
                "Puppy Noz нь тэжээвэр амьтанд зориулж боловсруулсан, ургамлын орцтой шумуул үргээх наалт юм. Тэжээвэр амьтантайгаа гадаа салхилах, хамт аялах үед болон гэрт нь амардаг хэсэгт хэрэглэхэд тохиромжтой.\n\nНайрлага:\n• Цитронелла (Citronella)\n• Гуавын навч (Guava Leaf)\n• Эвкалипт (Eucalyptus)\n\nХэрэглэх заавар:\n1. Наалтын ард талын хамгаалалтын цаасыг хуулна.\n2. Хүзүүвч, тор, хэвтэр болон амьтны ойролцоох тохирох гадаргуу дээр наана.\n3. 24 цаг хүртэл үйлчилнэ.\n\nАнхааруулга: наалтыг амьтан долоож, зажилж чадахгүй газар наана. Бүтээгдэхүүний зааврын дагуу амьтандаа тохируулан хэрэглэнэ.",
                [['Бүтээгдэхүүний хэлбэр', 'Ургамлын орцтой наалт'], ['Найрлага', 'Citronella • Guava Leaf • Eucalyptus'], ['Үйлчлэх хугацаа', '24 цаг хүртэл'], ['Наах газар', 'Хүзүүвч, тор, хэвтэр, ойролцоох гадаргуу'], ['Үйлдвэрлэгч', self::MAKER]],
                ['puppy-noz.webp' => 'Puppy Noz тэжээвэр амьтны шумуул үргээх наалт']],
        ];
        foreach ($items as $index => [$sku, $brand, $model, $nameMn, $nameEn, $short, $description, $specs, $images]) {
            $this->product($sku, $category, $brand, 10 + $index, ['model' => $model, 'name_mn' => $nameMn, 'name_en' => $nameEn, 'short_description_mn' => $short], $description, $specs, $images);
        }
    }

    /** Finds the brand by slug or name; details staff already filled in are kept. */
    private function brand(string $name, string $slug, bool $active, ?string $logo, string $description): Brand
    {
        $brand = Brand::where('slug', $slug)->first() ?? Brand::where('name', $name)->first() ?? new Brand(['name' => $name, 'sort_order' => 10, 'is_active' => $active]);
        $brand->forceFill([
            'country' => $brand->country ?: 'Тайланд',
            'website' => $brand->website ?: 'https://happynoz.co.th/en/',
            'description_mn' => $brand->description_mn ?: $description,
            'logo_path' => $brand->logo_path ?: $logo,
        ])->save();

        return $brand;
    }

    /** @param array<string, string> $images file in public/images/happynoz => alt text, first is primary */
    private function product(string $sku, Category $category, Brand $brand, int $order, array $names, string $description, array $specs, array $images): void
    {
        $product = Product::firstOrNew(['sku' => $sku]);
        $product->fill([...$names, 'category_id' => $category->id, 'brand_id' => $brand->id, 'description_mn' => $description, 'manufacturer_country' => 'Тайланд', 'sort_order' => $order]);
        if (! $product->exists) {
            // Hidden until staff enter the real price and stock.
            $product->fill(['price' => 0, 'stock_quantity' => 0, 'is_active' => false, 'is_featured' => false]);
        }
        $product->save();

        // Package photos are refreshed; photos staff uploaded (storage/products/...) are left alone.
        $product->images()->where('path', 'like', 'images/happynoz/%')->delete();
        $hasOwn = $product->images()->exists();
        foreach (array_keys($images) as $position => $file) {
            $product->images()->create([
                'path' => 'images/happynoz/'.$file,
                'alt_mn' => $images[$file],
                'is_primary' => ! $hasOwn && $position === 0,
                'sort_order' => ($hasOwn ? 10 : 0) + $position,
            ]);
        }

        $product->specifications()->delete();
        $product->specifications()->createMany(collect($specs)
            ->map(fn ($row, $position) => ['label_mn' => $row[0], 'value_mn' => $row[1], 'sort_order' => $position])->all());
    }
}
