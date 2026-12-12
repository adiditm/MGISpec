# Panduan Setup Akses Remote Server Deploy `MGISpec` di Windows (Windows 10/11)

Panduan ini menjelaskan langkah-langkah untuk menyiapkan akses GitHub dan akses deploy FTP (`ftp_tool.py`) ke server remote **`mgispecofficial.com`** (`dev` & `admin`) dari laptop **Windows 10 / Windows 11**.

> **Keamanan Kredensial:** Jangan pernah menyimpan atau mem-*commit* file `.ftp_credentials.json`, `.env`, atau token/password ke repositori Git. File `.ftp_credentials.json` dan `.env` sudah masuk dalam `.gitignore`.

---

## 1. Prasyarat & Instalasi Tool (PowerShell)

Buka **Windows Terminal** atau **PowerShell**, lalu pasang tool yang dibutuhkan:

```powershell
# 1. Pasang Git for Windows (sudah termasuk Git Credential Manager & Git Bash)
winget install --id Git.Git -e --source winget

# 2. Pasang Python 3 (gunakan Python 3.11+ / 3.12+)
winget install --id Python.Python.3.12 -e --source winget
```

Tutup dan buka ulang PowerShell setelah instalasi agar `git` dan `py` terbaca di `PATH`. Verifikasi:

```powershell
git --version
py -3 --version
```

*(Opsional)* Jika Anda perlu mengonversi/memproses banner PNG/WebP memakai Python:

```powershell
py -3 -m pip install --upgrade pip pillow
```

---

## 2. Clone Repository `MGISpec` & Setup Akses GitHub

Gunakan URL HTTPS resmi tanpa menyematkan Personal Access Token (PAT) ke dalam URL remote:

```powershell
cd C:\Projects
git clone https://github.com/adiditm/MGISpec.git
cd C:\Projects\MGISpec
```

Saat diminta autentikasi GitHub:
- **Opsi A (Direkomendasikan — Git Credential Manager):** Saat popup GitHub muncul di Windows, klik **Sign in with your browser** untuk menyimpan kredensial aman di Windows Credential Manager.
- **Opsi B (SSH Key):**
  ```powershell
  ssh-keygen -t ed25519 -C "email-anda@domain.com"
  Get-Content "$env:USERPROFILE\.ssh\id_ed25519.pub"
  ```
  Tambahkan output public key ke **GitHub -> Settings -> SSH and GPG keys**, lalu ubah remote repo bila memakai SSH:
  ```powershell
  git remote set-url origin git@github.com:adiditm/MGISpec.git
  ```

---

## 3. Memasang Kredensial Remote Server (`.ftp_credentials.json`)

Skrip deploy `ftp_tool.py` membaca kredensial dari file **`.ftp_credentials.json`** di root folder repo (`C:\Projects\MGISpec\.ftp_credentials.json`). File ini bersifat privat (di-ignore Git), sehingga **tidak ikut saat `git clone`**.

### Cara Transfer Aman dari Mac Sumber
Salin file `.ftp_credentials.json` dari Mac sumber melalui media privat yang terenkripsi (misalnya **password manager**, **USB terenkripsi**, atau **LocalSend** di jaringan lokal), lalu simpan di `C:\Projects\MGISpec\.ftp_credentials.json`. **Jangan** kirim kredensial melalui chat publik atau email tanpa enkripsi.

### Format Struktur `.ftp_credentials.json`
Jika membuat/memeriksa manual, strukturnya adalah sebagai berikut (ganti placeholder dengan nilai asli dari file sumber):

```json
{
  "default_profile": "dev",
  "profiles": {
    "dev": {
      "host": "mgispecofficial.com",
      "port": 21,
      "user": "<USER_DEV>",
      "pass": "<PASS_DEV>"
    },
    "admin": {
      "host": "mgispecofficial.com",
      "port": 21,
      "user": "<USER_ADMIN>",
      "pass": "<PASS_ADMIN>"
    }
  }
}
```

**Ringkasan Profil FTP:**
- `--profile dev` *(default)* -> Root FTP mengarah ke aplikasi **Laravel 11 + Filament CMS** live staging **`https://dev.mgispecofficial.com`**.
- `--profile admin` -> Root FTP mengarah ke domain utama **`https://mgispecofficial.com`** (saat ini berisi halaman coming soon).

### Kunci Izin File di Windows (PowerShell)
Batasi hak akses file kredensial hanya untuk user Windows Anda sendiri:

```powershell
icacls C:\Projects\MGISpec\.ftp_credentials.json /inheritance:r /grant:r "$($env:USERNAME):F"
```

Pastikan status Git tetap mengabaikan file tersebut:

```powershell
git check-ignore -v .ftp_credentials.json
```

---

## 4. Setup `.env` Lokal *(Opsional — Hanya Jika Menjalankan Laravel di Lokal)*

Jika Anda hanya memakai laptop Windows untuk upload file aset ke remote server lewat `ftp_tool.py`, bagian ini **tidak wajib**. Jika ingin menjalankan aplikasi Laravel lokal di `C:\Projects\MGISpec\kacamata\mgispec`:

