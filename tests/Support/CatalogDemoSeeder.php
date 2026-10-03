<?php

namespace Tests\Support;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Sample catalog used only by the test suite and browser harness; never seeded into a real database. */
class CatalogDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo catalog seeding is only allowed in local/testing.');
        }
        if (Product::exists() || Category::exists() || Brand::exists()) {
            $this->command?->info('Existing catalog preserved. Demo seeding skipped.');

            return;
        }
        DB::transaction(function () {
            $categories = [];
            foreach ([
                ['medical-equipment', 'Эмнэлгийн тоног төхөөрөмж', 'Оношилгоо, хяналтын шийдэл', 'monitor'],
                ['home-healthcare', 'Гэрийн эрүүл мэнд', 'Өдөр тутмын эрүүл мэндийн хяналт', 'pressure'],
                ['laboratory', 'Лабораторийн хэрэгсэл', 'Шинжилгээ, судалгааны хэрэгцээнд', 'microscope'],
                ['medical-supplies', 'Эмнэлгийн хэрэгсэл', 'Арчилгаа, хамгаалалтын бүтээгдэхүүн', 'stethoscope'],
            ] as $index => [$slug, $name, $description, $image]) {
                $categories[$slug] = Category::create(['slug' => $slug, 'name_mn' => $name, 'description_mn' => $description, 'image_path' => 'images/'.$image.'.svg', 'sort_order' => $index]);
            }
            $brands = [];
            $categories['laboratory']->update(['parent_id' => $categories['medical-equipment']->id]);
            foreach (['nova-med' => 'NOVA MED', 'vita-care' => 'VITA CARE', 'precision-lab' => 'PRECISION LAB'] as $slug => $name) {
                $brands[$slug] = Brand::create(['slug' => $slug, 'name' => $name]);
            }
            $rows = [
                ['patient-bed', 'Эмнэлгийн тохируулгатай ор', 'Patient bed', 'medical-equipment', 'nova-med', 'bed', 1850000, 'B-200', false],
                ['protective-mask', 'Эмнэлгийн хамгаалалтын маск', 'Protective mask', 'medical-supplies', 'vita-care', 'mask', 15000, 'M-50', false],
                ['laboratory-microscope', 'Лабораторийн микроскоп', 'Laboratory microscope', 'laboratory', 'precision-lab', 'microscope', 890000, 'L-100', false],
                ['stethoscope-classic', 'Сонгодог чагнуур', 'Classic stethoscope', 'medical-supplies', 'nova-med', 'stethoscope', 85000, 'S-20', false],
                ['digital-thermometer', 'Дижитал халуун хэмжигч', 'Digital thermometer', 'home-healthcare', 'vita-care', 'thermometer', 35000, 'T-10', false],
                ['laboratory-microscope-pro', 'Хос дурант микроскоп', 'Binocular microscope', 'laboratory', 'precision-lab', 'microscope', 1450000, 'L-200', false],
                ['monitor-portable', 'Зөөврийн хяналтын монитор', 'Portable monitor', 'medical-equipment', 'nova-med', 'monitor', 1650000, 'N-8', false],
                ['stethoscope-care', 'Эмнэлгийн чагнуур', 'Medical stethoscope', 'medical-supplies', 'vita-care', 'stethoscope', 120000, 'S-30', false],
                ['infrared-thermometer', 'Зайнаас халуун хэмжигч', 'Infrared thermometer', 'home-healthcare', 'vita-care', 'thermometer', 89000, 'T-30', true],
                ['pulse-oximeter', 'Хурууны пульсоксиметр', 'Pulse oximeter', 'home-healthcare', 'vita-care', 'oximeter', 65000, 'O-20', true],
                ['blood-pressure-monitor', 'Автомат даралт хэмжигч', 'Blood pressure monitor', 'home-healthcare', 'vita-care', 'pressure', 185000, 'BP-100', true],
                ['patient-monitor', 'Өвчтөний хяналтын монитор', 'Patient monitor', 'medical-equipment', 'nova-med', 'monitor', 2450000, 'N-12', true],
            ];
            foreach ($rows as $index => [$slug, $name, $english, $category, $brand, $image, $price, $model, $featured]) {
                $product = Product::create([
                    'slug' => $slug, 'name_mn' => $name, 'name_en' => $english,
                    'category_id' => $categories[$category]->id, 'brand_id' => $brands[$brand]->id,
                    'sku' => 'DEMO-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT), 'model' => $model,
                    'price' => $price, 'compare_price' => $index === 10 ? 210000 : null,
                    'stock_quantity' => $index === 5 ? 0 : 12, 'is_featured' => $featured,
                    'short_description_mn' => 'Эрүүл мэндийн хяналт, арчилгааны хэрэгцээнд зориулсан бүтээгдэхүүний жишээ.',
                    'description_mn' => "Энэ нь NOVYTAS сайтын харагдах байдал, каталогийн үйлдлийг шалгах жишээ бүтээгдэхүүн юм.\n\nҮзүүлэлт, зураг, үнэ нь бодит борлуулалтын санал биш. Бодит бүтээгдэхүүний мэдээлэл, ашиглах заавар, нийлүүлэлтийн нөхцөлийг нийтлэхээс өмнө баталгаажуулна.",
                ]);
                foreach (['Мэдээллийн төрөл' => 'Жишээ бүтээгдэхүүн', 'Загвар' => $model, 'Нэгж' => 'Ширхэг'] as $label => $value) {
                    $product->specifications()->create(['label_mn' => $label, 'value_mn' => $value]);
                }
                $product->images()->create(['path' => 'images/'.$image.'.svg', 'alt' => $name.' — жишээ дүрслэл', 'is_primary' => true]);
                if ($slug === 'patient-monitor') {
                    $product->images()->create(['path' => 'images/hero-equipment.svg', 'alt' => 'Тоног төхөөрөмжийн нэмэлт дүрслэл', 'sort_order' => 1]);
                }
            }
        });
    }
}
