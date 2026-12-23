<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductUomPrice;
use App\Models\SubCategory;
use App\Models\UnitOfMeasure;
use App\Models\VendorProduct;
use App\Models\VendorProductUom;
use App\Models\VendorProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DynamicVariantProductsSeeder extends Seeder
{
    /**
     * Seed multi-attribute dynamic variant products and Deals Of The Week items.
     */
    public function run(): void
    {
        // Ensure required UOMs exist
        $bag50 = UnitOfMeasure::firstOrCreate(['code' => 'BAG_50KG'], ['name' => 'Bag (50 Kg)', 'symbol' => 'bag', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $bag20 = UnitOfMeasure::firstOrCreate(['code' => 'BAG_20KG'], ['name' => 'Bag (20 Kg)', 'symbol' => 'bag', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $bag5 = UnitOfMeasure::firstOrCreate(['code' => 'BAG_5KG'], ['name' => 'Bag (5 Kg)', 'symbol' => 'bag', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $pouch1 = UnitOfMeasure::firstOrCreate(['code' => 'POUCH_1KG'], ['name' => 'Pouch (1 Kg)', 'symbol' => 'pouch', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $coil90 = UnitOfMeasure::firstOrCreate(['code' => 'COIL_90M'], ['name' => 'Coil (90m)', 'symbol' => 'coil', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $can1 = UnitOfMeasure::firstOrCreate(['code' => 'CAN_1L'], ['name' => 'Can (1L)', 'symbol' => 'can', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $can4 = UnitOfMeasure::firstOrCreate(['code' => 'CAN_4L'], ['name' => 'Can (4L)', 'symbol' => 'can', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $bucket10 = UnitOfMeasure::firstOrCreate(['code' => 'BUCKET_10L'], ['name' => 'Bucket (10L)', 'symbol' => 'bucket', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $bucket20 = UnitOfMeasure::firstOrCreate(['code' => 'BUCKET_20L'], ['name' => 'Bucket (20L)', 'symbol' => 'bucket', 'unit_category' => 'discrete_pack', 'is_discrete' => true]);
        $piece = UnitOfMeasure::firstOrCreate(['code' => 'PIECE'], ['name' => 'Piece', 'symbol' => 'pc', 'unit_category' => 'count', 'is_discrete' => true]);

        // Ensure Categories & SubCategories exist
        $catCement = Category::firstOrCreate(['slug' => 'cement-and-adhesives'], ['name' => 'Cement & Adhesives', 'code' => 'CEM_ADH', 'is_active' => true]);
        $subCement = SubCategory::firstOrCreate(['slug' => 'ppc-cement'], ['category_id' => $catCement->id, 'name' => 'PPC Cement', 'code' => 'PPC_CEM', 'default_base_uom_id' => $bag50->id, 'is_active' => true]);
        $subAdhesive = SubCategory::updateOrCreate(['slug' => 'tile-adhesives-and-grouts'], [
            'category_id' => $catCement->id,
            'name' => 'Tile Adhesives & Grouts',
            'code' => 'TILE_ADH',
            'default_base_uom_id' => $bag20->id,
            'is_active' => true,
            'variant_attributes_template' => [
                ['name' => 'Size', 'values' => ['1 Kg', '5 kg']],
                ['name' => 'Color', 'values' => ['Snow white', 'Ivory', 'Coffee Brown', 'Steel Grey']],
            ],
        ]);

        $catElectrical = Category::firstOrCreate(['slug' => 'electrical-wires'], ['name' => 'Electricals', 'code' => 'ELECTRICAL', 'is_active' => true]);
        $subWires = SubCategory::updateOrCreate(['slug' => 'fr-frls-wires'], [
            'category_id' => $catElectrical->id,
            'name' => 'Electrical Wires',
            'code' => 'ELEC_WIRE',
            'default_base_uom_id' => $coil90->id,
            'is_active' => true,
            'variant_attributes_template' => [
                ['name' => 'Coil Size', 'values' => ['90 Meters', '180 Meters']],
                ['name' => 'Wire Thickness', 'values' => ['1 Sqmm', '1.5 Sqmm', '2.5 Sqmm', '4 Sqmm']],
                ['name' => 'Colour', 'values' => ['Red', 'Black', 'Blue']],
            ],
        ]);

        $catPaints = Category::firstOrCreate(['slug' => 'paints-and-coatings'], ['name' => 'Paints & Coatings', 'code' => 'PAINTS', 'is_active' => true]);
        $subPaints = SubCategory::updateOrCreate(['slug' => 'exterior-emulsions'], [
            'category_id' => $catPaints->id,
            'name' => 'Exterior Emulsions',
            'code' => 'EXT_PAINT',
            'default_base_uom_id' => $can1->id,
            'is_active' => true,
            'variant_attributes_template' => [
                ['name' => 'Pack Size', 'values' => ['1L', '4L', '10L', '20L']],
            ],
        ]);

        $catPlumbing = Category::firstOrCreate(['slug' => 'plumbing-and-sanitary'], ['name' => 'Plumbing & Sanitary', 'code' => 'PLUMBING', 'is_active' => true]);
        $subFaucets = SubCategory::firstOrCreate(['slug' => 'kitchen-sink-cocks'], ['category_id' => $catPlumbing->id, 'name' => 'Kitchen Sink Cocks', 'code' => 'SINK_COCK', 'default_base_uom_id' => $piece->id, 'is_active' => true]);

        // Ensure Brands exist
        $brandUltratech = Brand::firstOrCreate(['slug' => 'ultratech'], ['name' => 'UltraTech']);
        $brandPolycab = Brand::firstOrCreate(['slug' => 'polycab'], ['name' => 'Polycab']);
        $brandFinolex = Brand::firstOrCreate(['slug' => 'finolex'], ['name' => 'Finolex']);
        $brandMyk = Brand::firstOrCreate(['slug' => 'myk-laticrete'], ['name' => 'MYK Laticrete']);
        $brandRoff = Brand::firstOrCreate(['slug' => 'roff'], ['name' => 'Roff']);
        $brandAsian = Brand::firstOrCreate(['slug' => 'asian-paints'], ['name' => 'Asian Paints']);
        $brandJaquar = Brand::firstOrCreate(['slug' => 'jaquar'], ['name' => 'Jaquar']);

        $seededProducts = [];

        // 1. 0-Attribute Simple Product (Deal of the Week #1)
        $cement = $this->upsertProduct(
            'ultratech-ppc-cement-50-kg-bag',
            [
                'name' => 'Ultratech PPC Cement, 50 Kg Bag',
                'sku' => 'UT-PPC-50KG',
                'sub_category_id' => $subCement->id,
                'brand_id' => $brandUltratech->id,
                'description' => 'UltraTech Portland Pozzolana Cement 50 Kg Bag.',
                'variant_attributes_schema' => null,
                'is_featured' => true,
                'is_deal_of_week' => true,
                'deal_sort_order' => 1,
                'tax_label' => 'Incl GST',
                'highlight_tags' => [
                    ['label' => 'Fresh Stock', 'type' => 'neutral'],
                    ['label' => 'No Lumps', 'type' => 'neutral'],
                    ['label' => 'IS: 1489', 'type' => 'neutral'],
                    ['label' => '3.6 Lakh+ sold', 'type' => 'social_proof'],
                ],
            ],
            [[
                'uom_id' => $bag50->id,
                'variant_label' => '50 Kg Bag',
                'variant_attributes' => null,
                'conversion_factor' => 1.0,
                'selling_price' => 410.00,
                'mrp' => 450.00,
                'bulk_discount_price' => 380.00,
                'bulk_min_qty' => 20.00,
                'is_default_selling_unit' => true,
            ]]
        );
        $seededProducts[] = $cement;

        // 2. 3-Attribute Product: Finolex Silver FR Wire (Deal of the Week #2)
        $finolexVariants = [];
        $idx = 0;
        foreach (['90 Meters' => 1, '180 Meters' => 2] as $coilSize => $coilMult) {
            foreach (['1 Sqmm' => 1736, '1.5 Sqmm' => 2450, '2.5 Sqmm' => 3680] as $thickness => $basePrice) {
                foreach (['Red', 'Black', 'Blue'] as $color) {
                    $selling = round($basePrice * $coilMult + ($color === 'Red' ? 0 : 12), 2);
                    $mrp = round(2755 * $coilMult * ($basePrice / 1736), 2);
                    $finolexVariants[] = [
                        'uom_id' => $coil90->id,
                        'variant_label' => "{$coilSize} • {$thickness} • {$color}",
                        'variant_attributes' => [
                            'Coil Size' => $coilSize,
                            'Wire Thickness' => $thickness,
                            'Colour' => $color,
                        ],
                        'sort_order' => $idx++,
                        'conversion_factor' => $coilMult,
                        'selling_price' => $selling,
                        'mrp' => $mrp,
                        'is_default_selling_unit' => $idx === 1,
                    ];
                }
            }
        }
        $finolex = $this->upsertProduct(
            'finolex-silver-fr-wire',
            [
                'name' => 'Finolex Silver FR Wire',
                'sku' => 'FIN-FR-WIRE',
                'sub_category_id' => $subWires->id,
                'brand_id' => $brandFinolex->id,
                'description' => "Finolex Silver FR Wire is a premier flame-retardant electrical wire engineered for safe residential and commercial building wiring.\n\n• Fire Resistance: Built with specialized FR PVC insulation featuring an Oxygen Index of >29% and a minimum Temperature Index of 250°C, helping it resist fire and slow down the spread of flames.\n• High Conductivity & Flexibility: Features a 99.97% pure multi-stranded bright annealed copper conductor that guarantees optimum energy savings, high conductivity, and smooth flexibility for easy installation through conduits.\n• Pest Resistance: The outer PVC layer is formulated with anti-termite and rodent-repellent properties to prevent damage from pests.\n• Genuineness Check: Each package features an integrated QR code that lets you verify product authenticity via check.finolex.com.",
                'specifications' => [
                    'Brand' => 'Finolex',
                    'Model' => 'Silver FR Wire',
                    'Product Type' => 'Flame Retardant (FR) Electrical Wire',
                    'Conductor' => '99.97% Pure Electrolytic-Grade Bright Annealed Bare Copper (Multi-Stranded)',
                    'Core' => 'Single-Core',
                    'Voltage Grade' => 'Up to 1100 V',
                    'Max Conductor Temperature' => '70°C',
                    'Standards / Certifications' => 'ISI Marked (IS:694:2010), RoHS Compliant',
                    'Fire Performance' => 'Oxygen Index >29%, Temperature Index min. 250°C',
                    'Additional Protection' => 'Anti-termite and rodent-repellent PVC insulation',
                    'Wire Thickness / Gauges' => '1 Sqmm, 1.5 Sqmm, 2.5 Sqmm, 4 Sqmm, 6 Sqmm',
                    'Coil Lengths' => '90 Meters & 180 Meters',
                    'Colours Available' => 'Red, Black, Blue, Green, Yellow',
                    'Packaging' => 'Single Coil (01 Nos)',
                ],
                'faqs' => [
                    [
                        'question' => 'What does FR stand for?',
                        'answer' => 'FR stands for Flame Retardant. The wire insulation resists fire and helps slow the spread of flames, offering vital baseline safety for home and commercial setups.',
                    ],
                    [
                        'question' => 'Is it suitable for home wiring?',
                        'answer' => 'Yes. Finolex Silver FR wire is designed specifically for house and commercial building wiring, combining flame-retardant properties with a highly pure copper core for stable performance.',
                    ],
                    [
                        'question' => 'What is the difference between Finolex Silver FR and Finolex Flamegard FR-LSH?',
                        'answer' => 'Finolex Silver FR is a standard flame-retardant wire ideal for general installations. Flamegard FR-LSH (Low Smoke Halogen-free) emits minimal toxic smoke and halogen gas during a fire, making it favored for enclosed public spaces.',
                    ],
                    [
                        'question' => 'Which wire gauge should I use for home applications?',
                        'answer' => '1 sq mm for lighting circuits; 1.5 / 2.5 sq mm for power sockets and standard appliances; 4 sq mm for heavy appliances like air conditioners; 6 sq mm for main feeds or heavy-load equipment.',
                    ],
                    [
                        'question' => 'How do I verify if my Finolex wire is genuine?',
                        'answer' => 'Visit check.finolex.com on your mobile phone and scan the QR code printed on the outer packaging. If it displays "Scan Successful", your product is authentic.',
                    ],
                ],
                'returns_policy' => '100% genuine ISI-certified stock sourced directly from authorized brand distributors. Eligible for immediate replacement/return if damaged in transit, seal-broken on delivery, or if QR authenticity verification fails.',
                'variant_attributes_schema' => ['Coil Size', 'Wire Thickness', 'Colour'],
                'is_featured' => true,
                'is_deal_of_week' => true,
                'deal_sort_order' => 2,
                'tax_label' => 'Incl GST',
                'highlight_tags' => [
                    ['label' => '100% Genuine', 'type' => 'verified'],
                    ['label' => 'FLAT 2% OFF on 50K+', 'type' => 'promo'],
                ],
            ],
            $finolexVariants
        );
        $seededProducts[] = $finolex;

        // 3. 0-Attribute Simple Product: MYK Laticrete 303 (Deal of the Week #3)
        $myk = $this->upsertProduct(
            'myk-laticrete-303-grey-tile-adhesive-20kg-bag',
            [
                'name' => 'MYK Laticrete 303 Grey Tile Adhesive, 20Kg Bag',
                'sku' => 'MYK-303-20KG',
                'sub_category_id' => $subAdhesive->id,
                'brand_id' => $brandMyk->id,
                'description' => 'Polymer modified cementitious tile adhesive for interior floor and wall.',
                'variant_attributes_schema' => null,
                'is_featured' => true,
                'is_deal_of_week' => true,
                'deal_sort_order' => 3,
                'tax_label' => 'Incl GST',
                'highlight_tags' => [
                    ['label' => 'Interior dry', 'type' => 'neutral'],
                ],
            ],
            [[
                'uom_id' => $bag20->id,
                'variant_label' => '20Kg Bag',
                'variant_attributes' => null,
                'conversion_factor' => 1.0,
                'selling_price' => 255.00,
                'mrp' => 300.00,
                'bulk_discount_price' => 235.00,
                'bulk_min_qty' => 15.00,
                'is_default_selling_unit' => true,
            ]]
        );
        $seededProducts[] = $myk;

        // 4. 1-Attribute Product: Asian Paints Apex Ultima Protek (Deal of the Week #4)
        $asian = $this->upsertProduct(
            'asian-paints-apex-ultima-protek-base-white',
            [
                'name' => 'Asian Paints Apex Ultima Protek Ultra-Premium Exterior Emulsion, Base White',
                'sku' => 'AP-ULTIMA-PROTEK',
                'sub_category_id' => $subPaints->id,
                'brand_id' => $brandAsian->id,
                'description' => 'Ultra-premium exterior emulsion with lamination guard & 12-year warranty.',
                'variant_attributes_schema' => ['Pack Size'],
                'is_featured' => true,
                'is_deal_of_week' => true,
                'deal_sort_order' => 4,
                'tax_label' => 'Incl GST',
                'highlight_tags' => [
                    ['label' => '12 yr warranty', 'type' => 'neutral'],
                    ['label' => 'Extra 2% off on ₹10K+ cart', 'type' => 'promo'],
                    ['label' => 'UV protection', 'type' => 'neutral'],
                ],
            ],
            [
                ['uom_id' => $can1->id, 'variant_label' => '1L', 'variant_attributes' => ['Pack Size' => '1L'], 'sort_order' => 0, 'conversion_factor' => 1, 'selling_price' => 630.00, 'mrp' => null, 'is_default_selling_unit' => true],
                ['uom_id' => $can4->id, 'variant_label' => '4L', 'variant_attributes' => ['Pack Size' => '4L'], 'sort_order' => 1, 'conversion_factor' => 4, 'selling_price' => 2379.00, 'mrp' => null, 'is_default_selling_unit' => false],
                ['uom_id' => $bucket10->id, 'variant_label' => '10L', 'variant_attributes' => ['Pack Size' => '10L'], 'sort_order' => 2, 'conversion_factor' => 10, 'selling_price' => 5380.00, 'mrp' => null, 'is_default_selling_unit' => false],
                ['uom_id' => $bucket20->id, 'variant_label' => '20L', 'variant_attributes' => ['Pack Size' => '20L'], 'sort_order' => 3, 'conversion_factor' => 20, 'selling_price' => 10450.00, 'mrp' => null, 'is_default_selling_unit' => false],
            ]
        );
        $seededProducts[] = $asian;

        // 5. 0-Attribute Simple Product: Jaquar Sink Cock (Deal of the Week #5)
        $jaquar = $this->upsertProduct(
            'jaquar-florentine-prime-kitchen-sink-cock-chrome',
            [
                'name' => 'Jaquar Florentine Prime Kitchen Sink Cock, Chrome',
                'sku' => 'JAQ-FLR-SINK',
                'sub_category_id' => $subFaucets->id,
                'brand_id' => $brandJaquar->id,
                'description' => 'Jaquar Florentine Prime Table Mounted Swivel Spout Kitchen Sink Cock.',
                'variant_attributes_schema' => null,
                'is_featured' => true,
                'is_deal_of_week' => true,
                'deal_sort_order' => 5,
                'tax_label' => 'Incl GST',
                'highlight_tags' => [
                    ['label' => 'Table Mount • Swivel', 'type' => 'neutral'],
                ],
            ],
            [[
                'uom_id' => $piece->id,
                'variant_label' => 'Chrome',
                'variant_attributes' => null,
                'conversion_factor' => 1.0,
                'selling_price' => 1890.00,
                'mrp' => 2350.00,
                'is_default_selling_unit' => true,
            ]]
        );
        $seededProducts[] = $jaquar;

        // 6. 3-Attribute Product: Polycab Green Wire HR FR-LSH LF
        $polycabVariants = [];
        $idx = 0;
        foreach (['90 Meters' => 1, '180 Meters' => 2] as $coilSize => $coilMult) {
            foreach (['1 Sqmm' => 2104, '1.5 Sqmm' => 3050, '2.5 Sqmm' => 4650, '4 Sqmm' => 6980] as $thickness => $basePrice) {
                foreach (['Red', 'Black', 'Blue'] as $color) {
                    $selling = round($basePrice * $coilMult + ($color === 'Red' ? 0 : 12), 2);
                    $mrp = round(3723 * $coilMult * ($basePrice / 2104), 2);
                    $polycabVariants[] = [
                        'uom_id' => $coil90->id,
                        'variant_label' => "{$coilSize} • {$thickness} • {$color}",
                        'variant_attributes' => [
                            'Coil Size' => $coilSize,
                            'Wire Thickness' => $thickness,
                            'Colour' => $color,
                        ],
                        'sort_order' => $idx++,
                        'conversion_factor' => $coilMult,
                        'selling_price' => $selling,
                        'mrp' => $mrp,
                        'is_default_selling_unit' => $idx === 1,
                    ];
                }
            }
        }
        $polycab = $this->upsertProduct(
            'polycab-green-wire-hr-fr-lsh-lf',
            [
                'name' => 'Polycab Green Wire HR FR-LSH LF',
                'sku' => 'POLY-GRN-FRLSH',
                'sub_category_id' => $subWires->id,
                'brand_id' => $brandPolycab->id,
                'description' => 'Polycab Green Wire Heat Resistant Flame Retardant Low Smoke & Halogen Lead Free.',
                'variant_attributes_schema' => ['Coil Size', 'Wire Thickness', 'Colour'],
                'is_featured' => true,
                'is_deal_of_week' => false,
                'tax_label' => 'Incl GST',
                'highlight_tags' => [
                    ['label' => '100% Genuine', 'type' => 'verified'],
                    ['label' => 'FLAT 2% OFF on 50K+', 'type' => 'promo'],
                ],
            ],
            $polycabVariants
        );
        $seededProducts[] = $polycab;

        // 7. 2-Attribute Product: Roff T34 Starlike Epoxy Tile Grout
        $roffVariants = [];
        $idx = 0;
        foreach (['1 Kg' => [$pouch1->id, 800, 1375], '5 kg' => [$bag5->id, 3650, 6200]] as $size => [$uomId, $price, $mrp]) {
            foreach (['Snow white', 'Ivory', 'Coffee Brown', 'Steel Grey'] as $color) {
                $roffVariants[] = [
                    'uom_id' => $uomId,
                    'variant_label' => "{$size} • {$color}",
                    'variant_attributes' => [
                        'Size' => $size,
                        'Color' => $color,
                    ],
                    'sort_order' => $idx++,
                    'conversion_factor' => $size === '5 kg' ? 5 : 1,
                    'selling_price' => $price,
                    'mrp' => $mrp,
                    'is_default_selling_unit' => $idx === 1,
                ];
            }
        }
        $roff = $this->upsertProduct(
            'roff-t34-starlike-epoxy-tile-grout',
            [
                'name' => 'Roff T34 Starlike Epoxy Tile Grout',
                'sku' => 'ROFF-T34-GROUT',
                'sub_category_id' => $subAdhesive->id,
                'brand_id' => $brandRoff->id,
                'description' => 'Two-component epoxy tile grout for stain-free, waterproof joints.',
                'variant_attributes_schema' => ['Size', 'Color'],
                'is_featured' => true,
                'is_deal_of_week' => false,
                'tax_label' => 'Incl GST',
            ],
            $roffVariants
        );
        $seededProducts[] = $roff;

        // 8. Assign all seeded products to the first approved vendor (if any)
        $vendor = VendorProfile::where('status', 'approved')->first();
        if ($vendor) {
            foreach ($seededProducts as $product) {
                $product->load('uomPrices');
                $defaultPrice = $product->uomPrices->firstWhere('is_default_selling_unit', true) ?? $product->uomPrices->first();
                if (! $defaultPrice) {
                    continue;
                }

                $vp = VendorProduct::withTrashed()->updateOrCreate(
                    ['vendor_id' => $vendor->id, 'product_id' => $product->id],
                    [
                        'deleted_at' => null,
                        'stock' => 100,
                        'amount' => $defaultPrice->selling_price,
                        'mrp' => $defaultPrice->mrp,
                        'min_order_qty' => 1,
                        'is_available' => true,
                    ]
                );

                $vp->uomPrices()->delete();
                foreach ($product->uomPrices as $masterUom) {
                    VendorProductUom::create([
                        'vendor_product_id' => $vp->id,
                        'product_uom_price_id' => $masterUom->id,
                        'uom_id' => $masterUom->uom_id,
                        'variant_label' => $masterUom->variant_label,
                        'conversion_factor' => $masterUom->conversion_factor,
                        'selling_price' => $masterUom->selling_price,
                        'mrp' => $masterUom->mrp,
                        'stock' => 25,
                        'bulk_discount_price' => $masterUom->bulk_discount_price,
                        'bulk_min_qty' => $masterUom->bulk_min_qty,
                        'allow_loose_sale' => $masterUom->allow_loose_sale,
                        'min_order_qty' => $masterUom->min_order_qty ?? 1,
                        'step_qty' => $masterUom->step_qty ?? 1,
                        'pack_contain_qty' => $masterUom->pack_contain_qty,
                        'is_default_selling_unit' => $masterUom->is_default_selling_unit,
                        'is_active' => true,
                    ]);
                }
            }
        }
    }

    /**
     * Upsert a master product and sync its UOM variant matrix.
     *
     * @param  array<string, mixed>  $attributes
     * @param  array<int, array<string, mixed>>  $variants
     */
    protected function upsertProduct(string $slug, array $attributes, array $variants): Product
    {
        $product = Product::withTrashed()->updateOrCreate(
            ['slug' => $slug],
            array_merge($attributes, ['deleted_at' => null, 'is_active' => true])
        );

        $product->uomPrices()->delete();
        foreach ($variants as $v) {
            ProductUomPrice::create(array_merge([
                'product_id' => $product->id,
                'allow_loose_sale' => false,
                'min_order_qty' => 1.00,
                'step_qty' => 1.00,
                'sort_order' => 0,
            ], $v));
        }

        return $product;
    }
}