1. Salin `kacamata/mgispec/.env.example` menjadi `kacamata/mgispec/.env` (atau transfer `.env` dev secara aman).
2. Pastikan pengaturan penting pada shared hosting/local tetap sesuai:
   - `FILESYSTEM_DISK=public`
   - `QUEUE_CONNECTION=sync` *(shared hosting tidak menjalankan queue worker terpisah untuk reset password)*

---

## 5. Tes Koneksi & Perintah Deploy (`ftp_tool.py`) di PowerShell

Jalankan dari root repo (`C:\Projects\MGISpec`):

```powershell
# 1. Uji koneksi ke server dev (default)
py -3 ftp_tool.py --profile dev test

# 2. Lihat isi direktori remote
py -3 ftp_tool.py --profile dev ls /public/storage
py -3 ftp_tool.py --profile dev ls /public/storage/catalogs
py -3 ftp_tool.py --profile dev ls /public/storage/products/banners

# 3. Upload / replace satu file (selalu pakai forward slash '/' untuk remote path!)
py -3 ftp_tool.py --profile dev upload "kacamata\mgispec\public\catalogs\mgispec-kid-series-catalog-id.pdf" "/public/storage/catalogs/mgispec-kid-series-catalog-id.pdf"

# 4. Download file dari server untuk pengecekan
py -3 ftp_tool.py --profile dev download "/public/storage/catalogs/mgispec-kid-series-catalog-id.pdf" "cek-kid-id.pdf"
```

> **Catatan Penting Khusus Windows (`ftp_tool.py upload_dir`):**
> Di dalam `ftp_tool.py`, fungsi `upload_dir` menggunakan `os.path.relpath()`, yang pada Windows memakai pemisah backslash (`\`). Karena server FTP Linux mengharapkan forward slash (`/`), **hindari menjalankan `upload_dir` pada folder bersarang dari PowerShell/CMD**. Sebagai gantinya:
> - Gunakan loop PowerShell dengan `upload` per file, **atau**
> - Jalankan skrip upload melalui **Git Bash** / **WSL Ubuntu** bila mengunggah satu direktori bertingkat.

Contoh upload banyak file sekaligus di PowerShell dengan remote path `/`:

```powershell
Get-ChildItem "kacamata\mgispec\public\catalogs\*-id.pdf" | ForEach-Object {
    py -3 ftp_tool.py --profile dev upload $_.FullName "/public/storage/catalogs/$($_.Name)"
}
```

---

## 6. Peta Direktori Remote Server (`--profile dev`)

Pada shared hosting `dev.mgispecofficial.com`, `public/storage` adalah **folder fisik** (bukan symlink). Baik **web depan** maupun **Filament CMS** (`/admin`, via `Storage::disk('public')`) membaca langsung dari `/public/storage/`.

| Aset | Lokasi Lokal di Repo | Lokasi Remote Server (`dev`) | Keterangan |
| :--- | :--- | :--- | :--- |
| **Banner Thumbnail WebP (`*-202612.webp`)** | Di dalam `kacamata/mgispec/public/content-import/product-banners-2026-12-02.zip` | `/public/storage/products/banners/` | Tampil di halaman detail produk & CMS `Produk -> Foto -> Banner thumbnail`. |
| **Katalog PDF (`*-id.pdf`, `*-en.pdf`, `*-cn.pdf`)** | `kacamata/mgispec/public/catalogs/` | `/public/storage/catalogs/` **dan** `/public/catalogs/` | `/public/storage/catalogs/` dibaca web depan & CMS (`Produk -> Foto -> Katalog PDF`); `/public/catalogs/` disinkronkan sebagai sumber migrasi. |
| **Arsip Paket Banner** | `kacamata/mgispec/public/content-import/product-banners-2026-12-02.zip` | `/public/content-import/product-banners-2026-12-02.zip` | Sumber paket banner untuk migrasi. |

---

## 7. Checklist Keamanan & Troubleshooting Windows

1. **Verifikasi `.gitignore` sebelum `git add`/`commit`:** Jalankan `git status` dan pastikan `.ftp_credentials.json` maupun `.env` **tidak pernah muncul** di daftar perubahan yang akan di-*commit*.
2. **FTP Passive Mode & Windows Defender Firewall:** Modul `ftplib.FTP` Python di Windows menggunakan passive mode secara default. Jika koneksi `test` timeout atau gagal `LIST`/`STOR`, izinkan `python.exe` pada **Windows Security -> Firewall & network protection -> Allow an app through firewall**, atau pastikan VPN/jaringan kantor tidak memblokir port TCP `21` dan port data FTP pasif.
3. **Cache Browser Setelah Replace Banner WebP:** Server LiteSpeed mengirim `Cache-Control: public, max-age=604800` untuk `.webp`. Setelah mengganti banner di server, lakukan hard refresh (**`Ctrl + Shift + R`**) di Chrome/Edge untuk melihat gambar terbaru.
