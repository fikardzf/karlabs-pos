# KAR Labs POS Patch v1.14.2 — Modifier Preset Library & Bulk Assignment

## Scope
Patch ini menambahkan library preset modifier yang dapat diterapkan sekaligus ke:

- produk yang dipilih pada tabel Products;
- seluruh produk dalam satu kategori;
- seluruh simple product dalam katalog.

Patch juga menghapus mini-badge modifier pada setiap card menu POS agar product grid tetap bersih dan tidak terlihat terlalu ramai.

## Access
Buka:

`Dashboard → Inventory → Products → Modifier Presets`

Tombol **Modifier Presets** berada pada toolbar atas halaman Products.

## Built-in preset library
- **Coffee Shop Complete** — Serving + Size + Sugar Level + Extras
- **Size + Sugar + Extras** — template compact tanpa Hot / Iced
- **Tea & Yakult** — Ice Level + Size + Sugar Level
- **Snack Serving** — Portion + Sauce

## Assignment targets
### Selected products
Centang beberapa produk di tabel Products, lalu tekan **Modifier Presets**. Jumlah produk terpilih ditampilkan pada tombol toolbar.

### One category
Pilih satu kategori untuk menerapkan preset ke seluruh simple product di kategori tersebut.

### All products
Menerapkan preset ke seluruh simple product. UI meminta konfirmasi tambahan untuk mencegah overwrite tidak disengaja.

## Assignment strategies
### Replace existing configuration
Konfigurasi modifier produk diganti sepenuhnya oleh preset yang dipilih.

### Add missing groups only
Konfigurasi custom yang sudah ada dipertahankan. Group dari preset hanya ditambahkan jika identifier group belum tersedia pada produk.

## POS visual cleanup
Mini-badge slider/config pada setiap product card POS dihapus. Produk yang memiliki modifier tetap membuka popup customization saat dipilih, tetapi grid menu tidak lagi menampilkan badge tambahan.

## Backend safeguards
- Hanya simple product yang eligible untuk bulk assignment.
- Preset dinormalisasi ulang melalui `ProductModifierService`.
- Target selected/category/all divalidasi di backend.
- Selected product IDs dibatasi maksimal 1.000 per request.
- Bulk update dijalankan dalam transaction dan diproses per chunk.
- Response menampilkan matched, updated, dan unchanged product count.

## Files added
- `database/data/product-modifier-presets.json`
- `resources/ts/components/ns-product-modifier-preset-button.vue`
- `resources/ts/popups/ns-product-modifier-preset-popup.vue`
- `tests/Unit/ProductModifierPresetLibraryDatasetTest.php`

## Files changed
- `app/Crud/ProductCrud.php`
- `app/Http/Controllers/Dashboard/ProductsController.php`
- `app/Services/ProductModifierService.php`
- `routes/api/products.php`
- `resources/css/_shared/_karlabs-brand.css`
- `resources/ts/components/components.ts`
- `resources/ts/pages/dashboard/pos/ns-pos-grid.vue`
- `tests/Unit/ProductModifierServiceTest.php`
- `PATCH_NOTES.md`

## Migration / dependency impact
- Tidak ada migration baru.
- Tidak ada package tambahan.
- Migration v1.14.0 harus sudah dijalankan karena fitur memakai kolom `modifier_groups`.

## Apply
```bash
php artisan optimize:clear
php artisan migrate
npm run build
```

## Suggested testing
1. Buka Inventory → Products.
2. Pilih beberapa produk dengan checkbox.
3. Tekan Modifier Presets.
4. Pilih `Size + Sugar + Extras`.
5. Pilih target `Selected products` dan strategy `Replace`.
6. Apply preset.
7. Edit salah satu produk dan buka tab Modifiers & Variants untuk memastikan configuration masuk.
8. Buka POS dan pilih produk tersebut; popup modifier harus tetap muncul.
9. Pastikan card menu POS tidak menampilkan mini-badge slider.
10. Ulangi assignment menggunakan target Category dan strategy Add missing groups only.

## Next recommended patch
`v1.14.3 — Custom Preset CRUD & Category Auto-Assignment Rules`, agar admin dapat menyimpan preset buatan sendiri dan menentukan preset default per kategori untuk produk baru.
