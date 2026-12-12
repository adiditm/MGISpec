# Panduan Setup Akses Remote Server Deploy `MGISpec` di macOS Sequoia

Panduan ini menjelaskan langkah-langkah untuk menyiapkan akses GitHub dan akses deploy FTP (`ftp_tool.py`) ke server remote **`mgispecofficial.com`** (`dev` & `admin`) di perangkat **macOS Sequoia (macOS 15)**.

> **Keamanan Kredensial:** Jangan pernah menyimpan atau mem-*commit* file `.ftp_credentials.json`, `.env`, atau token/password ke repositori Git. File `.ftp_credentials.json` dan `.env` sudah masuk dalam `.gitignore`.

---

## 1. Prasyarat & Instalasi Tool (Terminal / `zsh`)

Buka aplikasi **Terminal** (`zsh`), lalu pasang Xcode Command Line Tools, Homebrew (jika belum ada), Git, dan Python 3:

```bash
# 1. Pasang Xcode Command Line Tools (menyediakan git, clang, dan Swift bawaan macOS)
xcode-select --install

# 2. Pasang Homebrew jika belum terpasang (lewati jika `brew --version` sudah berhasil)
/bin/bash -c "$(curl -fsSL https://raw.githubusercontent.com/Homebrew/install/HEAD/install.sh)"

# 3. Pasang Git terbaru & Python 3 via Homebrew
brew install git python
```

Verifikasi instalasi di Terminal:

```bash
git --version
python3 --version
/usr/bin/swift --version
```

*(Opsional)* Jika Anda perlu memproses/mengonversi gambar PNG/WebP memakai Python secara lokal:

```bash
python3 -m pip install --user pillow
# atau gunakan virtualenv di dalam root repo:
# python3 -m venv venv && source venv/bin/activate && pip install pillow
```

---

## 2. Clone Repository `MGISpec` & Setup Akses GitHub

Gunakan URL HTTPS resmi tanpa menyematkan Personal Access Token (PAT) di URL remote:

```bash
mkdir -p ~/Projects
cd ~/Projects
git clone https://github.com/adiditm/MGISpec.git
cd ~/Projects/MGISpec
```

Atur penyimpanan kredensial aman di macOS Sequoia agar tidak perlu memasukkan password/token berulang kali:
- **Opsi A (HTTPS + macOS Keychain / GitHub CLI):**
  ```bash
  git config --global credential.helper osxkeychain
  # Jika ingin login via browser OAuth:
  brew install gh
  gh auth login
  ```
- **Opsi B (SSH Key `ed25519` + Keychain):**
  ```bash
  ssh-keygen -t ed25519 -C "email-anda@domain.com"
  eval "$(ssh-agent -s)"
  ```
  Tambahkan blok berikut ke `~/.ssh/config`:
  ```sshconfig
  Host github.com
    AddKeysToAgent yes
    UseKeychain yes
    IdentityFile ~/.ssh/id_ed25519
  ```
  Lalu simpan passphrase ke Keychain, salin public key ke GitHub (**Settings -> SSH and GPG keys**), dan ubah remote jika ingin memakai SSH:
  ```bash
  ssh-add --apple-use-keychain ~/.ssh/id_ed25519
  pbcopy < ~/.ssh/id_ed25519.pub
  git remote set-url origin git@github.com:adiditm/MGISpec.git
  ```

---

## 3. Memasang Kredensial Remote Server (`.ftp_credentials.json`)

Skrip deploy `ftp_tool.py` membaca kredensial dari file **`.ftp_credentials.json`** di root folder repo (`~/Projects/MGISpec/.ftp_credentials.json`). File ini bersifat privat (di-ignore Git), sehingga **tidak ikut saat `git clone`**.

### Cara Transfer Aman dari Mac Sumber
Transfer file `.ftp_credentials.json` dari Mac sebelumnya menggunakan **AirDrop** antar-Mac, **password manager**, atau **USB terenkripsi**, lalu simpan di root repo `~/Projects/MGISpec/.ftp_credentials.json`.

### Format Struktur `.ftp_credentials.json`
Struktur file harus persis seperti berikut (isi nilai asli dari file sumber):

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

### Kunci Izin File di macOS (`chmod 600`)
Pastikan hanya user macOS Anda yang dapat membaca/menulis file kredensial:

```bash
chmod 600 ~/Projects/MGISpec/.ftp_credentials.json
git check-ignore -v .ftp_credentials.json
```

---

## 4. Setup `.env` Lokal *(Opsional — Hanya Jika Menjalankan Laravel di Lokal)*

Jika Mac Sequoia ini hanya dipakai untuk upload aset deploy via `ftp_tool.py`, langkah ini bisa dilewati. Jika ingin menjalankan Laravel secara lokal di `~/Projects/MGISpec/kacamata/mgispec`:

```bash
cp kacamata/mgispec/.env.example kacamata/mgispec/.env
chmod 600 kacamata/mgispec/.env
```

Pastikan variabel berikut tetap konsisten dengan konfigurasi server:
- `FILESYSTEM_DISK=public`
- `QUEUE_CONNECTION=sync` *(shared hosting tidak menjalankan queue worker terpisah untuk reset password)*

---

## 5. Tes Koneksi & Perintah Deploy (`ftp_tool.py`) di Terminal (`zsh`)

Jalankan dari root repo (`~/Projects/MGISpec`):

```bash
# 1. Uji koneksi ke server dev (default)
python3 ftp_tool.py --profile dev test

# 2. Lihat isi direktori remote
python3 ftp_tool.py --profile dev ls /public/storage
python3 ftp_tool.py --profile dev ls /public/storage/catalogs
python3 ftp_tool.py --profile dev ls /public/storage/products/banners

# 3. Upload / replace satu file
python3 ftp_tool.py --profile dev upload \
  "kacamata/mgispec/public/catalogs/mgispec-kid-series-catalog-id.pdf" \
  "/public/storage/catalogs/mgispec-kid-series-catalog-id.pdf"

# 4. Upload satu folder rekursif (didukung langsung di macOS)
python3 ftp_tool.py --profile dev upload_dir <folder_lokal> /public/storage/products/banners

# 5. Download file dari server untuk verifikasi
python3 ftp_tool.py --profile dev download \
  "/public/storage/catalogs/mgispec-kid-series-catalog-id.pdf" \
  "cek-kid-id.pdf"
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

## 7. Checklist Keamanan & Troubleshooting macOS Sequoia

1. **Prompt Izin Jaringan / Firewall di macOS Sequoia:** Saat pertama kali menjalankan Terminal atau Python untuk koneksi keluar, macOS Sequoia dapat menampilkan dialog izin jaringan/firewall. Klik **Allow** agar koneksi FTP (`port 21` + passive data ports) tidak diblokir. Cek juga di **System Settings -> Network -> Firewall** jika koneksi mengalami timeout.
2. **Jangan Pernah Commit Kredensial:** Pastikan `git status` tidak pernah menampilkan `.ftp_credentials.json`, `.env`, atau file token sebelum menjalankan `git commit` dan `git push`.
3. **Cache Browser Setelah Replace Banner WebP:** Server LiteSpeed mengirim `Cache-Control: public, max-age=604800` untuk `.webp`. Setelah mengunggah banner baru, lakukan hard refresh (**`Cmd + Shift + R`**) di Safari/Chrome pada macOS.
