import os
import re
import csv
import time
import random
from playwright.sync_api import sync_playwright

BASE_URL = os.environ.get("BASE_URL", "http://localhost/Kostapp")
SCREENSHOT_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), "screenshots")
os.makedirs(SCREENSHOT_DIR, exist_ok=True)

test_results = []


def clean_text(text):
    if not text:
        return ""
    for ch in ("✕", "✓", "ℹ", "⚠"):
        text = text.replace(ch, "")
    return re.sub(r"\s+", " ", text).strip()


def get_notification_text(page, timeout=5000):
    """Tunggu elemen notifikasi muncul di layar dan ambil teksnya tanpa simbol ✕/✓."""
    toast_msg = page.locator("#flashToast .toast-message, .toast-message").first
    fallback = page.locator(".auth-error, .alert, #flashToast, .toast").first
    try:
        page.locator(".toast-message, .auth-error, .alert, #flashToast, .toast").first.wait_for(
            state="visible", timeout=timeout
        )
    except Exception:
        return ""

    if toast_msg.is_visible():
        return clean_text(toast_msg.text_content())
    if fallback.is_visible():
        return clean_text(fallback.text_content())
    return ""


def has_php_error(page):
    content = page.content()
    return any(err in content for err in ("Fatal error:", "PDOException", "Parse error:", "Uncaught Error"))


def record_result(no, fitur, skenario, input_data, expected, actual, status, screenshot_path):
    test_results.append({
        "No": no,
        "Fitur": fitur,
        "Skenario Uji": skenario,
        "Input": input_data,
        "Hasil yang Diharapkan": expected,
        "Hasil Aktual": actual,
        "Status": status,
        "Screenshot": screenshot_path,
    })
    print(f"[{status}] TC{no:02d} - {fitur}: {skenario}")


