## Frontend quality gate — Modern Web Guidance
<<<<<<< HEAD
Before creating/modifying any HTML/Blade/CSS/JS/TS in this repo, load the
modern-web-guidance skill and query its CLI for the relevant guide; apply
baseline-compatible, accessible, performant patterns (keyboard focus & inert,
prefers-reduced-motion, labelled forms, semantic landmarks, no layout shift).
After changes, run the MWG legacy scan on touched files and fix issues before committing.
=======

Before creating/modifying any HTML/Blade/CSS/JS/TS in this repo, apply these rules

(reference: modern-web-guidance skill/CLI; bila folder skill tidak ada di mesin ini,

jalankan `DISABLE_TELEMETRY=1 npx modern-web-guidance@latest install` atau ikuti aturan ini langsung):

Landmark HTML semantik (header/nav/main/footer), satu h1 per halaman, form control ber-label.
Fokus keyboard terlihat (:focus-visible); inert/aria-hidden pada latar saat modal terbuka.
Hormati prefers-reduced-motion pada semua animasi/transisi.
Tanpa layout shift: width/height atau aspect-ratio pada gambar/media; lazy-load di bawah lipatan.
Kontras >= 4.5:1 untuk teks; makna tidak boleh bergantung pada warna saja.
Pakai pola CSS/JS baseline modern; hindari API deprecated.
Setelah perubahan, jalankan legacy-scan MWG pada file tersentuh (sesuai docs-nya) dan perbaiki temuan sebelum commit.
>>>>>>> 1c7e930c0a16c989b1a0ef262be6a27508bfb980
