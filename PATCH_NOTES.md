# KAR Labs POS Patch v1.9.0

## POS Keyboard Shortcut, Accessibility & Cashier Productivity Polish

Patch-only berbasis baseline kumulatif sampai v1.8.0.

### Changed
- resources/css/_shared/_karlabs-brand.css
- resources/ts/pages/dashboard/pos/ns-pos.vue
- resources/ts/pages/dashboard/pos/ns-pos-grid.vue
- resources/ts/pages/dashboard/pos/ns-pos-cart.vue
- resources/ts/pages/dashboard/pos/ns-pos-grid-wireless-barcode.vue
- resources/ts/popups/ns-pos-search-product.vue

### Scope
- Panduan shortcut kasir yang dapat dibuka/tutup dan mengambil konfigurasi shortcut existing.
- Tombol `?` untuk membuka panduan shortcut saat fokus tidak berada di input.
- Focus-visible yang lebih jelas pada tombol, product card, kategori, dan hasil pencarian.
- Product dan category card dapat dioperasikan dengan Enter atau Space.
- Tab Cart/Products menggunakan elemen button dan ARIA state yang benar.
- Barcode/SKU input memiliki label, placeholder, Enter-to-submit, dan status Scanner Ready/Manual Input.
- Quick search mendukung Arrow Up/Down, Enter, Escape, active result, listbox/option semantics.
- Wireless barcode status mengganti aria-label placeholder menjadi label yang bermakna.
- Reduced-motion support untuk pengguna yang menonaktifkan animasi.

### Safety
Tidak mengubah order calculation, tax, discount, payment, inventory, route, permission, migration, database, package, marketplace integration, atau identifier internal.