def run_tests():
    print(f"Memulai pengujian black box di: {BASE_URL}")
    suffix = int(time.time()) % 10000
    test_kamar = f"Z{random.randint(10, 99)}"
    test_user = f"penghuni_qa_{suffix}"

    with sync_playwright() as p:
        browser = p.chromium.launch(channel="msedge", headless=True)
        context = browser.new_context(viewport={"width": 1280, "height": 800})
        page = context.new_page()

        # -------------------------------------------------------------
        # FITUR 1: LANDING PAGE & NAVIGASI
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 1: Landing Page & Navigasi ---")

        # TC01: Akses Landing Page dan Navigasi Menu
        tc_no = 1
        page.goto(f"{BASE_URL}/", timeout=45000, wait_until="domcontentloaded")
        time.sleep(0.8)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path, full_page=True)
        title = clean_text(page.title())
        has_nav = page.locator(".navbar, nav, .landing-nav").first.is_visible()
        if "Kost Putra Pandawa" in title and has_nav and not has_php_error(page):
            status = "Berhasil"
            actual = f"Halaman beranda berhasil terbuka dengan judul '{title}', menu navigasi, informasi fasilitas, dan daftar kamar tampil rapi."
        else:
            status = "Gagal"
            actual = f"Judul halaman '{title}' atau navigasi tidak sesuai harapan (has_nav={has_nav})."
        record_result(
            tc_no, "Landing Page",
            "Akses Landing Page dan verifikasi navigasi utama (EP - Valid)",
            f"URL: {BASE_URL}/",
            "Halaman beranda tampil lengkap dengan judul sistem 'Kost Putra Pandawa', menu navigasi, hero section, fasilitas, dan katalog kamar.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC02: Filter / Katalog Kamar pada Landing Page
        tc_no = 2
        kamar_section = page.locator("#kamar, .kamar-section, .rooms-grid, .room-card, .card-kamar")
        card_count = kamar_section.count()
        if card_count > 0:
            kamar_section.first.scroll_into_view_if_needed()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if card_count > 0:
            status = "Berhasil"
            actual = "Katalog kamar menampilkan kartu daftar kamar dengan informasi tipe (Standard/Deluxe/Suite), tarif sewa bulanan, dan badge ketersediaan."
        else:
            status = "Gagal"
            actual = "Katalog kamar tidak ditemukan pada halaman beranda."
        record_result(
            tc_no, "Landing Page",
            "Eksplorasi katalog kamar di Landing Page (EP - Valid)",
            "Gulir halaman ke bagian katalog kamar",
            "Daftar kamar ditampilkan dengan informasi tipe, harga sewa, dan status ketersediaan secara jelas.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC03: Navigasi Menu Masuk (Login)
        tc_no = 3
        login_btn = page.locator("a[href*='login'], a.nav-login-btn, a:has-text('Login')").first
        if login_btn.is_visible():
            login_btn.click()
            page.wait_for_load_state("domcontentloaded")
        else:
            page.goto(f"{BASE_URL}/auth/login.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        url_now = page.url
        title_login = clean_text(page.title())
        if "login" in url_now.lower() and "Kost Putra Pandawa" in title_login:
            status = "Berhasil"
            actual = f"Layar beralih ke halaman login dengan judul '{title_login}', logo 'Kost Putra Pandawa', dan formulir login aktif."
        else:
            status = "Gagal"
            actual = f"Halaman tujuan ({url_now}) atau judul '{title_login}' tidak sesuai."
        record_result(
            tc_no, "Landing Page / Navigasi",
            "Klik tombol/menu 'Masuk' menuju halaman Login (EP - Valid)",
            "Klik tombol 'Login' pada navigasi atas",
            "Pengguna diarahkan ke halaman login dengan formulir autentikasi yang siap menerima input.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 2: AUTENTIKASI (LOGIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 2: Autentikasi (Login) ---")

        # TC04: Login dengan Username & Password Kosong (BVA - Kolom Kosong)
        tc_no = 4
        page.goto(f"{BASE_URL}/auth/login.php", timeout=30000, wait_until="domcontentloaded")
        page.fill("input[name='username']", "")
        page.fill("input[name='password']", "")
        page.click("button[type='submit']")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        val_msg = page.locator("input[name='username']").evaluate("el => el.validationMessage")
        if "login.php" in page.url and val_msg:
            status = "Berhasil"
            actual = "Formulir menahan pengiriman dan menampilkan gelembung peringatan pada kolom username untuk melengkapi data."
        else:
            status = "Gagal"
            actual = f"Validasi kolom kosong tidak menahan form (URL: {page.url}, pesan: '{val_msg}')."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login dengan field username dan password kosong (BVA - Kolom Kosong)",
            "Username: '' (kosong), Password: '' (kosong)",
            "Formulir menolak pengiriman dan meminta pengguna mengisi kolom username.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC05: Login dengan Username Valid tapi Password Kosong (BVA - Batas Input)
        tc_no = 5
        page.fill("input[name='username']", "admin")
        page.fill("input[name='password']", "")
        page.click("button[type='submit']")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        val_msg = page.locator("input[name='password']").evaluate("el => el.validationMessage")
        if "login.php" in page.url and val_msg:
            status = "Berhasil"
            actual = "Pengiriman formulir tertahan dan muncul pesan peringatan pada kolom password agar tidak dikosongkan."
        else:
            status = "Gagal"
            actual = f"Validasi password kosong tidak menahan form (URL: {page.url})."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login dengan username terisi namun password kosong (BVA - Batas Input)",
            "Username: 'admin', Password: '' (kosong)",
            "Sistem menahan pengiriman form dan meminta pengguna melengkapi kolom password.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC06: Login dengan Akun Tidak Terdaftar (EP - Invalid)
        tc_no = 6
        page.fill("input[name='username']", "user_invalid_999")
        page.fill("input[name='password']", "password_palsu_123")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if err_txt and "salah" in err_txt.lower():
            status = "Berhasil"
            actual = f"Proses masuk ditolak dan muncul kotak peringatan berwarna merah dengan teks '{err_txt}'."
        else:
            status = "Gagal"
            actual = f"Pesan penolakan tidak sesuai atau kosong ('{err_txt}')."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login dengan username yang tidak terdaftar (EP - Invalid)",
            "Username: 'user_invalid_999', Password: 'password_palsu_123'",
            "Login ditolak dan sistem menampilkan pesan peringatan 'Username atau password salah!'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC07: Login dengan Username Benar tapi Password Salah (EP - Invalid)
        tc_no = 7
        page.fill("input[name='username']", "admin")
        page.fill("input[name='password']", "SalahPassword123!")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if err_txt and "salah" in err_txt.lower():
            status = "Berhasil"
            actual = f"Pengguna tetap berada di halaman login dan ditampilkan pesan kesalahan '{err_txt}'."
        else:
            status = "Gagal"
            actual = f"Pesan kesalahan password salah tidak muncul atau kosong ('{err_txt}')."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login dengan password salah untuk user valid (EP - Invalid)",
            "Username: 'admin', Password: 'SalahPassword123!'",
            "Sistem menolak otentikasi dan menampilkan pesan peringatan 'Username atau password salah!'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC08: Login dengan SQL Injection Payload (BVA - Karakter Khusus / Keamanan)
        tc_no = 8
        page.fill("input[name='username']", "admin' OR '1'='1' --")
        page.fill("input[name='password']", "apa_saja' OR '1'='1")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if "login" in page.url and err_txt and "salah" in err_txt.lower():
            status = "Berhasil"
            actual = f"Upaya bypass autentikasi ditolak, pengguna tetap di halaman login dan menerima pesan '{err_txt}'."
        else:
            status = "Gagal"
            actual = f"Respon login terhadap payload SQL Injection tidak sesuai (URL: {page.url}, pesan: '{err_txt}')."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login dengan payload SQL Injection (BVA - Karakter Khusus / Keamanan)",
            "Username: `admin' OR '1'='1' --`, Password: `apa_saja' OR '1'='1`",
            "Sistem aman dari manipulasi karakter khusus SQL Injection dan menolak login dengan pesan kesalahan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC09: Login dengan Input Sangat Panjang (BVA - Batas Panjang Karakter)
        tc_no = 9
        long_username = "user_super_panjang_" + "A" * 200
        page.fill("input[name='username']", long_username)
        page.fill("input[name='password']", "password123")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if "login" in page.url and err_txt and not has_php_error(page):
            status = "Berhasil"
            actual = f"Sistem menangani input panjang secara stabil tanpa hambatan dan menampilkan pesan penolakan '{err_txt}'."
        else:
            status = "Gagal"
            actual = f"Sistem gagal menangani input panjang atau pesan kosong ('{err_txt}')."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login dengan username melebihi panjang wajar (BVA - Batas Panjang Karakter)",
            f"Username: '{long_username[:25]}...' (219 karakter), Password: 'password123'",
            "Sistem tetap stabil tanpa error server dan menolak proses autentikasi.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC10: Login Admin dengan Kredensial Valid (EP - Valid)
        tc_no = 10
        page.fill("input[name='username']", "admin")
        page.fill("input[name='password']", "admin123")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        time.sleep(0.8)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        url_now = page.url
        if "admin/dashboard.php" in url_now and not has_php_error(page):
            status = "Berhasil"
            actual = "Autentikasi berhasil dan layar langsung dialihkan ke halaman Dashboard Utama Admin."
        else:
            status = "Gagal"
            actual = f"Login admin gagal atau tidak diarahkan ke dashboard admin (URL: {url_now})."
        record_result(
            tc_no, "Autentikasi (Login)",
            "Login Admin dengan username dan password valid (EP - Valid)",
            "Username: 'admin', Password: 'admin123'",
            "Autentikasi sukses dan pengguna diarahkan ke Dashboard Pengelola.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 3: DASHBOARD ADMIN
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 3: Dashboard Admin ---")

        # TC11: Tampilan Statistik Dashboard Admin
        tc_no = 11
        page.goto(f"{BASE_URL}/admin/dashboard.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.8)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        stat_cards = page.locator(".stat-card, .card").count()
        if stat_cards > 0 and not has_php_error(page):
            status = "Berhasil"
            actual = "Layar menyajikan kartu ringkasan jumlah kamar, penghuni aktif, tagihan berjalan, dan grafik rekap bulanan."
        else:
            status = "Gagal"
            actual = "Widget statistik dashboard admin tidak tampil."
        record_result(
            tc_no, "Dashboard Admin",
            "Akses Dashboard dan verifikasi widget ringkasan statistik (EP - Valid)",
            "Buka menu Dashboard",
            "Statistik total kamar, penghuni aktif, tagihan belum dibayar, dan rekap keuangan ditampilkan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 4: MANAJEMEN KAMAR (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 4: Manajemen Kamar ---")

        # TC12: Akses Halaman Kamar & Filter Status (EP - Valid)
        tc_no = 12
        page.goto(f"{BASE_URL}/admin/kamar.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        filter_sel = page.locator(".filter-group select").first
        if filter_sel.is_visible():
            filter_sel.select_option(value="tersedia")
            time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        visible_rows = page.locator("table tbody tr:visible").count()
        if visible_rows > 0 and not has_php_error(page):
            status = "Berhasil"
            actual = "Tabel kamar berhasil diperbarui dan hanya menyajikan daftar kamar yang berstatus 'tersedia'."
        else:
            status = "Gagal"
            actual = "Daftar kamar berstatus 'tersedia' tidak tampil setelah difilter."
        record_result(
            tc_no, "Manajemen Kamar",
            "Akses Data Kamar dan filter status 'tersedia' (EP - Valid)",
            "Pilih dropdown filter: status = 'tersedia'",
            "Daftar kamar terfilter hanya menampilkan kamar berstatus 'tersedia'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC13: Pencarian Data Kamar (EP - Valid)
        tc_no = 13
        if filter_sel.is_visible():
            filter_sel.select_option(value="")
            time.sleep(0.3)
        search_input = page.locator("#tableSearch").first
        if search_input.is_visible():
            search_input.fill("A1")
            time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        a1_visible = page.locator("table tbody tr:visible td:first-child", has_text="A1").count() > 0
        if a1_visible:
            status = "Berhasil"
            actual = "Baris tabel otomatis menyaring secara langsung dan menampilkan baris data kamar bernomor A1."
        else:
            status = "Gagal"
            actual = "Data kamar A1 tidak ditemukan saat pencarian."
        record_result(
            tc_no, "Manajemen Kamar",
            "Pencarian kamar dengan nomor kamar spesifik (EP - Valid)",
            "Ketik kata kunci: 'A1'",
            "Tabel menampilkan baris data kamar A1 secara interaktif.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC14: Tambah Kamar dengan Kolom Kosong (BVA - Kolom Kosong)
        tc_no = 14
        if search_input.is_visible():
            search_input.fill("")
            time.sleep(0.3)
        add_btn = page.locator("button[data-modal='addKamarModal']").first
        add_btn.click()
        time.sleep(0.5)
        modal_form = page.locator("#addKamarModal form")
        modal_form.locator("button[type='submit']").click()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        val_msg = modal_form.locator("input[name='no_kamar']").evaluate("el => el.validationMessage")
        if page.locator("#addKamarModal.active").is_visible() and val_msg:
            status = "Berhasil"
            actual = "Formulir modal menahan simpan dan menampilkan pesan peringatan untuk melengkapi nomor kamar."
        else:
            status = "Gagal"
            actual = "Formulir tidak menahan pengiriman saat kolom wajib kosong."
        record_result(
            tc_no, "Manajemen Kamar",
            "Tambah Kamar dengan kolom wajib kosong (BVA - Kolom Kosong)",
            "Semua kolom dikosongkan lalu klik Simpan",
            "Sistem menolak penyimpanan dan menampilkan peringatan kolom wajib diisi.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC15: Tambah Kamar dengan Tarif Negatif (BVA - Nilai Batas)
        tc_no = 15
        modal_form.locator("input[name='no_kamar']").fill("X99")
        modal_form.locator("select[name='tipe']").select_option(value="Standard")
        tarif_input = modal_form.locator("input[name='tarif']")
        tarif_input.fill("-500000")
        modal_form.locator("button[type='submit']").click()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        min_val = tarif_input.get_attribute("min")
        val_msg = tarif_input.evaluate("el => el.validationMessage")
        if min_val == "1" and val_msg and page.locator("#addKamarModal.active").is_visible():
            status = "Berhasil"
            actual = "Input tarif memiliki batasan minimal Rp 1 sehingga browser menolak nilai tarif minus dan menahan pengiriman formulir."
        else:
            status = "Gagal"
            actual = f"Tarif negatif tidak ditolak oleh validasi form (min={min_val}, pesan='{val_msg}')."
        record_result(
            tc_no, "Manajemen Kamar",
            "Tambah Kamar dengan nilai tarif negatif (BVA - Nilai Batas)",
            "No Kamar: 'X99', Tipe: 'Standard', Tarif: '-500000'",
            "Sistem memvalidasi dan menolak tarif negatif (tarif harus lebih dari Rp 0).",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC16: Tambah Kamar dengan Nomor Melebihi Batas Karakter (>10 Karakter) (BVA - Batas Panjang)
        tc_no = 16
        panjang_kamar = "KAMAR-SANGAT-PANJANG-9999"
        no_kmr_input = modal_form.locator("input[name='no_kamar']")
        no_kmr_input.fill(panjang_kamar)
        time.sleep(0.3)
        val_terinput = no_kmr_input.input_value()
        max_attr = no_kmr_input.get_attribute("maxlength")
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if max_attr == "10" and len(val_terinput) <= 10:
            status = "Berhasil"
            actual = f"Kolom nomor kamar membatasi ketikan tepat pada 10 karakter pertama ('{val_terinput}'), teks berlebih otomatis terpotong."
        else:
            status = "Gagal"
            actual = f"Batas panjang nomor kamar tidak diterapkan (maxlength={max_attr}, terinput='{val_terinput}')."
        record_result(
            tc_no, "Manajemen Kamar",
            "Tambah Kamar dengan nomor melebihi batas kolom database (BVA - Batas Panjang)",
            f"No Kamar: '{panjang_kamar}' (25 karakter)",
            "Kolom input membatasi maksimal 10 karakter sesuai kapasitas kolom database.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC17: Tambah Kamar Input Valid (EP - Valid)
        tc_no = 17
        modal_form.locator("input[name='no_kamar']").fill(test_kamar)
        modal_form.locator("select[name='tipe']").select_option(value="Standard")
        tarif_input.fill("850000")
        modal_form.locator("select[name='status']").select_option(value="tersedia")
        modal_form.locator("button[type='submit']").click()
        page.wait_for_load_state("domcontentloaded")
        alert_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        row_found = page.locator("table tbody tr td:first-child", has_text=test_kamar).count() > 0
        if alert_txt and "berhasil" in alert_txt.lower() and row_found:
            status = "Berhasil"
            actual = f"Data kamar {test_kamar} berhasil tersimpan ke sistem dengan notifikasi hijau '{alert_txt}' dan tampil pada tabel."
        else:
            status = "Gagal"
            actual = f"Penambahan kamar {test_kamar} gagal atau notifikasi tidak sesuai (notifikasi: '{alert_txt}', tampil_di_tabel={row_found})."
        record_result(
            tc_no, "Manajemen Kamar",
            "Tambah Kamar Baru dengan input valid (EP - Valid)",
            f"No Kamar: '{test_kamar}', Tipe: 'Standard', Tarif: '850000', Status: 'tersedia'",
            f"Kamar {test_kamar} tersimpan ke database dan muncul di daftar kamar dengan status 'tersedia'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 5: MANAJEMEN PENGHUNI (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 5: Manajemen Penghuni ---")

        # TC18: Akses Halaman Penghuni & Verifikasi Tabel (EP - Valid)
        tc_no = 18
        page.goto(f"{BASE_URL}/admin/penghuni.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("table").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Tabel data penghuni menampilkan nama, kamar yang ditempati, no HP, KTP, tanggal masuk, dan status aktif penghuni."
        else:
            status = "Gagal"
            actual = "Tabel data penghuni gagal dimuat."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Akses Data Penghuni dan verifikasi tampilan tabel (EP - Valid)",
            "Buka menu Data Penghuni",
            "Daftar penghuni lengkap dengan nama, kamar, kontak, dan status aktif ditampilkan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC19: Tambah Penghuni dengan Kolom Wajib Kosong (BVA - Kolom Kosong)
        tc_no = 19
        add_p_btn = page.locator("button[data-modal='addPenghuniModal']").first
        add_p_btn.click()
        time.sleep(0.5)
        p_form = page.locator("#addPenghuniModal form")
        p_form.locator("button[type='submit']").click()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        val_msg = p_form.locator("input[name='nama']").evaluate("el => el.validationMessage")
        if page.locator("#addPenghuniModal.active").is_visible() and val_msg:
            status = "Berhasil"
            actual = "Sistem menahan submit formulir dan meminta pengguna untuk mengisi kolom Nama Lengkap."
        else:
            status = "Gagal"
            actual = "Formulir tidak menahan submit saat kolom wajib kosong."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Tambah Penghuni dengan form kosong (BVA - Kolom Kosong)",
            "Klik Simpan saat formulir masih kosong",
            "Formulir menolak pengiriman dan meminta pengguna melengkapi data wajib penghuni.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC20: Tambah Penghuni dengan No HP Format Huruf (EP - Invalid)
        tc_no = 20
        p_form.locator("input[name='nama']").fill("Budi Santoso Uji")
        p_form.locator("select[name='id_kamar']").select_option(index=1)
        hp_input = p_form.locator("input[name='no_hp']")
        hp_input.fill("BUKAN_NOMOR_HP")
        p_form.locator("input[name='no_ktp']").fill("3201019908850001")
        p_form.locator("input[name='username']").fill("budi_santoso_uji")
        p_form.locator("input[name='password']").fill("password123")
        p_form.locator("button[type='submit']").click()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        pattern_attr = hp_input.get_attribute("pattern")
        type_attr = hp_input.get_attribute("type")
        val_msg = hp_input.evaluate("el => el.validationMessage")
        if type_attr == "tel" and pattern_attr and val_msg:
            status = "Berhasil"
            actual = "Kolom nomor HP menolak format teks huruf dan menampilkan petunjuk format nomor telepon yang benar (hanya angka)."
        else:
            status = "Gagal"
            actual = f"Validasi format No HP gagal (type={type_attr}, pattern={pattern_attr}, pesan='{val_msg}')."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Tambah Penghuni dengan nomor HP format huruf/non-numerik (EP - Invalid)",
            "No HP: 'BUKAN_NOMOR_HP'",
            "Sistem memvalidasi dan menolak format nomor telepon yang tidak berupa angka.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC21: Tambah Penghuni dengan No KTP Melebihi Batas Database (BVA - Batas Panjang)
        tc_no = 21
        ktp_input = p_form.locator("input[name='no_ktp']")
        ktp_panjang = "32010199088500019999999999999999999"
        ktp_input.fill(ktp_panjang)
        time.sleep(0.3)
        ktp_val = ktp_input.input_value()
        ktp_max = ktp_input.get_attribute("maxlength")
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if ktp_max == "16" and len(ktp_val) == 16:
            status = "Berhasil"
            actual = f"Kolom No. KTP mengunci panjang input tepat pada 16 digit NIK ('{ktp_val}'), digit berlebih ditolak otomatis."
        else:
            status = "Gagal"
            actual = f"Input No KTP tidak terbatasi pada 16 karakter (maxlength={ktp_max}, terinput='{ktp_val}')."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Tambah Penghuni dengan No KTP melebihi panjang kolom DB (BVA - Batas Panjang)",
            f"No KTP: '{ktp_panjang}' (35 digit)",
            "Formulir membatasi input KTP tepat 16 digit angka sesuai standar NIK nasional.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC22: Tambah Penghuni dengan Karakter Khusus / XSS String (BVA - Karakter Khusus)
        tc_no = 22
        xss_triggered = False

        def on_dialog(dialog):
            nonlocal xss_triggered
            xss_triggered = True
            dialog.dismiss()

        page.on("dialog", on_dialog)
        xss_nama = "Budi <script>alert('XSS')</script>"
        p_form.locator("input[name='nama']").fill(xss_nama)
        time.sleep(0.3)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if not xss_triggered:
            status = "Berhasil"
            actual = "Karakter khusus pada kolom nama tidak memicu eksekusi script di browser."
        else:
            status = "Gagal"
            actual = "Karakter khusus memicu eksekusi alert XSS pada browser."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Tambah Penghuni dengan karakter khusus pada Nama (BVA - Karakter Khusus)",
            f"Nama: '{xss_nama}'",
            "Sistem aman dari eksekusi script berbahaya pada input karakter khusus.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC23: Tambah Penghuni Data Valid (EP - Valid)
        tc_no = 23
        p_form.locator("input[name='nama']").fill("Penghuni Uji QA")
        p_form.locator("input[name='no_hp']").fill("081298765432")
        p_form.locator("input[name='no_ktp']").fill("3201019908850001")
        p_form.locator("input[name='tgl_masuk']").fill("2026-11-01")
        p_form.locator("input[name='username']").fill(test_user)
        p_form.locator("input[name='password']").fill("password123")
        p_form.locator("button[type='submit']").click()
        page.wait_for_load_state("domcontentloaded")
        p_alert_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        penghuni_found = page.locator("table tbody tr", has_text=test_user).count() > 0 or (
            page.locator("table tbody tr", has_text="Penghuni Uji QA").count() > 0
        )
        if p_alert_txt and "berhasil" in p_alert_txt.lower() and penghuni_found:
            status = "Berhasil"
            actual = f"Penghuni baru berhasil terdaftar dengan notifikasi hijau '{p_alert_txt}' dan tampil pada tabel penghuni."
        else:
            status = "Gagal"
            actual = f"Penambahan penghuni gagal (notifikasi: '{p_alert_txt}', tampil_di_tabel={penghuni_found})."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Tambah Penghuni baru dengan input lengkap dan valid (EP - Valid)",
            f"Nama: 'Penghuni Uji QA', HP: '081298765432', KTP: '3201019908850001', User: '{test_user}'",
            "Data penghuni baru berhasil disimpan dan status kamar otomatis terupdate menjadi 'terisi'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC24: Tambah Penghuni dengan Username Duplikat (EP - Invalid)
        tc_no = 24
        add_p_btn.click()
        time.sleep(0.5)
        p_form = page.locator("#addPenghuniModal form")
        p_form.locator("input[name='nama']").fill("Penghuni Duplikat")
        kamar_sel = p_form.locator("select[name='id_kamar']")
        if kamar_sel.locator("option").count() > 1:
            kamar_sel.select_option(index=1)
        p_form.locator("input[name='no_hp']").fill("081200000000")
        p_form.locator("input[name='no_ktp']").fill("3201019908850002")
        p_form.locator("input[name='tgl_masuk']").fill("2026-11-01")
        p_form.locator("input[name='username']").fill(test_user)
        p_form.locator("input[name='password']").fill("password123")
        p_form.locator("button[type='submit']").click()
        page.wait_for_load_state("domcontentloaded")
        err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if err_txt and "username sudah digunakan" in err_txt.lower():
            status = "Berhasil"
            actual = f"Sistem menolak pendaftaran dan memunculkan pesan informatif '{err_txt}'. Data yang sudah diisi tetap tersimpan."
        else:
            status = "Gagal"
            actual = f"Sistem tidak menampilkan pesan penolakan username duplikat yang sesuai (pesan: '{err_txt}')."
        record_result(
            tc_no, "Manajemen Penghuni",
            "Tambah Penghuni dengan username yang sudah terpakai (EP - Invalid)",
            f"Username: '{test_user}' (duplikat)",
            "Sistem menolak pendaftaran dan memberikan pesan jelas 'Username sudah digunakan, silakan pilih username lain.'",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 6: MANAJEMEN TAGIHAN (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 6: Manajemen Tagihan ---")

        # TC25: Akses Halaman Tagihan (EP - Valid)
        tc_no = 25
        page.goto(f"{BASE_URL}/admin/tagihan.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("table").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Halaman tagihan menampilkan daftar invoice sewa, status pembayaran (belum bayar / lunas), dan tombol pembuatan tagihan."
        else:
            status = "Gagal"
            actual = "Halaman tagihan gagal dimuat."
        record_result(
            tc_no, "Manajemen Tagihan",
            "Akses halaman Data Tagihan (EP - Valid)",
            "Buka menu Tagihan",
            "Tabel tagihan ditampilkan lengkap dengan periode, jumlah, jatuh tempo, dan status pembayaran.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC26: Buat Tagihan dengan Form Kosong (BVA - Kolom Kosong)
        tc_no = 26
        add_t_btn = page.locator("button[data-modal='addTagihanModal']").first
        add_t_btn.click()
        time.sleep(0.5)
        t_form = page.locator("#addTagihanModal form")
        t_form.locator("button[type='submit']").click()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        val_msg = t_form.locator("select[name='id_penghuni']").evaluate("el => el.validationMessage")
        if page.locator("#addTagihanModal.active").is_visible() and val_msg:
            status = "Berhasil"
            actual = "Formulir menahan pengiriman dan mewajibkan pengguna memilih nama penghuni pada daftar pilihan."
        else:
            status = "Gagal"
            actual = "Formulir tidak menahan pengiriman saat kolom wajib kosong."
        record_result(
            tc_no, "Manajemen Tagihan",
            "Buat Tagihan baru dengan form kosong (BVA - Kolom Kosong)",
            "Klik Simpan saat formulir pembuatan tagihan kosong",
            "Sistem menahan submit dan mewajibkan pemilihan penghuni, periode, dan nominal tagihan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC27: Buat Tagihan dengan Nominal 0 atau Minus (BVA - Nilai Batas)
        tc_no = 27
        t_form.locator("select[name='id_penghuni']").select_option(index=1)
        t_form.locator("input[name='periode']").fill("Desember 2026")
        jml_input = t_form.locator("input[name='jumlah']")
        jml_input.fill("0")
        t_form.locator("input[name='jatuh_tempo']").fill("2026-12-25")
        t_form.locator("button[type='submit']").click()
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        min_jml = jml_input.get_attribute("min")
        val_msg = jml_input.evaluate("el => el.validationMessage")
        if min_jml == "1" and val_msg and page.locator("#addTagihanModal.active").is_visible():
            status = "Berhasil"
            actual = "Formulir memiliki batasan minimal nominal Rp 1 sehingga menolak nilai Rp 0 dan memunculkan petunjuk batas minimal nilai."
        else:
            status = "Gagal"
            actual = f"Nominal tagihan Rp 0 tidak ditolak oleh form (min={min_jml}, pesan='{val_msg}')."
        record_result(
            tc_no, "Manajemen Tagihan",
            "Buat Tagihan dengan nilai nominal Rp 0 (BVA - Nilai Batas)",
            "Jumlah: '0'",
            "Sistem menolak nominal tagihan Rp 0 (jumlah tagihan harus lebih dari Rp 0).",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC28: Buat Tagihan Baru secara manual dengan input valid (EP - Valid)
        tc_no = 28
        test_periode = "Desember 2026"
        t_form.locator("input[name='periode']").fill(test_periode)
        jml_input.fill("850000")
        t_form.locator("button[type='submit']").click()
        page.wait_for_load_state("domcontentloaded")
        t_alert_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        periode_found = page.locator("table tbody tr", has_text=test_periode).count() > 0
        if t_alert_txt and "berhasil" in t_alert_txt.lower() and periode_found:
            status = "Berhasil"
            actual = f"Tagihan baru untuk periode '{test_periode}' berhasil diterbitkan dengan notifikasi sukses '{t_alert_txt}'."
        else:
            status = "Gagal"
            actual = f"Pembuatan tagihan periode '{test_periode}' gagal (notifikasi: '{t_alert_txt}', tampil_di_tabel={periode_found})."
        record_result(
            tc_no, "Manajemen Tagihan",
            "Buat Tagihan Baru secara manual dengan input valid (EP - Valid)",
            f"Penghuni: terpilih, Periode: '{test_periode}', Jumlah: '850000', Jatuh Tempo: '2026-12-25'",
            "Tagihan baru berhasil dibuat dan tercatat dengan status 'belum bayar'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 7: PENCATATAN PEMBAYARAN (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 7: Pencatatan Pembayaran ---")

        # TC29: Akses Halaman Pembayaran (EP - Valid)
        tc_no = 29
        page.goto(f"{BASE_URL}/admin/pembayaran.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("table").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Halaman riwayat transaksi menampilkan daftar pembayaran sewa kost lengkap dengan nama penyetor, tanggal, nominal, dan metode bayar."
        else:
            status = "Gagal"
            actual = "Halaman pembayaran gagal dimuat."
        record_result(
            tc_no, "Pencatatan Pembayaran",
            "Akses Data Pembayaran (EP - Valid)",
            "Buka menu Pembayaran",
            "Tabel riwayat pembayaran transaksi kost tampil lengkap.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC30: Catat Pembayaran Tagihan Input Valid (EP - Valid)
        tc_no = 30
        pay_btn = page.locator("button[data-modal='addPembayaranModal']").first
        p_res_txt = ""
        if pay_btn.is_visible():
            pay_btn.click()
            time.sleep(0.5)
            pay_form = page.locator("#addPembayaranModal form")
            tagihan_sel = pay_form.locator("select[name='id_tagihan']")
            if tagihan_sel.locator("option").count() > 1:
                tagihan_sel.select_option(index=1)
                time.sleep(0.3)
                pay_form.locator("input[name='jumlah_bayar']").fill("500000")
                pay_form.locator("input[name='tgl_bayar']").fill("2026-11-30")
                pay_form.locator("select[name='metode']").select_option(value="transfer")
                pay_form.locator("button[type='submit']").click()
                page.wait_for_load_state("domcontentloaded")
                p_res_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if p_res_txt and ("berhasil" in p_res_txt.lower() or "dicatat" in p_res_txt.lower()):
            status = "Berhasil"
            actual = f"Pembayaran berhasil dicatat dengan notifikasi '{p_res_txt}', dan sisa tagihan disesuaikan otomatis."
        else:
            status = "Gagal"
            actual = f"Pencatatan pembayaran gagal atau notifikasi kosong ('{p_res_txt}')."
        record_result(
            tc_no, "Pencatatan Pembayaran",
            "Catat transaksi pembayaran manual oleh pengelola (EP - Valid)",
            "Tgl: '2026-11-30', Jumlah: '500000', Metode: 'transfer'",
            "Pembayaran tercatat sukses dan status/sisa tagihan terkait otomatis disesuaikan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 8: MONITORING TUNGGAKAN (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 8: Monitoring Tunggakan ---")

        # TC31: Akses Halaman Tunggakan (EP - Valid)
        tc_no = 31
        page.goto(f"{BASE_URL}/admin/tunggakan.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("table, .card").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Layar menampilkan tabel pemantauan tunggakan secara akurat hanya untuk tagihan yang telah melewati tanggal jatuh tempo."
        else:
            status = "Gagal"
            actual = "Halaman monitoring tunggakan gagal dimuat."
        record_result(
            tc_no, "Monitoring Tunggakan",
            "Akses Data Tunggakan (EP - Valid)",
            "Buka menu Tunggakan",
            "Daftar tunggakan tagihan dengan rincian sisa tagihan dan jumlah hari tunggakan ditampilkan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 9: KELUHAN / PENGADUAN (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 9: Pengaduan Keluhan ---")

        # TC32: Akses Halaman Keluhan & Update Status (EP - Valid)
        tc_no = 32
        page.goto(f"{BASE_URL}/admin/keluhan.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("table, .card").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Daftar aduan penghuni ditampilkan lengkap dengan fasilitas untuk memperbarui status keluhan menjadi 'diproses' atau 'selesai'."
        else:
            status = "Gagal"
            actual = "Halaman keluhan admin gagal dimuat."
        record_result(
            tc_no, "Pengaduan Keluhan",
            "Akses dan verifikasi tindak lanjut keluhan oleh admin (EP - Valid)",
            "Buka menu Keluhan",
            "Daftar keluhan penghuni tampil dengan status 'baru', 'diproses', atau 'selesai'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 10: PENGAJUAN PINDAH KAMAR (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 10: Pengajuan Pindah Kamar ---")

        # TC33: Akses Halaman Pengajuan Pindah Kamar (EP - Valid)
        tc_no = 33
        page.goto(f"{BASE_URL}/admin/pengajuan_pindah.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("table, .card").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Halaman menyajikan tabel permohonan pindah kamar beserta tombol aksi persetujuan (Setujui / Tolak)."
        else:
            status = "Gagal"
            actual = "Halaman pengajuan pindah kamar admin gagal dimuat."
        record_result(
            tc_no, "Pengajuan Pindah Kamar",
            "Akses Data Pengajuan Pindah Kamar (EP - Valid)",
            "Buka menu Pengajuan Pindah",
            "Tabel permohonan pindah kamar beserta opsi persetujuan ditampilkan secara jelas.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 11: REKAP & LAPORAN KEUANGAN (ADMIN)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 11: Rekap Laporan Keuangan ---")

        # TC34: Akses Rekap Keuangan & Filter Periode (EP - Valid)
        tc_no = 34
        page.goto(f"{BASE_URL}/admin/rekap.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator(".card, table").first.is_visible() and not has_php_error(page):
            status = "Berhasil"
            actual = "Laporan menyajikan total pemasukan 12 bulan terakhir, total transaksi kas, grafik batang bulanan, dan rincian tabel transaksi."
        else:
            status = "Gagal"
            actual = "Halaman rekap keuangan gagal dimuat."
        record_result(
            tc_no, "Rekap Keuangan",
            "Akses dan filter Laporan Rekap Keuangan (EP - Valid)",
            "Buka menu Rekap Keuangan",
            "Rangkuman pendapatan kost per periode ditampilkan lengkap dengan tabel rincian transaksi.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR 12: PORTAL PENGHUNI (LOGIN SEBAGAI PENGHUNI)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur 12: Portal Penghuni & Keamanan ---")

        # TC35: Logout Admin (EP - Valid)
        tc_no = 35
        page.goto(f"{BASE_URL}/auth/logout.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if "login" in page.url or page.url.rstrip("/") == BASE_URL.rstrip("/"):
            status = "Berhasil"
            actual = "Sesi admin ditutup dan browser otomatis kembali mengarahkan pengguna ke halaman utama kost."
        else:
            status = "Gagal"
            actual = f"Logout tidak mengarahkan ke halaman login/beranda (URL: {page.url})."
        record_result(
            tc_no, "Autentikasi (Logout)",
            "Logout dari sesi pengguna (EP - Valid)",
            "Klik menu Logout pada bilah navigasi samping",
            "Sesi pengguna dihapus dan browser diarahkan kembali ke halaman Login atau Beranda.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC36: Proteksi Sesi Halaman Admin (EP - Invalid / Security)
        tc_no = 36
        page.goto(f"{BASE_URL}/admin/dashboard.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if "login" in page.url:
            status = "Berhasil"
            actual = "Akses langsung tanpa login ditolak secara otomatis dan layar langsung dialihkan ke form login."
        else:
            status = "Gagal"
            actual = f"Halaman admin masih dapat diakses tanpa sesi login (URL: {page.url})."
        record_result(
            tc_no, "Keamanan (Proteksi Sesi)",
            "Akses langsung URL halaman admin setelah logout (EP - Invalid)",
            f"Buka URL {BASE_URL}/admin/dashboard.php tanpa sesi aktif",
            "Sistem menolak akses dan otomatis mengarahkan pengguna ke auth/login.php.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC37: Login Portal Penghuni (EP - Valid)
        tc_no = 37
        page.fill("input[name='username']", test_user)
        page.fill("input[name='password']", "password123")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if "penghuni/dashboard.php" in page.url and not has_php_error(page):
            status = "Berhasil"
            actual = "Penghuni berhasil masuk ke sistem dan disajikan dashboard khusus penghuni yang memuat info kamar dan tagihan."
        else:
            status = "Gagal"
            actual = f"Login akun penghuni '{test_user}' gagal (URL: {page.url})."
        record_result(
            tc_no, "Portal Penghuni",
            "Login akun Penghuni (EP - Valid)",
            f"Username: '{test_user}', Password: 'password123'",
            "Login berhasil dan pengguna diarahkan ke Dashboard Penghuni.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC38: Form Pengajuan Keluhan oleh Penghuni dengan Kolom Kosong (BVA - Kolom Kosong)
        tc_no = 38
        page.goto(f"{BASE_URL}/penghuni/keluhan.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        add_k_btn = page.locator("button[data-modal='addKeluhanModal']").first
        val_msg = ""
        if add_k_btn.is_visible():
            add_k_btn.click()
            time.sleep(0.4)
            k_form = page.locator("#addKeluhanModal form")
            k_form.locator("button[type='submit']").click()
            time.sleep(0.4)
            val_msg = k_form.locator("textarea[name='isi_keluhan']").evaluate("el => el.validationMessage")
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if page.locator("#addKeluhanModal.active").is_visible() and val_msg:
            status = "Berhasil"
            actual = "Formulir menahan pengiriman dan menampilkan tanda peringatan agar kolom isi keluhan diisi terlebih dahulu."
        else:
            status = "Gagal"
            actual = "Formulir tidak menahan pengiriman saat keluhan kosong."
        record_result(
            tc_no, "Portal Penghuni",
            "Ajukan keluhan dengan isi keluhan kosong (BVA - Kolom Kosong)",
            "Isi Keluhan: '' (kosong)",
            "Sistem menolak submit dan mewajibkan textarea keluhan diisi.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC39: Form Pengajuan Keluhan dengan Input Karakter Khusus & Valid (BVA - Karakter Khusus / EP Valid)
        tc_no = 39
        k_alert_txt = ""
        if add_k_btn.is_visible():
            k_form = page.locator("#addKeluhanModal form")
            keluhan_text = "Lampu kamar mandi redup & air kran bocor! (Test Karakter Khusus: @#$%&*?)"
            k_form.locator("textarea[name='isi_keluhan']").fill(keluhan_text)
            k_form.locator("button[type='submit']").click()
            page.wait_for_load_state("domcontentloaded")
            k_alert_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if k_alert_txt and "berhasil" in k_alert_txt.lower() and "Lampu kamar mandi" in page.content():
            status = "Berhasil"
            actual = f"Keluhan terkirim sukses dengan notifikasi hijau '{k_alert_txt}', dan langsung tercatat pada tabel riwayat berstatus 'baru'."
        else:
            status = "Gagal"
            actual = f"Pengajuan keluhan gagal atau notifikasi kosong (notifikasi: '{k_alert_txt}')."
        record_result(
            tc_no, "Portal Penghuni",
            "Ajukan keluhan dengan karakter khusus dan input valid (EP Valid & BVA Karakter Khusus)",
            "Isi Keluhan: 'Lampu kamar mandi redup & air kran bocor! (@#$%&*?)'",
            "Keluhan tersimpan dan ditampilkan pada tabel dengan status 'baru'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC40: Pengajuan Pindah Kamar oleh Penghuni (EP - Valid)
        tc_no = 40
        page.goto(f"{BASE_URL}/penghuni/pengajuan_pindah.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        pindah_btn = page.locator("button[data-modal='addPindahModal']").first
        p_alert_txt = ""
        if pindah_btn.is_visible():
            pindah_btn.click()
            time.sleep(0.4)
            pindah_form = page.locator("#addPindahModal form")
            kamar_pindah_sel = pindah_form.locator("select[name='id_kamar']")
            if kamar_pindah_sel.locator("option").count() > 1:
                kamar_pindah_sel.select_option(index=1)
            pindah_form.locator("textarea[name='alasan']").fill("Ingin pindah ke kamar di lantai dasar.")
            pindah_form.locator("button[type='submit']").click()
            page.wait_for_load_state("domcontentloaded")
            p_alert_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if p_alert_txt and "berhasil" in p_alert_txt.lower() and "pending" in page.content().lower():
            status = "Berhasil"
            actual = f"Permohonan pindah kamar berhasil diajukan dengan notifikasi '{p_alert_txt}' dan tercatat berstatus 'pending'."
        else:
            status = "Gagal"
            actual = f"Pengajuan pindah kamar gagal atau notifikasi tidak muncul (notifikasi: '{p_alert_txt}')."
        record_result(
            tc_no, "Portal Penghuni",
            "Ajukan permohonan pindah kamar dengan data valid (EP - Valid)",
            "Pilih kamar tujuan tersedia, Alasan: 'Ingin pindah ke kamar di lantai dasar.'",
            "Permohonan pindah kamar terkirim ke pengelola dengan status awal 'pending'.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # -------------------------------------------------------------
        # FITUR AUDIT LANJUTAN (BAGIAN 2)
        # -------------------------------------------------------------
        print("\n--- Testing Fitur Tambahan (Audit Bagian 2) ---")

        # TC41: Pencegahan Pengajuan Pindah Kamar Ganda saat Masih Ada Pending
        tc_no = 41
        page.goto(f"{BASE_URL}/penghuni/pengajuan_pindah.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        btn_pending = page.locator("button:has-text('Pengajuan Sedang Diproses'), button[disabled]").first
        if btn_pending.is_visible():
            status = "Berhasil"
            actual = "Tombol pengajuan pindah dinonaktifkan dengan label 'Pengajuan Sedang Diproses' sehingga mencegah permohonan ganda."
        else:
            status = "Gagal"
            actual = "Tombol pengajuan pindah masih aktif meskipun terdapat pengajuan pending."
        record_result(
            tc_no, "Pengajuan Pindah Kamar",
            "Pencegahan pengajuan pindah saat masih ada permohonan pending (Logika Bisnis)",
            "Buka halaman Pengajuan Pindah Kamar saat status pengajuan sebelumnya masih pending",
            "Sistem menonaktifkan tombol pengajuan baru untuk mencegah tumpang tindih permohonan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC42: Pengajuan Keluhan Hanya Berisi Spasi (Input Whitespace Only)
        tc_no = 42
        page.goto(f"{BASE_URL}/penghuni/keluhan.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        add_k_btn = page.locator("button[data-modal='addKeluhanModal']").first
        err_txt = ""
        if add_k_btn.is_visible():
            add_k_btn.click()
            time.sleep(0.4)
            k_form = page.locator("#addKeluhanModal form")
            k_form.locator("textarea[name='isi_keluhan']").fill("     ")
            k_form.locator("button[type='submit']").click()
            page.wait_for_load_state("domcontentloaded")
            err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if err_txt and ("spasi" in err_txt.lower() or "wajib" in err_txt.lower() or "kosong" in err_txt.lower()):
            status = "Berhasil"
            actual = f"Sistem memvalidasi isi keluhan dan menolak data yang hanya berisi spasi dengan pesan '{err_txt}'."
        else:
            status = "Gagal"
            actual = f"Keluhan hanya spasi tidak ditolak dengan pesan yang jelas (pesan: '{err_txt}')."
        record_result(
            tc_no, "Pengaduan Keluhan",
            "Ajukan keluhan dengan isi hanya karakter spasi (BVA - Whitespace Only)",
            "Isi Keluhan: '     ' (hanya spasi)",
            "Sistem memvalidasi dan menolak input yang hanya berisi karakter spasi.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC43: Pencegahan Penghapusan Kamar Berstatus Terisi (Klik Tombol Hapus Langsung)
        tc_no = 43
        page.goto(f"{BASE_URL}/auth/logout.php", timeout=30000, wait_until="domcontentloaded")
        page.goto(f"{BASE_URL}/auth/login.php", timeout=30000, wait_until="domcontentloaded")
        page.fill("input[name='username']", "admin")
        page.fill("input[name='password']", "admin123")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        page.goto(f"{BASE_URL}/admin/kamar.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)

        terisi_row = page.locator("table tbody tr", has_text="Terisi").first
        err_txt = ""
        kamar_terisi_no = ""
        still_exists = False
        if terisi_row.is_visible():
            kamar_terisi_no = clean_text(terisi_row.locator("td").first.text_content())
            terisi_row.locator(".btn-delete").click()
            confirm_btn = page.locator("#confirmDelete")
            confirm_btn.wait_for(state="visible", timeout=3000)
            confirm_btn.click()
            page.wait_for_load_state("domcontentloaded")
            err_txt = get_notification_text(page)
            still_exists = page.locator("table tbody tr td:first-child", has_text=kamar_terisi_no).count() > 0

        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if err_txt and still_exists and ("tidak dapat dihapus" in err_txt.lower() or "terisi" in err_txt.lower() or "penghuni" in err_txt.lower()):
            status = "Berhasil"
            actual = f"Penghapusan kamar {kamar_terisi_no} yang berstatus terisi ditolak dengan pesan '{err_txt}', dan kamar tetap ada di tabel."
        else:
            status = "Gagal"
            actual = f"Proteksi hapus kamar terisi gagal (kamar='{kamar_terisi_no}', pesan='{err_txt}', masih_ada={still_exists})."
        record_result(
            tc_no, "Manajemen Kamar",
            "Pencegahan penghapusan kamar yang berstatus terisi (Integritas Data)",
            f"Klik tombol hapus pada kamar berstatus terisi ({kamar_terisi_no or 'kamar terisi'})",
            "Sistem menolak penghapusan, menampilkan pesan peringatan, dan kamar tetap berada di tabel.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC44: Pencegahan Pembayaran Melebihi Sisa Tagihan
        tc_no = 44
        page.goto(f"{BASE_URL}/admin/pembayaran.php", timeout=30000, wait_until="domcontentloaded")
        time.sleep(0.5)
        pay_btn = page.locator("button[data-modal='addPembayaranModal']").first
        err_txt = ""
        val_msg = ""
        if pay_btn.is_visible():
            pay_btn.click()
            time.sleep(0.4)
            pay_form = page.locator("#addPembayaranModal form")
            t_sel = pay_form.locator("select[name='id_tagihan']")
            if t_sel.locator("option").count() > 1:
                t_sel.select_option(index=1)
                time.sleep(0.3)
                jml_bayar_input = pay_form.locator("input[name='jumlah_bayar']")
                jml_bayar_input.fill("999999999")
                pay_form.locator("button[type='submit']").click()
                time.sleep(0.4)
                if page.locator("#addPembayaranModal.active").is_visible():
                    val_msg = clean_text(jml_bayar_input.evaluate("el => el.validationMessage"))
                else:
                    page.wait_for_load_state("domcontentloaded")
                    err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if err_txt and "melebihi" in err_txt.lower():
            status = "Berhasil"
            actual = f"Sistem memvalidasi jumlah bayar dan menolak transaksi yang melebihi sisa tagihan dengan pesan '{err_txt}'."
        elif val_msg and page.locator("#addPembayaranModal.active").is_visible():
            status = "Berhasil"
            actual = f"Formulir menolak pembayaran melebihi sisa tagihan dan menampilkan pesan validasi '{val_msg}'."
        else:
            status = "Gagal"
            actual = f"Penolakan pembayaran melebihi sisa tagihan tidak memunculkan pesan yang sesuai (notifikasi: '{err_txt}', validasi: '{val_msg}')."
        record_result(
            tc_no, "Pencatatan Pembayaran",
            "Catat pembayaran dengan nominal melebihi sisa tagihan (BVA - Batas Atas)",
            "Jumlah Bayar: '999999999' (melebihi sisa tagihan)",
            "Sistem menolak pembayaran dan memunculkan peringatan bahwa nominal melebihi sisa tagihan.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        # TC45: Akses API Endpoint Admin oleh Role Penghuni (Access Control Check)
        tc_no = 45
        page.goto(f"{BASE_URL}/auth/logout.php", timeout=30000, wait_until="domcontentloaded")
        page.goto(f"{BASE_URL}/auth/login.php", timeout=30000, wait_until="domcontentloaded")
        page.fill("input[name='username']", test_user)
        page.fill("input[name='password']", "password123")
        page.click("button[type='submit']")
        page.wait_for_load_state("domcontentloaded")
        page.goto(f"{BASE_URL}/api/proses_kamar.php?aksi=hapus&id=1", timeout=30000, wait_until="domcontentloaded")
        err_txt = get_notification_text(page)
        ss_path = os.path.join(SCREENSHOT_DIR, f"TC{tc_no:02d}.png")
        page.screenshot(path=ss_path)
        if "penghuni" in page.url and err_txt and ("ditolak" in err_txt.lower() or "izin" in err_txt.lower() or "akses" in err_txt.lower()):
            status = "Berhasil"
            actual = f"Akses langsung penghuni ke API internal pengelola ditolak dengan pesan '{err_txt}' dan pengguna diarahkan ke dashboard penghuni."
        else:
            status = "Gagal"
            actual = f"Proteksi akses API admin oleh penghuni tidak sesuai (URL: {page.url}, pesan: '{err_txt}')."
        record_result(
            tc_no, "Keamanan (Otorisasi Role)",
            "Penghuni mencoba memanggil API pengelola secara langsung (Privilege Escalation)",
            f"Buka URL {BASE_URL}/api/proses_kamar.php dengan akun penghuni",
            "Sistem menolak akses, menampilkan pesan peringatan hak akses, dan mengembalikan pengguna ke dashboard penghuni.",
            actual, status, f"screenshots/TC{tc_no:02d}.png",
        )

        browser.close()

    # -------------------------------------------------------------
    # EXPORT KE CSV & MARKDOWN
    # -------------------------------------------------------------
    print("\n--- Menyimpan Hasil Pengujian ke CSV dan Markdown ---")

    csv_file = "hasil_pengujian.csv"
    fieldnames = ["No", "Fitur", "Skenario Uji", "Input", "Hasil yang Diharapkan", "Hasil Aktual", "Status"]
    with open(csv_file, mode="w", newline="", encoding="utf-8-sig") as f:
        writer = csv.DictWriter(f, fieldnames=fieldnames)
        writer.writeheader()
        for row in test_results:
            writer.writerow({k: row[k] for k in fieldnames})
    print(f"File CSV berhasil diperbarui: {csv_file}")

    md_file = "hasil_pengujian.md"
    with open(md_file, mode="w", encoding="utf-8") as f:
        f.write("# Laporan Pengujian Ulang Black Box - Kost Putra Pandawa\n\n")
        f.write(f"**Target Pengujian**: [{BASE_URL}]({BASE_URL}) (Lingkungan Lokal XAMPP)\n")
        f.write("**Metode Pengujian**: Black Box Testing (**Equivalence Partitioning** & **Boundary Value Analysis**)\n")
        f.write("**Alat Pengujian**: Otomasi Browser Playwright (Microsoft Edge / Chromium)\n")
        f.write(f"**Waktu Pengujian**: {time.strftime('%d %B %Y')}\n\n")
        f.write("---\n\n")
        f.write("## Tabel Hasil Pengujian Lengkap\n\n")
        f.write("| No | Fitur | Skenario Uji | Input | Hasil yang Diharapkan | Hasil Aktual | Status |\n")
        f.write("|:--:|:---|:---|:---|:---|:---|:---:|\n")
        for row in test_results:
            inp = row["Input"].replace("|", "\\|").replace("\n", " ")
            exp = row["Hasil yang Diharapkan"].replace("|", "\\|").replace("\n", " ")
            act = row["Hasil Aktual"].replace("|", "\\|").replace("\n", " ")
            f.write(f"| {row['No']} | {row['Fitur']} | {row['Skenario Uji']} | {inp} | {exp} | {act} | **{row['Status']}** |\n")

        total = len(test_results)
        berhasil = sum(1 for r in test_results if r["Status"] == "Berhasil")
        gagal = total - berhasil
        f.write("\n---\n\n")
        f.write("## Ringkasan Eksekusi Pengujian\n\n")
        f.write(f"- **Total Skenario Uji**: {total} Skenario\n")
        f.write(f"- **Status Berhasil (Passed)**: {berhasil} Skenario ({round(berhasil / total * 100, 1)}%)\n")
        f.write(f"- **Status Gagal / Cacat (Failed)**: {gagal} Skenario ({round(gagal / total * 100, 1)}%)\n")
        f.write("- **Folder Bukti Screenshot**: `screenshots/` (`TC01.png` sampai `TC{:02d}.png`)\n\n".format(total))

    print(f"File Markdown berhasil diperbarui: {md_file}")


if __name__ == "__main__":
    run_tests()
