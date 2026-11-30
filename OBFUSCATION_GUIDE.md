# Panduan Obfuscation Sistem Aktivasi Qflow

Dokumen ini menjadi acuan saat melakukan *obfuscation* pada modul keamanan dan lisensi **Qflow** sebelum distribusi atau pemasangan ke perangkat klien.

> **Penting:** Simpan salinan *source code* asli di luar direktori produksi (`c:\WampDock\host`) sebelum menjalankan *obfuscator*, agar pembaruan dan perbaikan bug tetap mudah dilakukan di masa mendatang. Jangan lupa hapus berkas panduan ini sebelum menyerahkan proyek ke klien.

---

## 1. Daftar Berkas Target

### A. Wajib Di-obfuscate (4 Berkas Inti)

Keempat berkas ini harus di-obfuscate secara bersamaan agar alur pengecekan lisensi tidak dapat dilewati:

| No | Berkas | Peran Utama |
| :-: | :--- | :--- |
| 1 | `src/Security/LicenseService.php` | Memeriksa sidik jari berkas kunci publik (`PINNED_KEY_HASH`), memverifikasi tanda tangan kode aktivasi, dan menyimpan status lisensi di SQLite. |
| 2 | `src/Security/DeviceIdService.php` | Membaca pengenal unik perangkat keras dan membentuk ID Perangkat (`QFLOW-XXXX-XXXX-XXXX-XXXX`). |
| 3 | `src/Middleware/ActivationMiddleware.php` | Gerbang pengaman global yang memblokir seluruh halaman dan jalur API (`403`) apabila berkas lisensi diubah/dihapus atau aplikasi belum diaktivasi. |
| 4 | `index.php` | Titik masuk utama aplikasi yang memasang `ActivationMiddleware` ke seluruh rute Slim v4. |

### B. Opsional (1 Berkas Pendukung)

| No | Berkas | Peran Utama |
| :-: | :--- | :--- |
| 5 | `src/Controllers/ActivationController.php` | Menangani tampilan halaman `/activate`, pengajuan kode aktivasi (`/api/activate`), dan pengecekan status (`/api/activate/status`). |

---

## 2. Simbol yang Wajib Dipertahankan

Jika alat *obfuscator* bekerja per berkas (tidak melakukan sinkronisasi *rename* lintas berkas), **jangan ubah** nama `namespace`, `class`, serta `public method` berikut agar Composer PSR-4 autoloader dan Slim v4 tetap dapat memanggilnya:

| Berkas | Namespace & Class | Public Method yang Dipanggil dari Luar |
| :--- | :--- | :--- |
| `src/Security/LicenseService.php` | `Qflow\Security\LicenseService` | `__construct`, `getDeviceId`, `isPublicKeyIntact`, `verifySignature`, `isActivated`, `getStoredLicense`, `activate` |
| `src/Security/DeviceIdService.php` | `Qflow\Security\DeviceIdService` | `__construct`, `getDeviceId` |
| `src/Middleware/ActivationMiddleware.php` | `Qflow\Middleware\ActivationMiddleware` | `__construct`, `process` |
| `src/Controllers/ActivationController.php` | `Qflow\Controllers\ActivationController` | `__construct`, `showPage`, `activate`, `status` |

> **Tips:** Bagian yang paling efektif untuk disamarkan adalah: nama variabel lokal, *private method* (`loadVerifiedPublicKey`, `base64UrlDecode`, `readMachineIdentifier`, `getOrCreateFallbackId`), *control flow*, serta konstanta `PINNED_KEY_HASH` (disamarkan melalui *string encoding* atau penggabungan potongan string di runtime).

---

## 3. Checklist Sebelum & Sesudah Obfuscation

### Sebelum Obfuscation
- [ ] Pastikan seluruh fitur dan tampilan antarmuka Qflow sudah final dan stabil.
- [ ] Cadangkan seluruh folder `c:\WampDock\host` ke arsip terpisah yang aman.
- [ ] Pastikan berkas `config/master_public.pem` dalam keadaan asli (cocok dengan `PINNED_KEY_HASH`).

### Sesudah Obfuscation
- [ ] Jalankan pemeriksaan sintaks PHP pada seluruh berkas hasil *obfuscation*:
  ```powershell
  & "C:\WampDock\php\php.exe" -l "c:\WampDock\host\index.php"
  & "C:\WampDock\php\php.exe" -l "c:\WampDock\host\src\Security\LicenseService.php"
  & "C:\WampDock\php\php.exe" -l "c:\WampDock\host\src\Security\DeviceIdService.php"
  & "C:\WampDock\php\php.exe" -l "c:\WampDock\host\src\Middleware\ActivationMiddleware.php"
  & "C:\WampDock\php\php.exe" -l "c:\WampDock\host\src\Controllers\ActivationController.php"
  ```
- [ ] **Uji Kunci Asli**: Buka `http://127.0.0.1/` dan pastikan halaman `/activate` atau `/login` terbuka normal (`200 OK`).
- [ ] **Uji Penghapusan Kunci**: Pindahkan sementara `config/master_public.pem` -> pastikan seluruh rute (`/`, `/activate`, `/login`, `/kiosk`, `/display`, `/dashboard`, `/api/*`) langsung terblokir dengan status `403` (*Akses Aplikasi Diblokir*), lalu kembalikan berkas aslinya.
- [ ] **Uji Pengubahan Kunci**: Ubah 1 karakter pada salinan sementara `master_public.pem` -> pastikan aplikasi tetap terblokir `403`, lalu kembalikan berkas aslinya.
- [ ] **Uji Alur Utama**: Uji proses aktivasi, masuk sebagai Administrator dan Petugas, ambil tiket di `/kiosk`, serta panggilan di `/display`.
