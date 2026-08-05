# KAR Labs POS Patch v1.13.1 — Warung Atap Item Artwork Injection by Category

## Scope
Patch ini menyisipkan artwork hasil generate ke **menu item POS** Warung Atap agar setiap produk pada category berikut memiliki gambar masing-masing:

- Tea Selection
- Cemilan
- Ngopi Serius
- Milk Based
- Mengenyangkan

## Included
1. **35 artwork item baru** pada `public/images/warung-atap/...`
2. **Update dataset** `database/data/warung-atap-menu.json`
   - setiap item sekarang memiliki field `image` yang sesuai
3. **Migration baru**
   - `2026_08_06_180000_apply_generated_warung_atap_item_artwork.php`
   - meng-apply featured gallery image per SKU untuk produk existing di database

## Result
- POS product grid akan menampilkan gambar item yang sesuai dengan category dan nama menu masing-masing.
- Fresh seed ke depan juga akan otomatis menggunakan image path yang sudah benar karena dataset JSON ikut diperbarui.

## Deploy
1. Extract patch ini ke root project `karlabs-pos` dan replace files.
2. Jalankan:
   ```bash
   php artisan migrate
   ```
3. Jika diperlukan refresh asset/browser cache, jalankan:
   ```bash
   php artisan optimize:clear
   ```

## Notes
- Tidak ada perubahan logic checkout / payment flow.
- Patch fokus pada **mapping artwork item per menu** di POS.
