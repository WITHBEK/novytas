<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Happy Noz children's nose patches: one product per type so customers pick the type and stock is
 * tracked per type. Safe to run again (matched by SKU). Products start hidden, with an illustration,
 * until staff set the real price, stock and photos in the admin and switch them on.
 *
 *   php artisan db:seed --class=HappyNozSeeder
 */
class HappyNozSeeder extends Seeder
{
    private const INTRO = 'Happy Noz нь 100% натурал эфирийн тосны ууранд суурилсан, хүүхдийн амьсгалын замыг цэвэрлэх, хамрын бөглөрөл болон ханиадны шинж тэмдгийг намдаах зориулалттай тайвшруулах наалт юм. Арьсанд шууд наадаггүй тул харшил, цочрол үүсгэхгүй бөгөөд 12 цагийн турш үйлчилгээгээ хадгална.';

    private const INGREDIENTS = "Байгалийн цэвэр найрлага:\n• Улаан сонгино (Red Onion) — хамрын хавдрыг бууруулж, амьсгалын сувгийг чөлөөлнө.\n• Эвкалипт (Eucalyptus) — амьсгалын замыг цэвэрлэж, сэргээнэ.\n• Нана гаа (Peppermint) — харшлын шинж тэмдгийг намдааж, таатай мэдрэмж өгнө.\n• Лаванда (Lavender) — хүүхдийг тайвшруулж, гүн тайван унтахад тусална.";

    private const USAGE = "Хэрэглэх заавар:\n1. Наалтыг уутнаас нь гаргана.\n2. Арын хамгаалалтын цаасыг хуулж, хүүхдийн хувцас, тэргэнцэр эсвэл орон дээр наана.\n3. Арьсанд шууд наахгүй.\n4. Нэг наалт 12 цагийн турш үйлчилнэ.";

    /** Illustrations in public/images/happynoz, used until staff upload real photos. */
    private const IMAGES = ['HN-ORIGINAL' => 'original', 'HN-ANTIBAC' => 'antibac', 'HN-ANTIVIRUS' => 'antivirus', 'HN-DETOX' => 'detox', 'HN-ANTICOUGH' => 'anticough'];

    /** [sku, type, color, use, main ingredient (mn), main ingredient (en)] */
    private const TYPES = [
        ['HN-ORIGINAL', 'Original', 'Нил ягаан', 'Хамар битүүрч нус гоожих, амьсгалахад хүндрэлтэй байх, харшлын болон ердийн ханиадны үед хамрын сувгийг нээж, чөлөөтэй амьсгалахад тусална.', 'Улаан сонгино', 'Onion Oil'],
        ['HN-ANTIBAC', 'Anti-Bac', 'Ногоон', 'Ногоон эсвэл шар өтгөн нус гарах, бактерийн гаралтай хамрын үрэвсэл, хамар битүүрэх үед хэрэглэнэ.', 'Цайны модны тос', 'Tea Tree Oil'],
        ['HN-ANTIVIRUS', 'Anti-Virus', 'Цэнхэр', 'Вирусийн халдвараас урьдчилан сэргийлэх, ханиадны эхэн үед амьсгалын замын дархлааг дэмжих зориулалттай.', 'Куркума', 'Turmeric Oil'],
        ['HN-DETOX', 'Detox PM2.5', 'Улбар шар', 'Агаарын бохирдол, PM2.5 бичил тоосонцор, утаа болон тоос шорооноос үүдэлтэй хамрын цочролыг намдаана.', 'Хумсан цэцэг', 'Clove Oil'],
        ['HN-ANTICOUGH', 'Anti-Cough', 'Шар', 'Ханиалга намдаах, цээж зангирах, хоолой сэргээх болон цэр ховхлоход тусална.', 'Цагаан гаа', 'Ginger Oil'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $category = Category::where('slug', 'happynoz')->first()
                ?? Category::create(['name_mn' => 'Хүүхдийн хамрын наалт', 'slug' => 'happynoz', 'sort_order' => 10, 'is_active' => true]);
            $brand = Brand::firstOrCreate(['name' => 'Happy Noz'], ['sort_order' => 10, 'is_active' => true]);

            foreach (self::TYPES as $index => [$sku, $type, $color, $use, $ingredientMn, $ingredientEn]) {
                $product = Product::firstOrNew(['sku' => $sku]);
                $product->fill([
                    'category_id' => $category->id,
                    'brand_id' => $brand->id,
                    'model' => $type,
                    'name_mn' => "Happy Noz хүүхдийн хамрын наалт — {$type} ({$color})",
                    'name_en' => "Happy Noz Runny Nose Relief Patch — {$type} ({$ingredientEn})",
                    'short_description_mn' => $use,
                    'description_mn' => self::INTRO."\n\n{$type} ({$color}): {$use} Гол найрлага: {$ingredientMn} ({$ingredientEn}).\n\n".self::INGREDIENTS."\n\n".self::USAGE,
                    'sort_order' => $index,
                ]);
                if (! $product->exists) {
                    // Hidden until staff enter the real price, stock and photos.
                    $product->fill(['price' => 0, 'stock_quantity' => 0, 'is_active' => false, 'is_featured' => false]);
                }
                $product->save();
                if (! $product->images()->exists()) {
                    $product->images()->create(['path' => 'images/happynoz/'.self::IMAGES[$sku].'.svg', 'alt_mn' => "Happy Noz {$type} хамрын наалт, 6 ширхэгтэй хайрцаг", 'is_primary' => true, 'sort_order' => 0]);
                }
                $product->specifications()->delete();
                $product->specifications()->createMany(collect([
                    ['Төрөл', "{$type} · {$color}"],
                    ['Гол найрлага', "{$ingredientMn} ({$ingredientEn})"],
                    ['Нэмэлт найрлага', 'Эвкалипт, нана гаа, лаванда'],
                    ['Савлагаа', '1 хайрцагт 6 ширхэг'],
                    ['Үйлчлэх хугацаа', 'Нэг наалт 12 цаг'],
                    ['Хэрэглэх арга', 'Хувцас, тэргэнцэр, орон дээр наана. Арьсанд наахгүй.'],
                    ['Хэрэглэх нас', 'Нярайгаас эхлэн бүх насны хүүхэд'],
                    ['Онцлог', '100% органик найрлага, хоргүй (VOC-гүй) будагтай'],
                ])->map(fn ($row, $order) => ['label_mn' => $row[0], 'value_mn' => $row[1], 'sort_order' => $order])->all());
            }
        });
    }
}
