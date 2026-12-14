from __future__ import annotations

import base64
import html
import subprocess
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
LOGO_PATH = ROOT / "public" / "sneat" / "assets" / "img" / "favicon" / "logouin.png"
OUT_DIR = ROOT / "public" / "panduan"
TMP_HTML_DIR = ROOT / "tmp" / "panduan"
EDGE_PATH = Path(r"C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe")
CHROME_PATH = Path(r"C:\Program Files\Google\Chrome\Application\chrome.exe")


def logo_data_uri() -> str:
    raw = LOGO_PATH.read_bytes()
    b64 = base64.b64encode(raw).decode("ascii")
    return f"data:image/png;base64,{b64}"


BASE_CSS = """
@page {
  size: A4;
  margin: 18mm 16mm 18mm 16mm;
  @top-left {
    content: string(book-title);
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 8.5pt;
    color: #64748b;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 4px;
    margin-bottom: 6px;
  }
  @top-right {
    content: "SatuData · UIN Syahada Padangsidimpuan";
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 8.5pt;
    color: #64748b;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 4px;
    margin-bottom: 6px;
  }
  @bottom-left {
    content: "Panduan Operasional Pengguna · Edisi 2026";
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 8pt;
    color: #64748b;
    border-top: 1px solid #e2e8f0;
    padding-top: 4px;
  }
  @bottom-right {
    content: "Halaman " counter(page) " dari " counter(pages);
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 8pt;
    font-weight: 600;
    color: #334155;
    border-top: 1px solid #e2e8f0;
    padding-top: 4px;
  }
}

@page :first {
  margin: 0;
  @top-left { content: none; }
  @top-right { content: none; }
  @bottom-left { content: none; }
  @bottom-right { content: none; }
}

* {
  box-sizing: border-box;
}

body {
  margin: 0;
  padding: 0;
  font-family: 'Segoe UI', 'Helvetica Neue', Arial, sans-serif;
  font-size: 10.2pt;
  line-height: 1.58;
  color: #1e293b;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}

.book-header-title {
  string-set: book-title attr(data-title);
  height: 0;
  overflow: hidden;
  margin: 0;
}

/* ==================== COVER PAGE ==================== */
.cover {
  position: relative;
  width: 210mm;
  height: 297mm;
  padding: 20mm 18mm 18mm 24mm;
  color: #ffffff;
  background: linear-gradient(145deg, var(--c-dark) 0%, var(--c-main) 55%, var(--c-deep) 100%);
  page-break-after: always;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.cover-spine {
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 11mm;
  background: linear-gradient(180deg, var(--c-accent) 0%, var(--c-accent-dark) 100%);
}

.cover-spine::after {
  content: "";
  position: absolute;
  right: 0;
  top: 0;
  bottom: 0;
  width: 2px;
  background: rgba(255, 255, 255, 0.25);
}

.cover-orb-1 {
  position: absolute;
  right: -45mm;
  top: -35mm;
  width: 135mm;
  height: 135mm;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(255,255,255,0.14) 0%, rgba(255,255,255,0.02) 70%);
}

.cover-orb-2 {
  position: absolute;
  right: 12mm;
  bottom: 22mm;
  width: 90mm;
  height: 90mm;
  border-radius: 50%;
  border: 1.5px solid rgba(255, 255, 255, 0.14);
}

.cover-grid {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(rgba(255,255,255,0.10) 1px, transparent 1px);
  background-size: 8mm 8mm;
  opacity: 0.55;
}

.cover-top {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: center;
  gap: 14px;
}

.cover-logo-wrap {
  width: 58px;
  height: 58px;
  border-radius: 14px;
  background: rgba(255, 255, 255, 0.96);
  padding: 6px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.22);
}

.cover-logo-wrap img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.cover-univ {
  font-size: 9pt;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.92);
  line-height: 1.35;
}

.cover-univ small {
  display: block;
  font-weight: 500;
  letter-spacing: 0.04em;
  color: rgba(255, 255, 255, 0.72);
  font-size: 8pt;
  margin-top: 2px;
}

.cover-hero {
  position: relative;
  z-index: 2;
  margin-top: 10mm;
}

.cover-pill {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.14);
  border: 1px solid rgba(255, 255, 255, 0.30);
  color: var(--c-accent-light);
  font-size: 9pt;
  font-weight: 700;
  letter-spacing: 0.10em;
  text-transform: uppercase;
  margin-bottom: 16px;
}

.cover-title {
  font-size: 30pt;
  font-weight: 800;
  line-height: 1.13;
  margin: 0 0 12px 0;
  letter-spacing: -0.02em;
}

.cover-subtitle {
  font-size: 12.5pt;
  line-height: 1.5;
  color: rgba(255, 255, 255, 0.88);
  margin: 0 0 22px 0;
  max-width: 145mm;
}

.cover-divider {
  width: 56px;
  height: 4px;
  border-radius: 4px;
  background: var(--c-accent);
  margin-bottom: 20px;
}

.cover-highlights {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  max-width: 158mm;
}

.cover-hl-card {
  background: rgba(255, 255, 255, 0.10);
  border: 1px solid rgba(255, 255, 255, 0.18);
  border-radius: 10px;
  padding: 11px 13px;
}

.cover-hl-card strong {
  display: block;
  font-size: 9.5pt;
  color: var(--c-accent-light);
  margin-bottom: 2px;
}

.cover-hl-card span {
  font-size: 8.8pt;
  color: rgba(255, 255, 255, 0.85);
  line-height: 1.38;
  display: block;
}

.cover-footer {
  position: relative;
  z-index: 2;
  border-top: 1px solid rgba(255, 255, 255, 0.22);
  padding-top: 12px;
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  font-size: 8.8pt;
  color: rgba(255, 255, 255, 0.82);
}

.cover-footer strong {
  display: block;
  color: #ffffff;
  font-size: 10pt;
  margin-bottom: 2px;
}

.cover-edition {
  text-align: right;
  background: rgba(0, 0, 0, 0.22);
  padding: 7px 13px;
  border-radius: 8px;
  border: 1px solid rgba(255, 255, 255, 0.16);
}

/* ==================== CONTENT TYPOGRAPHY ==================== */
h1.chapter-title {
  font-size: 17pt;
  font-weight: 800;
  color: var(--c-dark);
  margin: 0 0 12px 0;
  padding-bottom: 8px;
  border-bottom: 2.5px solid var(--c-main);
  display: flex;
  align-items: center;
  gap: 10px;
  break-after: avoid;
}

.chapter-badge {
  display: inline-block;
  background: var(--c-main);
  color: #ffffff;
  font-size: 8.5pt;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 4px 10px;
  border-radius: 6px;
}

h2 {
  font-size: 12.5pt;
  font-weight: 700;
  color: var(--c-main);
  margin: 18px 0 8px 0;
  break-after: avoid;
}

h3 {
  font-size: 10.8pt;
  font-weight: 700;
  color: #0f172a;
  margin: 13px 0 6px 0;
  break-after: avoid;
}

p {
  margin: 0 0 9px 0;
}

ul, ol {
  margin: 0 0 10px 0;
  padding-left: 18px;
}

li {
  margin-bottom: 4px;
}

.page-break {
  page-break-before: always;
}

/* ==================== TOC & SUMMARY CARDS ==================== */
.toc-box {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-left: 4px solid var(--c-main);
  border-radius: 10px;
  padding: 14px 16px;
  margin-bottom: 16px;
  break-inside: avoid;
}

.toc-title {
  font-size: 11.5pt;
  font-weight: 800;
  color: var(--c-dark);
  margin: 0 0 10px 0;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.toc-list {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 7px 16px;
}

.toc-item {
  display: flex;
  align-items: baseline;
  gap: 8px;
  font-size: 9.5pt;
  padding: 5px 8px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 6px;
}

.toc-num {
  font-weight: 800;
  color: var(--c-main);
  min-width: 24px;
}

/* ==================== CALLOUTS & CARDS ==================== */
.callout {
  border-radius: 9px;
  padding: 11px 14px;
  margin: 11px 0;
  border: 1px solid;
  break-inside: avoid;
}

.callout-title {
  font-weight: 700;
  font-size: 9.8pt;
  margin-bottom: 4px;
  display: block;
}

.callout-info {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #1e3a8a;
}

.callout-tip {
  background: #ecfdf5;
  border-color: #a7f3d0;
  color: #065f46;
}

.callout-warn {
  background: #fffbeb;
  border-color: #fde68a;
  color: #92400e;
}

.callout-danger {
  background: #fef2f2;
  border-color: #fecaca;
  color: #991b1b;
}

.hero-intro {
  background: linear-gradient(135deg, var(--c-soft) 0%, #ffffff 100%);
  border: 1px solid var(--c-border);
  border-radius: 10px;
  padding: 14px 16px;
  margin: 10px 0 14px 0;
  break-inside: avoid;
}

.grid-2 {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  margin: 10px 0;
}

.grid-3 {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap: 9px;
  margin: 10px 0;
}

.mini-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-top: 3px solid var(--c-main);
  border-radius: 8px;
  padding: 10px 12px;
  break-inside: avoid;
}

.mini-card strong {
  display: block;
  color: var(--c-dark);
  font-size: 9.8pt;
  margin-bottom: 4px;
}

.mini-card p, .mini-card small {
  margin: 0;
  font-size: 9pt;
  color: #475569;
  line-height: 1.45;
}

/* ==================== STEPS ==================== */
.step-card {
  border: 1px solid #e2e8f0;
  border-radius: 9px;
  padding: 11px 13px;
  margin: 9px 0;
  background: #ffffff;
  break-inside: avoid;
}

.step-head {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 6px;
}

.step-num {
  width: 24px;
  height: 24px;
  border-radius: 50%;
  background: var(--c-main);
  color: #ffffff;
  font-weight: 800;
  font-size: 9pt;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.step-title {
  font-weight: 700;
  font-size: 10.4pt;
  color: #0f172a;
}

.menu-path {
  display: inline-block;
  font-size: 8.4pt;
  font-weight: 600;
  color: var(--c-main);
  background: var(--c-soft);
  border: 1px solid var(--c-border);
  padding: 1px 7px;
  border-radius: 5px;
  margin-left: auto;
}

/* ==================== TABLES ==================== */
table {
  width: 100%;
  border-collapse: collapse;
  margin: 9px 0 12px 0;
  font-size: 9.1pt;
}

thead th {
  background: var(--c-dark);
  color: #ffffff;
  text-align: left;
  padding: 7px 9px;
  font-weight: 700;
  border: 1px solid var(--c-dark);
}

tbody td {
  padding: 6.5px 9px;
  border: 1px solid #cbd5e1;
  vertical-align: top;
}

tbody tr:nth-child(even) {
  background: #f8fafc;
}

tr {
  break-inside: avoid;
}

.badge {
  display: inline-block;
  padding: 2px 7px;
  border-radius: 999px;
  font-size: 8pt;
  font-weight: 700;
}

.b-yes { background: #dcfce7; color: #166534; }
.b-no { background: #fee2e2; color: #991b1b; }
.b-part { background: #fef3c7; color: #92400e; }
.b-info { background: #dbeafe; color: #1e40af; }
.b-gray { background: #e2e8f0; color: #334155; }

/* ==================== MOCKUP UI ==================== */
.ui-mock {
  border: 1.5px solid #94a3b8;
  border-radius: 9px;
  overflow: hidden;
  margin: 10px 0 13px 0;
  background: #ffffff;
  break-inside: avoid;
}

.ui-mock-bar {
  background: #f1f5f9;
  border-bottom: 1px solid #cbd5e1;
  padding: 6px 11px;
  font-size: 8.6pt;
  font-weight: 700;
  color: #334155;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.ui-mock-body {
  padding: 10px 12px;
  font-size: 8.8pt;
}

.ui-input {
  border: 1px solid #94a3b8;
  border-radius: 4px;
  padding: 4px 7px;
  background: #ffffff;
  color: #0f172a;
  font-size: 8.5pt;
  display: block;
  width: 100%;
}

.ui-output {
  background: #f8fafc;
  border: 1px dashed #64748b;
  border-radius: 4px;
  padding: 4px 7px;
  font-weight: 700;
  color: var(--c-main);
  font-size: 8.5pt;
}

.ui-btn {
  display: inline-block;
  padding: 3px 8px;
  border-radius: 4px;
  font-size: 8pt;
  font-weight: 600;
  border: 1px solid var(--c-main);
  color: var(--c-main);
  background: #ffffff;
}

.ui-btn-solid {
  background: var(--c-main);
  color: #ffffff;
}

.ui-btn-danger {
  border-color: #dc2626;
  color: #dc2626;
}

.diagram-box {
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  padding: 12px;
  margin: 10px 0 14px 0;
  text-align: center;
  break-inside: avoid;
}

.diagram-caption {
  font-size: 8.5pt;
  color: #475569;
  margin-top: 6px;
  font-style: italic;
}

code {
  font-family: Consolas, monospace;
  font-size: 8.8pt;
  background: #f1f5f9;
  padding: 1px 4px;
  border-radius: 4px;
  color: #0f172a;
}
"""


def wrap_doc(theme_vars: dict[str, str], book_title: str, body_html: str) -> str:
    vars_css = ":root {\n" + "\n".join(f"  {k}: {v};" for k, v in theme_vars.items()) + "\n}"
    return f"""<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>{html.escape(book_title)}</title>
  <style>
{vars_css}
{BASE_CSS}
  </style>
</head>
<body>
  <div class="book-header-title" data-title="{html.escape(book_title)}"></div>
{body_html}
</body>
</html>
"""


def cover_html(
    logo_uri: str,
    role_badge: str,
    title: str,
    subtitle: str,
    highlights: list[tuple[str, str]],
    target_audience: str,
) -> str:
    hl_cards = "\n".join(
        f"""        <div class="cover-hl-card">
          <strong>{html.escape(h_title)}</strong>
          <span>{html.escape(h_desc)}</span>
        </div>"""
        for h_title, h_desc in highlights
    )
    return f"""  <section class="cover">
    <div class="cover-spine"></div>
    <div class="cover-grid"></div>
    <div class="cover-orb-1"></div>
    <div class="cover-orb-2"></div>

    <div class="cover-top">
      <div class="cover-logo-wrap">
        <img src="{logo_uri}" alt="Logo UIN Syahada Padangsidimpuan">
      </div>
      <div class="cover-univ">
        Universitas Islam Negeri Syekh Ali Hasan Ahmad Addary
        <small>Padangsidimpuan · Sistem Pelaporan Kinerja Unit (SatuData)</small>
      </div>
    </div>

    <div class="cover-hero">
      <div class="cover-pill">{html.escape(role_badge)}</div>
      <h1 class="cover-title">{title}</h1>
      <p class="cover-subtitle">{html.escape(subtitle)}</p>
      <div class="cover-divider"></div>
      <div class="cover-highlights">
{hl_cards}
      </div>
    </div>

    <div class="cover-footer">
      <div>
        <strong>Sasaran Pengguna</strong>
        {html.escape(target_audience)}
      </div>
      <div class="cover-edition">
        <strong>EDISI 2026</strong>
        Panduan Resmi SatuData
      </div>
    </div>
  </section>"""


COMMON_FORMS_CHAPTER = """
  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 3</span> Penjelasan Lengkap Bentuk Formulir &amp; Kolom Pengisian</h1>

  <p>Di dalam SatuData, setiap indikator kinerja memiliki struktur formulir yang dirancang agar data unit seragam, mudah diisi, dan dapat direkap otomatis lintas periode. Memahami <strong>bentuk formulir</strong> dan <strong>tipe kolom</strong> di bawah ini akan mencegah kesalahan pengisian dan penolakan saat pengajuan.</p>

  <h2>3.1 Tiga Bentuk Formulir Indikator</h2>

  <div class="ui-mock">
    <div class="ui-mock-bar">
      <span>1. Formulir Tunggal (SINGLE)</span>
      <span class="badge b-info">1 Baris Tetap</span>
    </div>
    <div class="ui-mock-body">
      <p>Digunakan untuk indikator yang hanya memiliki <strong>satu nilai utama</strong> (tanpa daftar sub-butir). Baris sudah disediakan otomatis sesuai nama indikator; Anda tidak perlu menambah atau menghapus baris.</p>
      <table>
        <thead><tr><th>Butir / uraian</th><th>Jumlah * <small>(orang)</small></th><th>Detail <small>(Opsional)</small></th></tr></thead>
        <tbody>
          <tr>
            <td>Jumlah Total Mahasiswa Aktif S1</td>
            <td><span class="ui-input">6574</span></td>
            <td><span class="ui-btn">Detail</span></td>
          </tr>
        </tbody>
      </table>
      <small><strong>Aturan penting:</strong> Isi nilai pada kolom yang bertanda bintang (<code>*</code>). Jika tidak ada realisasi numerik, isi angka <code>0</code> (bukan dikosongkan).</small>
    </div>
  </div>

  <div class="ui-mock">
    <div class="ui-mock-bar">
      <span>2. Formulir Tabel Tetap (FIXED)</span>
      <span class="badge b-info">Daftar Butir Baku</span>
    </div>
    <div class="ui-mock-body">
      <p>Digunakan ketika daftar butir/item sudah ditetapkan oleh Admin (misalnya daftar Program Studi, kategori SDM, jenis kendaraan, atau status akreditasi). Urutan dan nama butir <strong>tidak dapat diubah atau dihapus oleh Unit</strong>; Anda cukup mengisi kolom nilai di sebelah setiap butir.</p>
      <table>
        <thead><tr><th>Butir / uraian</th><th>Lokal *</th><th>Regional *</th><th>Nasional *</th><th>Internasional *</th><th>Jumlah *</th><th>Detail</th></tr></thead>
        <tbody>
          <tr>
            <td>Pendidikan Agama Islam</td>
            <td><span class="ui-input">1</span></td>
            <td><span class="ui-input">0</span></td>
            <td><span class="ui-input">2</span></td>
            <td><span class="ui-input">0</span></td>
            <td><span class="ui-output">3 (otomatis)</span></td>
            <td><span class="ui-btn">Detail (3)</span></td>
          </tr>
          <tr>
            <td>Pendidikan Bahasa Arab</td>
            <td><span class="ui-input">0</span></td>
            <td><span class="ui-input">0</span></td>
            <td><span class="ui-input">4</span></td>
            <td><span class="ui-input">0</span></td>
            <td><span class="ui-output">4 (otomatis)</span></td>
            <td><span class="ui-btn">Detail (4)</span></td>
          </tr>
        </tbody>
      </table>
      <small><strong>Catatan khusus:</strong> Pada formulir bertipe teks seperti <em>Akreditasi Prodi</em>, kolom yang tidak wajib (tanpa tanda <code>*</code>) boleh dibiarkan kosong jika prodi belum memiliki status.</small>
    </div>
  </div>

  <div class="ui-mock">
    <div class="ui-mock-bar">
      <span>3. Formulir Tabel Dinamis (DYNAMIC)</span>
      <span class="badge b-part">Baris Fleksibel</span>
    </div>
    <div class="ui-mock-body">
      <p>Digunakan untuk data yang jumlah barisnya berubah-ubah setiap periode, seperti <strong>daftar kerja sama (MoU/MoA)</strong>, <strong>pengabdian masyarakat</strong>, <strong>mahasiswa asing</strong>, atau <strong>unggah dokumen IAPT</strong>.</p>
      <p style="margin-bottom:6px;"><label><input type="checkbox"> <em>Tidak ada kegiatan (hapus baris kosong dan isi alasannya)</em></label></p>
      <table>
        <thead><tr><th style="width:36px">No.</th><th>Uraian / Nama Mitra *</th><th>Jumlah *</th><th>Aksi</th></tr></thead>
        <tbody>
          <tr>
            <td>1</td>
            <td><span class="ui-input">MoA Ma'had Al-Jami'ah dengan IAIN Langsa</span></td>
            <td><span class="ui-input">1</span></td>
            <td><span class="ui-btn ui-btn-danger">Hapus</span></td>
          </tr>
        </tbody>
      </table>
      <span class="ui-btn">Tambah baris</span>
      <div style="margin-top:8px;">
        <small><strong>Dua cara mengisi Tabel Dinamis:</strong> (a) Klik <strong>Tambah baris</strong> lalu isi setiap kegiatan (minimal 1 baris), <strong>atau</strong> (b) jika memang nihil kegiatan pada periode tersebut, centang <strong>Tidak ada kegiatan</strong> lalu wajib tulis alasannya di kotak <em>Penjelasan / alasan kondisi</em>.</small>
      </div>
    </div>
  </div>

  <h2>3.2 Penjelasan 7 Tipe Kolom (Field) Pengisian</h2>
  <table>
    <thead>
      <tr>
        <th style="width:18%">Tipe Kolom</th>
        <th style="width:28%">Tampilan &amp; Cara Mengisi</th>
        <th style="width:29%">Aturan Validasi Sistem</th>
        <th style="width:25%">Contoh Nyata</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td><strong>Angka</strong><br><span class="badge b-gray">NUMBER</span></td>
        <td>Kotak input angka (mendukung desimal sesuai pengaturan 0–6 angka di belakang koma).</td>
        <td>Harus berupa angka valid. Mematuhi batas <em>Minimum</em> dan <em>Maksimum</em> jika diatur. Tanda <code>-</code> tidak diterima sebagai angka.</td>
        <td>Jumlah mahasiswa: <code>4068</code><br>Persentase: <code>28.57</code></td>
      </tr>
      <tr>
        <td><strong>Teks / Identitas</strong><br><span class="badge b-gray">TEXT</span></td>
        <td>Kotak teks bebas untuk nama kegiatan, mitra, negara, status akreditasi, nama dokumen, atau identitas mahasiswa/dosen.</td>
        <td>Maksimal 255 karakter (atau sesuai panjang teks). Pada tabel dinamis, teks kolom utama otomatis menjadi label baris.</td>
        <td><code>Unggul</code>, <code>Kamboja</code>, <code>SK Pendirian LPM.pdf</code></td>
      </tr>
      <tr>
        <td><strong>Tanggal</strong><br><span class="badge b-gray">DATE</span></td>
        <td>Pemilih tanggal kalender (format standar <code>YYYY-MM-DD</code>).</td>
        <td>Harus tanggal kalender yang valid jika kolom ditandai wajib (<code>*</code>).</td>
        <td>Tanggal SK / MoU: <code>2026-08-26</code></td>
      </tr>
      <tr>
        <td><strong>Pilihan</strong><br><span class="badge b-gray">CHOICE</span></td>
        <td>Menu dropdown berisi daftar pilihan tetap yang sudah disiapkan Admin.</td>
        <td>Hanya menerima nilai yang tercantum tepat pada daftar pilihan master.</td>
        <td><code>Lokal</code>, <code>Nasional</code>, <code>Internasional</code></td>
      </tr>
      <tr>
        <td><strong>Ya / Tidak</strong><br><span class="badge b-gray">BOOLEAN</span></td>
        <td>Menu dropdown dengan opsi <em>Pilih</em>, <em>Ya</em>, atau <em>Tidak</em>.</td>
        <td>Wajib memilih <em>Ya</em> atau <em>Tidak</em> bila kolom bertanda <code>*</code>.</td>
        <td>Ketersediaan dokumen: <code>Ya</code></td>
      </tr>
      <tr>
        <td><strong>Hasil Perhitungan</strong><br><span class="badge b-info">CALCULATED</span></td>
        <td>Tampil otomatis sebagai teks hasil (bukan kotak ketik) dengan keterangan <em>Dihitung saat simpan</em>.</td>
        <td>Dihitung sistem dari kolom angka sebelumnya (Jumlah, Selisih, Kali, Bagi, atau Persen). Jika pembagi <code>0</code> atau input belum lengkap, tampil <code>—</code> dan pengajuan ditolak bila wajib.</td>
        <td><code>Jumlah = Lokal + Regional + Nasional + Internasional</code></td>
      </tr>
      <tr>
        <td><strong>File</strong><br><span class="badge b-part">FILE</span></td>
        <td>Tombol pilih berkas langsung di dalam sel baris tabel (misalnya pada Instrumen IAPT).</td>
        <td>Format yang diterima: <code>PDF</code>, <code>XLS</code>, <code>XLSX</code>, <code>DOCX</code> (maks. 20 MB per file). File wajib diunggah jika kolom bertanda <code>*</code>.</td>
        <td>Dokumen bukti kebijakan SPMI: <code>Pedoman_SPMI_2026.pdf</code></td>
      </tr>
    </tbody>
  </table>

  <h2>3.3 Fitur Tambahan di Dalam Setiap Blok Indikator</h2>
  <div class="grid-2">
    <div class="mini-card">
      <strong>1. Tombol Detail (Rincian Per Baris)</strong>
      <p>Muncul pada kolom paling kanan jika hasil indikator bertipe Angka/Hitung. Berguna untuk mencatat rincian daftar nama (misalnya nama mahasiswa berprestasi beserta angka per orang). <strong>Aturan:</strong> jika daftar detail diisi (≥ 1 baris), maka total <em>Jumlah detail</em> harus sama persis dengan nilai utama pada baris tersebut saat laporan diajukan.</p>
    </div>
    <div class="mini-card">
      <strong>2. Salin Data Triwulan Sebelumnya</strong>
      <p>Pada periode triwulanan, jika unit sudah memiliki laporan pada triwulan sebelumnya, muncul kotak centang <em>Salin data dari triwulan sebelumnya</em>. Saat dicentang, seluruh baris disalin ke draf saat ini untuk Anda perbarui; sumber triwulan sebelumnya tetap aman dan tidak ikut berubah.</p>
    </div>
    <div class="mini-card">
      <strong>3. Penjelasan / Alasan Kondisi</strong>
      <p>Kotak teks di bawah tabel tiap indikator untuk memberi konteks capaian (kenaikan/penurunan angka atau kendala). Bersifat <strong>wajib diisi</strong> jika indikator ditandai <em>Wajib penjelasan</em> oleh Admin atau jika Anda mencentang <em>Tidak ada kegiatan</em>.</p>
    </div>
    <div class="mini-card">
      <strong>4. Lampiran Bukti Pendukung (Per Indikator)</strong>
      <p>Berada di bagian bawah tiap blok indikator untuk mengunggah dokumen pendukung umum (<code>PDF</code>, <code>XLSX</code>, <code>DOCX</code>, maks. 20 MB per berkas). Bisa memilih beberapa file sekaligus, lalu klik <strong>Unggah lampiran</strong> sebelum menyimpan draf.</p>
    </div>
  </div>
"""


ROLE_INTERACTION_SVG = """
<div class="diagram-box">
  <svg width="100%" height="150" viewBox="0 0 680 150" xmlns="http://www.w3.org/2000/svg">
    <defs>
      <marker id="arrow" viewBox="0 0 10 10" refX="8" refY="5" markerWidth="6" markerHeight="6" orient="auto-start-reverse">
        <path d="M 0 1 L 10 5 L 0 9 z" fill="#475569"/>
      </marker>
    </defs>
    <rect x="10" y="18" width="185" height="114" rx="10" fill="#eef4fb" stroke="#1f4e78" stroke-width="2"/>
    <text x="102" y="42" text-anchor="middle" font-family="Segoe UI, Arial" font-size="12" font-weight="700" fill="#0f2942">1. ADMIN SATUDATA</text>
    <text x="102" y="62" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Susun Unit, Akun &amp; Indikator</text>
    <text x="102" y="78" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Buat Periode &amp; Tugaskan</text>
    <text x="102" y="94" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Buka Periode Pengisian</text>
    <text x="102" y="110" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Verifikasi / Kembalikan Revisi</text>

    <line x1="195" y1="60" x2="245" y2="60" stroke="#475569" stroke-width="2" marker-end="url(#arrow)"/>
    <text x="220" y="53" text-anchor="middle" font-family="Segoe UI, Arial" font-size="8.5" fill="#475569">Buka &amp; Tugas</text>

    <rect x="248" y="18" width="185" height="114" rx="10" fill="#ecfdf5" stroke="#157a6e" stroke-width="2"/>
    <text x="340" y="42" text-anchor="middle" font-family="Segoe UI, Arial" font-size="12" font-weight="700" fill="#0e4d44">2. OPERATOR UNIT</text>
    <text x="340" y="62" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Buat Laporan saat Dibuka</text>
    <text x="340" y="78" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Isi Form, Detail &amp; Lampiran</text>
    <text x="340" y="94" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Simpan Draf &amp; Ajukan</text>
    <text x="340" y="110" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Perbaiki jika Perlu Revisi</text>

    <line x1="248" y1="100" x2="198" y2="100" stroke="#475569" stroke-width="2" marker-end="url(#arrow)"/>
    <text x="223" y="115" text-anchor="middle" font-family="Segoe UI, Arial" font-size="8.5" fill="#475569">Ajukan</text>

    <line x1="433" y1="75" x2="483" y2="75" stroke="#475569" stroke-width="2" marker-end="url(#arrow)"/>
    <text x="458" y="67" text-anchor="middle" font-family="Segoe UI, Arial" font-size="8.5" fill="#475569">Terverifikasi</text>

    <rect x="486" y="18" width="184" height="114" rx="10" fill="#fdf8ec" stroke="#b45309" stroke-width="2"/>
    <text x="578" y="42" text-anchor="middle" font-family="Segoe UI, Arial" font-size="12" font-weight="700" fill="#78350f">3. PIMPINAN</text>
    <text x="578" y="62" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Pantau Dashboard Progres</text>
    <text x="578" y="78" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Baca Laporan &amp; Bukti Unit</text>
    <text x="578" y="94" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Susun Laporan Custom</text>
    <text x="578" y="110" text-anchor="middle" font-family="Segoe UI, Arial" font-size="9.5" fill="#334155">• Unduh Excel Baku &amp; PDF</text>
  </svg>
  <div class="diagram-caption">Gambar 1. Ekosistem kolaborasi tiga peran di SatuData UIN Syahada Padangsidimpuan.</div>
</div>
"""


def build_admin_html(logo_uri: str) -> str:
    theme = {
        "--c-dark": "#0F2942",
        "--c-main": "#1F4E78",
        "--c-deep": "#123456",
        "--c-accent": "#D99B26",
        "--c-accent-dark": "#B47B14",
        "--c-accent-light": "#FDE68A",
        "--c-soft": "#EFF6FF",
        "--c-border": "#BFDBFE",
    }
    cover = cover_html(
        logo_uri=logo_uri,
        role_badge="Buku Panduan Pengguna · Role ADMIN",
        title="Panduan Lengkap<br>Admin SatuData",
        subtitle="Tata kelola master unit, akun, perancangan formulir indikator, pengumpulan data, impor historis, verifikasi laporan, hingga penyusunan rekap resmi institusi.",
        highlights=[
            ("Master & Pengumpulan Data", "Mengelola unit kerja, akun pengguna, indikator, pengumpulan data, periode, dan penugasan."),
            ("Arsitektur Formulir", "Merancang formulir Tunggal, Tabel Tetap, Tabel Dinamis, rumus hitung, & indeks SatuData."),
            ("Verifikasi & Kontrol Mutu", "Memeriksa laporan unit, memberi catatan, mengembalikan revisi, atau mengunci hasil resmi."),
            ("Rekap & Ekspor Resmi", "Menyusun pemetaan rekap institusi, impor historis .xlsx, serta ekspor Baku & Custom."),
        ],
        target_audience="Pengelola Pusat Data / LPM / Tim Admin SatuData UIN Syahada Padangsidimpuan",
    )
    body = f"""{cover}
  <h1 class="chapter-title"><span class="chapter-badge">Pengantar</span> Apa Itu SatuData bagi Admin?</h1>
  <div class="toc-box">
    <div class="toc-title">Daftar Isi Panduan Admin</div>
    <ul class="toc-list">
      <li class="toc-item"><span class="toc-num">00</span><span>Apa Itu SatuData bagi Admin?</span></li>
      <li class="toc-item"><span class="toc-num">01</span><span>Peran, Wewenang &amp; Matriks Hak Akses</span></li>
      <li class="toc-item"><span class="toc-num">02</span><span>Panduan Tiap Menu &amp; Aksi Admin</span></li>
      <li class="toc-item"><span class="toc-num">03</span><span>Penjelasan Formulir &amp; Tipe Kolom</span></li>
      <li class="toc-item"><span class="toc-num">04</span><span>Status Periode, Status Laporan &amp; FAQ</span></li>
    </ul>
  </div>

  <div class="hero-intro">
    <p style="margin-bottom:6px;"><strong>Bagi Admin</strong>, <strong>SatuData</strong> adalah <em>pusat kendali tata kelola data kinerja dan instrumen akreditasi</em> UIN Syekh Ali Hasan Ahmad Addary Padangsidimpuan. Melalui satu sistem terpadu, Admin memastikan seluruh unit kerja melaporkan data dengan definisi yang baku, jadwal yang terukur, bukti pendukung yang terarsip, serta hasil terverifikasi yang siap disajikan kepada Pimpinan maupun kebutuhan eksternal (seperti IAPT dan pelaporan kinerja BLU).</p>
    <p style="margin-bottom:0;">Tanpa pengelolaan master dan verifikasi Admin, laporan unit tidak akan pernah menjadi angka resmi institusi. Anda bertindak sebagai <strong>arsitek formulir</strong>, <strong>pengatur jadwal</strong>, sekaligus <strong>penjaga mutu (verifikator)</strong> data.</p>
  </div>

  {ROLE_INTERACTION_SVG}

  <div class="callout callout-info">
    <span class="callout-title">Prinsip Emas Arsitektur Data SatuData</span>
    Setiap entri laporan unit menyimpan <strong>salinan (snapshot) definisi indikator</strong> pada saat laporan dibuat. Artinya, mengubah master indikator menaikkan nomor versi (<code>v1 → v2</code>) dan <strong>tidak merusak laporan periode lama yang sudah berjalan</strong>. Jika ada perubahan definisi pada draf yang sudah dibuat, Admin dapat menyinkronkannya secara terkendali lewat tombol <strong>Update</strong> di halaman Penugasan.
  </div>

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 1</span> Peran, Wewenang &amp; Matriks Hak Akses Admin</h1>

  <h2>1.1 Tanggung Jawab Utama Role ADMIN</h2>
  <div class="grid-3">
    <div class="mini-card">
      <strong>1. Penyiapan Master</strong>
      <p>Mendaftarkan Unit Kerja, membuat &amp; mengaktifkan akun (ADMIN, UNIT, PIMPINAN), menyusun Indikator Data, Kategori, dan Formulir Indikator beserta indeks SatuData.</p>
    </div>
    <div class="mini-card">
      <strong>2. Pengendalian Siklus</strong>
      <p>Membuat Pengumpulan Data (mis. <em>Data Kinerja Layanan Unit</em> &amp; <em>Instrumen IAPT</em>), membuat Periode Tahun, menugaskan indikator ke unit, serta membuka/menutup/mengunci jadwal.</p>
    </div>
    <div class="mini-card">
      <strong>3. Penjaminan &amp; Rekap</strong>
      <p>Memeriksa kelengkapan laporan, mencatat koreksi, mengembalikan revisi, memverifikasi &amp; mengunci laporan, mengimpor data historis Excel, dan menyusun Pemetaan Rekap.</p>
    </div>
  </div>

  <h2>1.2 Matriks Hak Akses &amp; Peta Menu Sidebar</h2>
  <table>
    <thead>
      <tr>
        <th>Kelompok / Menu Sidebar</th>
        <th>Akses Admin</th>
        <th>Fungsi Utama</th>
        <th>Batasan Penting</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td><strong>Dashboard</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Memantau progres semua unit per periode, melihat unit yang belum melapor, status &amp; kelengkapan.</td>
        <td>Pilih periode di dropdown untuk memfilter tampilan.</td>
      </tr>
      <tr>
        <td><strong>Master SatuData → Unit Kerja</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Tambah/ubah unit, atur kode unik, unit induk (mis. Fakultas → FTIK/FASIH/PDIK/FEBI), status aktif, dan pintasan akun.</td>
        <td>Menonaktifkan unit otomatis memblokir login operator unit tersebut.</td>
      </tr>
      <tr>
        <td><strong>Master SatuData → Pengguna</strong><br><small>(via Unit Kerja → Lihat/Tambah Akun)</small></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Tambah/ubah akun, tetapkan role (<code>ADMIN</code>, <code>UNIT</code>, <code>PIMPINAN</code>), hubungkan akun <code>UNIT</code> ke unit kerja, aktif/nonaktif akun.</td>
        <td>Registrasi publik tidak otomatis memberi role; Admin wajib menetapkan role &amp; aktivasi.</td>
      </tr>
      <tr>
        <td><strong>Master SatuData → Indikator</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Kelola <em>Indikator Data</em> (grup), <em>Kategori</em>, <em>Formulir &amp; Indikator</em>, dan <em>Pemetaan Rekap</em>.</td>
        <td>Perubahan struktur formulir menaikkan versi; perubahan index SatuData saja tidak menaikkan versi.</td>
      </tr>
      <tr>
        <td><strong>Master SatuData → Pengumpulan Data</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Kelola wadah pengumpulan data, buat <em>Periode Tahun</em>, atur status jadwal (<em>Kelola Alur</em>), dan kelola <em>Penugasan Unit &amp; Indikator</em>.</td>
        <td>Penugasan unit tidak bisa ditambah/dihapus setelah unit membuat laporan pada periode tersebut.</td>
      </tr>
      <tr>
        <td><strong>Pelaporan Kinerja → Impor Historis</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Unggah Excel <code>.xlsx</code> lama, pratinjau pemetaan kolom, dan simpan ke draf unit.</td>
        <td>Hanya untuk periode <em>Dibuka</em>, laporan <em>Draf</em>, dan indikator yang masih kosong.</td>
      </tr>
      <tr>
        <td><strong>Pelaporan Kinerja → Verifikasi Laporan</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Periksa isian, unduh lampiran, tambah/selesaikan catatan, kembalikan revisi, verifikasi, buka kembali, atau reset laporan.</td>
        <td>Admin <strong>tidak mengisi</strong> laporan atas nama unit (pengisian adalah wewenang akun <code>UNIT</code>).</td>
      </tr>
      <tr>
        <td><strong>Pelaporan Kinerja → Laporan Custom</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Statistik lintas periode/unit, Pemetaan Rekap Institusi, unduh <em>Laporan Baku</em>, <em>Excel Custom</em>, dan <em>Cetak/PDF</em>.</td>
        <td>Hanya menghitung laporan berstatus <strong>Terverifikasi</strong>.</td>
      </tr>
      <tr>
        <td><strong>Profil Saya</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Melihat informasi akun dan mengganti password sendiri.</td>
        <td>Password minimal 10 karakter (huruf besar, huruf kecil, dan angka).</td>
      </tr>
    </tbody>
  </table>

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 2</span> Panduan Langkah-demi-Langkah Fitur &amp; Aksi Admin</h1>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">1</span>
      <span class="step-title">Login, Keamanan Akun &amp; Ganti Password</span>
      <span class="menu-path">/login · Profil Saya</span>
    </div>
    <ol>
      <li>Buka halaman login SatuData, masukkan <strong>Email atau username</strong> dan <strong>Password</strong>.</li>
      <li>Ketik <strong>Kode Captcha</strong> yang tampil pada gambar (klik ikon muat ulang jika kurang jelas), lalu klik <strong>Login</strong>.</li>
      <li>Untuk keamanan, buka menu kanan atas → <strong>Profil Saya</strong> untuk mengganti password secara berkala (minimal 10 karakter wajib memuat huruf besar, huruf kecil, dan angka).</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">2</span>
      <span class="step-title">Mengelola Unit Kerja &amp; Akun Pengguna</span>
      <span class="menu-path">Master SatuData → Unit Kerja</span>
    </div>
    <ol>
      <li>Klik <strong>Tambah Unit Kerja</strong> untuk membuat unit baru. Isi <strong>Kode</strong> (unik, misal <code>FTIK</code>), <strong>Nama</strong>, pilih <strong>Unit Induk</strong> (jika berada di bawah Fakultas), dan centang <strong>Aktif</strong>.</li>
      <li>Pada baris unit kerja, klik <strong>Tambah Akun</strong> atau <strong>Lihat Akun</strong> untuk mengelola operator unit: isi <em>Nama</em>, <em>Username</em>, <em>Email</em>, <em>Password</em>, pilih role <code>UNIT</code>, pilih <em>Unit</em> terkait, dan pastikan status <strong>Aktif</strong>.</li>
      <li>Untuk akun pimpinan atau admin tambahan, pilih role <code>PIMPINAN</code> atau <code>ADMIN</code> (tanpa perlu terikat ke unit kerja).</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">3</span>
      <span class="step-title">Menyusun Indikator Data, Kategori &amp; Formulir Indikator</span>
      <span class="menu-path">Master SatuData → Indikator</span>
    </div>
    <ol>
      <li>Pada halaman <strong>Indikator Data</strong>, klik <strong>Tambah Indikator Data</strong> (contoh: <em>Indikator Data Kinerja Layanan Unit</em> atau <em>Indikator Instrumen IAPT</em>), lalu klik <strong>Detail</strong>.</li>
      <li>Buat <strong>Kategori</strong> indikator (misal <code>KL26-FTIK</code> atau <code>IAPT-01</code>). Kode kategori hanya perlu unik di dalam satu Indikator Data.</li>
      <li>Klik kategori / buka daftar <strong>Indikator</strong>, lalu tekan <strong>Tambah Indikator</strong>. Lengkapi:
        <ul>
          <li><strong>Identitas:</strong> Kategori, Kode unik indikator, Nama indikator, Petunjuk pengisian.</li>
          <li><strong>Index SatuData:</strong> Pilih <em>Index Topik SatuData</em> (Akademik, SDM, Penelitian, Sarpras, Mutu, Layanan UPT), isi <em>Kata kunci pencarian</em>, dan centang <em>Tampilkan di SatuData Publik</em> jika layak dipublikasikan. Mengubah bagian index ini saja <strong>tidak menaikkan versi indikator</strong>.</li>
          <li><strong>Konfigurasi Rekap:</strong> Bentuk formulir (<em>Tunggal / Tabel tetap / Tabel dinamis</em>), <em>Metode rekap</em>, <em>Arah kinerja</em> (Netral / Naik lebih baik / Turun lebih baik), <em>Field hasil rekap</em>, <em>Field penyebut</em> (khusus Rasio), serta kewajiban <em>Aktif / Wajib lampiran / Wajib penjelasan</em>.</li>
          <li><strong>Kolom Formulir &amp; Butir Tetap:</strong> Tambahkan field dengan kode huruf kecil + underscore (contoh: <code>jumlah</code>, <code>nama_dokumen</code>) dan atur butir tetap jika memilih <em>Tabel tetap</em>.</li>
        </ul>
      </li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">4</span>
      <span class="step-title">Membuat Pengumpulan Data, Periode Tahun, Alur &amp; Penugasan</span>
      <span class="menu-path">Master SatuData → Pengumpulan Data</span>
    </div>
    <ol>
      <li>Klik <strong>Tambah Data</strong> (atau pilih data yang sudah ada seperti <em>Data Kinerja Layanan Unit</em> atau <em>Instrumen IAPT</em>), lalu klik <strong>Detail</strong>.</li>
      <li>Klik <strong>Buat Periode Tahun</strong>, isi tahun (<code>2000–2100</code>), dan pilih pola pengisian:
        <ul>
          <li><strong>Setiap tahun (1 kali):</strong> 1 jadwal berakhir 31 Desember.</li>
          <li><strong>Setiap triwulan (4 kali):</strong> TW 1 (31 Mar), TW 2 (30 Jun), TW 3 (30 Sep), TW 4 (31 Des).</li>
          <li><strong>Setiap semester (2 kali):</strong> Semester 1 (30 Jun) &amp; Semester 2 (31 Des).</li>
          <li><strong>Setiap bulan (12 kali):</strong> Januari s.d. Desember (akhir tiap bulan).</li>
        </ul>
      </li>
      <li>Klik <strong>Kelola Alur</strong> pada tahun terpilih. Sebelum membuka periode, klik <strong>Atur Unit &amp; Indikator</strong> pada jadwal yang masih berstatus <em>Draf</em> untuk menugaskan unit, indikator, status wajib/opsional, dan <em>Penanggung jawab</em> (harus akun <code>UNIT</code> aktif milik unit tersebut).</li>
      <li>Jika master indikator diubah saat laporan unit masih berstatus <em>Draf</em> atau <em>Perlu Revisi</em>, buka <strong>Detail Indikator</strong> unit di Penugasan lalu klik tombol <strong>Update</strong> untuk menyinkronkan definisi terbaru ke draf unit.</li>
      <li>Setelah penugasan siap, ubah status jadwal dari <strong>Draf → Dibuka</strong> lalu klik <strong>Simpan Status</strong>.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">5</span>
      <span class="step-title">Mengimpor Data Historis dari Excel (.xlsx)</span>
      <span class="menu-path">Pelaporan Kinerja → Impor Historis</span>
    </div>
    <ol>
      <li>Unggah file workbook <code>.xlsx</code> (maksimal <strong>10 MB</strong>).</li>
      <li>Pilih <strong>Unit tujuan</strong>, <strong>Periode tujuan</strong> (harus berstatus <em>Dibuka</em>), dan <strong>Indikator tujuan</strong> (harus sudah ditugaskan ke unit tersebut).</li>
      <li>Pilih <strong>Sheet sumber</strong>, isi <em>Baris pertama data</em>, <em>Baris terakhir data</em> (maks. 500 baris/blok), <em>Kolom uraian</em> (misal <code>B</code>), serta huruf kolom Excel untuk tiap field isian.</li>
      <li>Klik <strong>Pratinjau dan validasi</strong>, periksa tabel hasil pratinjau (jangan sertakan header/subtotal; untuk tabel tetap jumlah &amp; urutan baris wajib sama), lalu klik <strong>Impor draf</strong>.</li>
    </ol>
    <div class="callout callout-warn" style="margin-top:6px;margin-bottom:0;">
      <span class="callout-title">Batas Keamanan Impor</span>
      Impor hanya diizinkan ke laporan berstatus <strong>Draf</strong> dan hanya untuk indikator yang <strong>belum memiliki data</strong> (tidak menimpa isian yang sudah ada).
    </div>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">6</span>
      <span class="step-title">Memeriksa, Mencatat Revisi, Memverifikasi &amp; Mengunci Laporan</span>
      <span class="menu-path">Pelaporan Kinerja → Verifikasi Laporan</span>
    </div>
    <ol>
      <li>Filter laporan berdasarkan <em>Periode</em>, <em>Status</em> (pilih <strong>Diajukan</strong> untuk antrean pemeriksaan), atau <em>Cari unit</em>, lalu klik <strong>Buka laporan</strong>.</li>
      <li>Periksa seluruh isian, rincian <em>Detail</em>, <em>Penjelasan kondisi</em>, dan unduh <em>Lampiran</em> bukti pendukung.</li>
      <li><strong>Menambah Catatan Verifikasi:</strong> Pada bagian <em>Catatan verifikasi</em>, ketik catatan, pilih <em>Tujuan catatan</em> (<em>Seluruh laporan</em> atau indikator tertentu), lalu klik <strong>Tambah catatan</strong>. Jika catatan sudah diperbaiki unit, klik <strong>Tandai selesai</strong>.</li>
      <li><strong>Mengembalikan untuk Revisi:</strong> Isi alasan pada kotak catatan dan klik <strong>Kembalikan untuk revisi</strong> (status berubah menjadi <em>Perlu Revisi</em>). Catatan otomatis tercatat dan periode harus berstatus <em>Dibuka</em> agar unit bisa mengedit ulang.</li>
      <li><strong>Verifikasi dan Kunci:</strong> Pastikan <strong>tidak ada catatan yang masih terbuka</strong>, lalu klik <strong>Verifikasi dan kunci</strong>. Laporan menjadi status <strong>Terverifikasi</strong> dan langsung masuk perhitungan resmi Laporan Custom.</li>
      <li><strong>Aksi Khusus Admin Lainnya:</strong> Pada laporan <em>Terverifikasi</em>, tersedia tombol <strong>Buka kembali untuk revisi</strong> (mengeluarkan laporan sementara dari rekap resmi sampai diverifikasi ulang) dan <strong>Reset laporan ini</strong> (menghapus seluruh isian/lampiran/catatan laporan tersebut jika perlu diulang dari awal).</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">7</span>
      <span class="step-title">Menyusun Pemetaan Rekap Institusi &amp; Laporan Custom</span>
      <span class="menu-path">Indikator → Pemetaan Rekap · Laporan Custom</span>
    </div>
    <ol>
      <li><strong>Pemetaan Hasil (Opsional untuk Rekap Khusus):</strong> Buka menu Pemetaan Rekap untuk membuat ukuran turunan dari satu formulir (misal menyaring <code>tingkat = Nasional / Internasional</code>, menghitung <code>DISTINCT</code> identitas mahasiswa, atau menggabungkan unit non-tumpang-tindih dengan mencentang <em>Gabungkan unit sumber terpilih menjadi rekap institusi</em>).</li>
      <li><strong>Laporan Custom:</strong> Pilih rentang periode (atau centang periode tertentu), pilih unit &amp; indikator (kosong = semua), pilih pemetaan rekap (jika ada), lalu pilih <em>Pengelompokan hasil</em> (Per periode / Ringkasan per tahun / Gabungan seluruh periode) dan klik <strong>Tampilkan Statistik</strong>.</li>
      <li>Pada halaman Statistik, Anda dapat meninjau grafik perbandingan tahun lalu serta mengklik <strong>Unduh Laporan Baku</strong> (<code>.xlsx</code>), <strong>Unduh Excel Custom</strong> (<code>.xlsx</code>), atau <strong>Cetak / PDF</strong>.</li>
    </ol>
  </div>

  {COMMON_FORMS_CHAPTER}

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 4</span> Panduan Metode Rekap, Status &amp; Pemecahan Masalah</h1>

  <h2>4.1 Arti 8 Metode Rekap Indikator</h2>
  <table>
    <thead><tr><th>Metode Rekap</th><th>Kapan Dipakai?</th><th>Cara Sistem Menghitung</th></tr></thead>
    <tbody>
      <tr><td><strong>Jumlah realisasi</strong> (<code>SUM</code>)</td><td>Kegiatan/output kumulatif (prestasi, pengabdian, kerja sama).</td><td>Menjumlahkan seluruh nilai baris di periode pilihan.</td></tr>
      <tr><td><strong>Posisi terakhir</strong> (<code>LAST</code>)</td><td>Data stok/posisi (jumlah mahasiswa aktif, jumlah dosen, koleksi buku).</td><td>Mengambil nilai pada periode paling akhir yang tersedia.</td></tr>
      <tr><td><strong>Rata-rata</strong> (<code>AVERAGE</code>)</td><td>Capaian rata-rata lintas triwulan/bulan.</td><td>Total tiap periode dibagi jumlah periode yang tersedia.</td></tr>
      <tr><td><strong>Minimum / Maksimum</strong> (<code>MIN</code>/<code>MAX</code>)</td><td>Memantau capaian terendah atau tertinggi.</td><td>Mengambil nilai terkecil atau terbesar di antara periode pilihan.</td></tr>
      <tr><td><strong>Rasio</strong> (<code>RATIO</code>)</td><td>Perbandingan pembilang &amp; penyebut (skala 1 atau 100%).</td><td>Total pembilang dibagi total penyebut dikali skala rasio.</td></tr>
      <tr><td><strong>Identitas unik</strong> (<code>DISTINCT</code>)</td><td>Menghindari penghitungan ganda orang/objek lintas periode.</td><td>Menghitung jumlah nilai unik pada kolom identitas.</td></tr>
      <tr><td><strong>Rincian tanpa total</strong> (<code>DETAIL</code>)</td><td>Data teks/status/dokumen (misal akreditasi prodi, dokumen IAPT).</td><td>Menampilkan daftar rincian tanpa penjumlahan angka.</td></tr>
    </tbody>
  </table>

  <h2>4.2 Perbedaan Status Periode &amp; Status Laporan</h2>
  <div class="grid-2">
    <div class="mini-card">
      <strong>Status Periode (Diatur di Kelola Alur)</strong>
      <p>
        • <strong>Draf:</strong> Persiapan penugasan; unit belum bisa membuat laporan.<br>
        • <strong>Dibuka:</strong> Masa pengisian aktif bagi unit.<br>
        • <strong>Ditutup:</strong> Pengisian unit dihentikan; Admin masih dapat verifikasi.<br>
        • <strong>Dikunci:</strong> Periode final; semua perubahan &amp; verifikasi dihentikan.
      </p>
    </div>
    <div class="mini-card">
      <strong>Status Laporan Unit (Alur Verifikasi)</strong>
      <p>
        • <strong>Draf:</strong> Sedang diisi oleh operator unit.<br>
        • <strong>Diajukan:</strong> Menunggu pemeriksaan Admin.<br>
        • <strong>Perlu Revisi:</strong> Dikembalikan Admin dengan catatan perbaikan.<br>
        • <strong>Terverifikasi:</strong> Disetujui Admin &amp; masuk sumber rekap resmi.
      </p>
    </div>
  </div>

  <h2>4.3 Kendala Umum Admin &amp; Solusinya</h2>
  <table>
    <thead><tr><th>Masalah yang Terjadi</th><th>Penyebab Utama</th><th>Langkah Penyelesaian</th></tr></thead>
    <tbody>
      <tr>
        <td>Daftar penanggung jawab kosong saat membuat penugasan.</td>
        <td>Unit kerja belum memiliki akun ber-role <code>UNIT</code> yang berstatus <strong>Aktif</strong>.</td>
        <td>Buka <em>Unit Kerja → Lihat Akun / Tambah Akun</em>, pastikan ada minimal 1 akun aktif dengan role <code>UNIT</code> terhubung ke unit tersebut.</td>
      </tr>
      <tr>
        <td>Tombol <em>Verifikasi dan kunci</em> ditolak sistem.</td>
        <td>Masih ada <strong>catatan verifikasi terbuka</strong> atau indikator wajib belum lengkap.</td>
        <td>Klik <strong>Tandai selesai</strong> pada semua catatan terbuka, atau kembalikan laporan untuk revisi jika data belum valid.</td>
      </tr>
      <tr>
        <td>Indikator tidak bisa ditambah/dihapus pada Penugasan.</td>
        <td>Laporan unit untuk periode tersebut <strong>sudah terbentuk</strong>, atau periode berstatus <em>Ditutup/Dikunci</em>.</td>
        <td>Gunakan tombol <em>Reset laporan</em> hanya bila memang harus mengulang struktur dari awal, atau pastikan periode <em>Dibuka/Draf</em> sebelum unit memulai laporan.</td>
      </tr>
      <tr>
        <td>Ekspor latar belakang terus berstatus <em>Menunggu giliran</em>.</td>
        <td>Queue worker <code>reporting</code> di server belum berjalan.</td>
        <td>Pastikan worker antrean <code>php artisan queue:work reporting</code> aktif, atau gunakan cakupan periode lebih kecil untuk unduhan langsung.</td>
      </tr>
    </tbody>
  </table>
"""
    return wrap_doc(theme, "Panduan Admin SatuData", body)


def build_unit_html(logo_uri: str) -> str:
    theme = {
        "--c-dark": "#0E4D44",
        "--c-main": "#157A6E",
        "--c-deep": "#0A3A33",
        "--c-accent": "#E0A12E",
        "--c-accent-dark": "#B87E14",
        "--c-accent-light": "#FEF08A",
        "--c-soft": "#ECFDF5",
        "--c-border": "#A7F3D0",
    }
    cover = cover_html(
        logo_uri=logo_uri,
        role_badge="Buku Panduan Pengguna · Role OPERATOR UNIT",
        title="Panduan Lengkap<br>Operator Unit SatuData",
        subtitle="Petunjuk praktis pengisian laporan kinerja unit kerja, pengunggahan bukti dukung, perbaikan revisi, hingga melihat rekap dan unduhan resmi unit Anda.",
        highlights=[
            ("Alur Pelaporan Jelas", "Mulai dari buat laporan, simpan draf bertahap, hingga ajukan ke verifikator."),
            ("Panduan Semua Formulir", "Penjelasan detail formulir Tunggal, Tabel Tetap, Tabel Dinamis, & 7 tipe kolom."),
            ("Fitur Cerdas Pengisian", "Salin data triwulan lalu, rincian Detail per baris, dan opsi Tidak Ada Kegiatan."),
            ("Revisi & Bukti Dukung", "Membaca catatan verifikasi, mengunggah PDF/Excel/Word, dan melihat rekap unit."),
        ],
        target_audience="Operator & Penanggung Jawab Data pada Fakultas, Bagian, Lembaga, dan UPT",
    )
    body = f"""{cover}
  <h1 class="chapter-title"><span class="chapter-badge">Pengantar</span> Apa Itu SatuData bagi Operator Unit?</h1>
  <div class="toc-box">
    <div class="toc-title">Daftar Isi Panduan Operator Unit</div>
    <ul class="toc-list">
      <li class="toc-item"><span class="toc-num">00</span><span>Apa Itu SatuData bagi Operator Unit?</span></li>
      <li class="toc-item"><span class="toc-num">01</span><span>Peran, Wewenang &amp; Hak Akses Unit</span></li>
      <li class="toc-item"><span class="toc-num">02</span><span>Panduan Tiap Menu &amp; Aksi Operator</span></li>
      <li class="toc-item"><span class="toc-num">03</span><span>Penjelasan Formulir &amp; Tipe Kolom</span></li>
      <li class="toc-item"><span class="toc-num">04</span><span>Status Laporan, Checklist &amp; FAQ</span></li>
    </ul>
  </div>

  <div class="hero-intro">
    <p style="margin-bottom:6px;"><strong>Bagi Operator Unit</strong>, <strong>SatuData</strong> adalah <em>meja kerja pelaporan resmi</em> yang menggantikan pengiriman file Excel terpisah-pisah. Anda cukup mengisi formulir sesuai indikator yang ditugaskan kepada unit Anda, melampirkan dokumen bukti pendukung, lalu mengajukan laporan untuk diverifikasi oleh Admin.</p>
    <p style="margin-bottom:0;">Data yang Anda simpan sebagai draf aman dan dapat dilanjutkan kapan saja sebelum periode ditutup. Setelah laporan Anda berstatus <strong>Terverifikasi</strong>, data tersebut otomatis menjadi sumber rekap resmi unit Anda dan institusi tanpa perlu rekap ulang manual.</p>
  </div>

  {ROLE_INTERACTION_SVG}

  <div class="callout callout-tip">
    <span class="callout-title">Dua Aturan Emas Bagi Operator Unit</span>
    1. <strong>Jangan menunggu selesai semua untuk menyimpan:</strong> gunakan tombol <strong>Simpan draf</strong> sesering mungkin agar isian tersimpan aman.<br>
    2. <strong>Angka 0 berbeda dengan kosong:</strong> jika realisasi suatu butir memang nihil (nol), ketik angka <code>0</code>. Sel yang dibiarkan kosong dianggap <em>belum diisi</em> dan akan ditolak saat menekan <em>Ajukan laporan</em>.
  </div>

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 1</span> Peran, Wewenang &amp; Hak Akses Operator Unit</h1>

  <h2>1.1 Peran Anda dalam Sistem</h2>
  <p>Akun dengan role <code>UNIT</code> terhubung langsung ke satu <strong>Unit Kerja</strong> tertentu (misalnya <em>FTIK</em>, <em>Bagian Umum</em>, <em>LPPM</em>, <em>LPM</em>, atau <em>UPT Perpustakaan</em>). Akun hanya dapat dipakai login apabila status akun <strong>Aktif</strong> dan unit kerja induknya juga <strong>Aktif</strong>.</p>

  <h2>1.2 Matriks Hak Akses &amp; Menu Sidebar Operator Unit</h2>
  <table>
    <thead>
      <tr>
        <th>Menu / Fitur</th>
        <th>Akses Anda</th>
        <th>Apa yang Dapat Dilakukan</th>
        <th>Batasan Akses</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td><strong>Dashboard</strong></td>
        <td><span class="badge b-yes">Unit Sendiri</span></td>
        <td>Melihat periode yang dipantau, tenggat waktu, status periode, dan progres laporan unit sendiri.</td>
        <td>Tidak dapat melihat draf/isian unit kerja lain.</td>
      </tr>
      <tr>
        <td><strong>1. Isi Laporan</strong></td>
        <td><span class="badge b-yes">Isi &amp; Ajukan</span></td>
        <td>Membuat laporan baru (saat periode <em>Dibuka</em>), mengisi formulir, menyalin triwulan lalu, mengunggah bukti, menyimpan draf, dan mengajukan laporan.</td>
        <td>Hanya bisa mengedit saat status laporan <em>Draf</em> atau <em>Perlu Revisi</em> <strong>dan</strong> periode berstatus <em>Dibuka</em>.</td>
      </tr>
      <tr>
        <td><strong>2. Lihat Rekap</strong></td>
        <td><span class="badge b-part">Baca &amp; Unduh</span></td>
        <td>Menyusun laporan statistik khusus unit Anda, melihat perbandingan tahun sebelumnya, serta mengunduh Excel Baku, Excel Custom, atau Cetak PDF.</td>
        <td>Hanya menampilkan laporan unit sendiri yang sudah berstatus <strong>Terverifikasi</strong>.</td>
      </tr>
      <tr>
        <td><strong>Riwayat &amp; Catatan Verifikasi</strong></td>
        <td><span class="badge b-part">Baca</span></td>
        <td>Membaca catatan koreksi dari Admin serta melihat arsip isi setiap versi laporan (<code>Versi 1, 2, dst.</code>).</td>
        <td>Hanya Admin yang dapat menambah atau menandai catatan selesai.</td>
      </tr>
      <tr>
        <td><strong>Menu Master &amp; Verifikasi</strong></td>
        <td><span class="badge b-no">Tidak Tersedia</span></td>
        <td>—</td>
        <td>Pengelolaan unit, indikator, periode, dan verifikasi dikelola oleh Admin SatuData.</td>
      </tr>
      <tr>
        <td><strong>Profil Saya</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Melihat data akun dan mengganti password sendiri.</td>
        <td>Password baru minimal 10 karakter (huruf besar, huruf kecil, angka).</td>
      </tr>
    </tbody>
  </table>

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 2</span> Panduan Langkah-demi-Langkah Tiap Aksi Operator Unit</h1>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">1</span>
      <span class="step-title">Login, Cek Dashboard &amp; Amankan Password</span>
      <span class="menu-path">/login · Dashboard · Profil Saya</span>
    </div>
    <ol>
      <li>Buka aplikasi SatuData, masukkan <strong>Email atau username</strong> unit Anda (contoh username: <code>ftik</code>, <code>lppm</code>, <code>bag-umum</code>) dan <strong>Password</strong>.</li>
      <li>Masukkan <strong>Kode Captcha</strong> pada gambar, lalu klik <strong>Login</strong>.</li>
      <li>Pada <strong>Dashboard</strong>, pilih periode pada kolom <em>Periode yang dipantau</em> untuk melihat <strong>Batas pengisian</strong> dan status periode (<code>Dibuka</code> berarti siap diisi).</li>
      <li>Jika baru pertama kali masuk, buka menu profil di kanan atas → <strong>Profil Saya</strong> untuk mengganti password default (min. 10 karakter dengan huruf besar, huruf kecil, dan angka).</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">2</span>
      <span class="step-title">Membuat atau Melanjutkan Laporan Unit</span>
      <span class="menu-path">1. Isi Laporan</span>
    </div>
    <ol>
      <li>Buka menu sidebar <strong>1. Isi Laporan</strong>.</li>
      <li>Jika ada periode yang sudah <em>Dibuka</em> dan unit Anda memiliki penugasan tetapi belum memulai laporan, periode tersebut tampil di bagian atas pada tabel <strong>Laporan yang perlu diisi</strong>. Klik tombol <strong>Isi laporan</strong>.</li>
      <li>Jika laporan sudah pernah dibuat sebelumnya, cari pada tabel <strong>Laporan tersimpan</strong> (bisa difilter berdasarkan Periode atau Status), lalu klik <strong>Buka laporan</strong>.</li>
    </ol>
    <div class="callout callout-info" style="margin-top:6px;margin-bottom:0;">
      <span class="callout-title">Bagaimana Jika Tidak Ada Tombol "Isi laporan"?</span>
      Pastikan periode yang dimaksud berstatus <strong>Dibuka</strong> (bukan <em>Draf</em> atau <em>Ditutup</em>) dan Admin SatuData sudah menugaskan indikator ke unit Anda pada periode tersebut.
    </div>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">3</span>
      <span class="step-title">Mengisi Formulir, Rincian Detail &amp; Fitur Salin Triwulan Lalu</span>
      <span class="menu-path">Halaman Pengisian Laporan</span>
    </div>
    <ol>
      <li>Di bagian atas halaman tampil nama unit, periode, status, nomor versi, <strong>Kelengkapan tersimpan (%)</strong>, dan jumlah indikator yang harus diisi.</li>
      <li>Isi setiap blok indikator secara berurutan (1, 2, 3, ...). Perhatikan label <code>Wajib</code> atau <code>Opsional</code> di pojok kanan judul indikator serta kolom bertanda bintang (<code>*</code>).</li>
      <li><strong>Gunakan fitur bantu jika tersedia:</strong>
        <ul>
          <li><strong>Salin data dari triwulan sebelumnya:</strong> Centang kotak ini bila data periode berjalan sama atau melanjutkan periode lalu, lalu ubah angka yang berubah.</li>
          <li><strong>Tombol Detail:</strong> Klik jika ingin merinci daftar nama di balik suatu angka. Ingat, bila Detail diisi minimal 1 baris, <em>Total detail</em> wajib sama dengan nilai utama baris saat pengajuan.</li>
          <li><strong>Tidak ada kegiatan (khusus Tabel Dinamis):</strong> Jika benar-benar tidak ada kegiatan, centang kotak ini lalu tuliskan alasan singkat di <em>Penjelasan / alasan kondisi</em>.</li>
        </ul>
      </li>
      <li>Kolom <strong>Nama ASN penanggung jawab</strong> terisi otomatis dari master penugasan dan tidak perlu diketik ulang.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">4</span>
      <span class="step-title">Mengunggah Lampiran Bukti Pendukung</span>
      <span class="menu-path">Bagian Lampiran Tiap Indikator</span>
    </div>
    <ol>
      <li>Perhatikan keterangan <code>Lampiran (wajib)</code> atau <code>Lampiran (opsional)</code> di bawah kotak penjelasan.</li>
      <li>Klik input <strong>Bukti pendukung</strong> dan pilih satu atau beberapa file (format diizinkan: <strong>PDF, XLSX, atau DOCX</strong>, maksimal <strong>20 MB per file</strong>).</li>
      <li>Daftar file terpilih akan muncul sementara. Anda dapat membatalkan file dengan tombol <code>×</code>, lalu klik tombol biru <strong>Unggah lampiran</strong> dan tunggu hingga tulisan <em>Mengunggah...</em> selesai.</li>
      <li>Untuk kolom bertipe <code>FILE</code> di dalam tabel (misalnya pada <em>Instrumen IAPT</em>), pilih file langsung pada sel baris tersebut; file otomatis terunggah ke server.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">5</span>
      <span class="step-title">Menyimpan Draf vs Mengajukan Laporan</span>
      <span class="menu-path">Tombol Bawah Halaman Laporan</span>
    </div>
    <ul>
      <li><strong>Simpan draf:</strong> Dapat diklik kapan saja <em>walaupun indikator belum lengkap semua</em>. Setiap klik menyimpan versi baru dan mencatat riwayat perubahan.</li>
      <li><strong>Ajukan laporan:</strong> Klik hanya ketika seluruh indikator wajib sudah lengkap, kolom <code>*</code> terisi, penjelasan wajib terisi, dan lampiran wajib sudah terunggah. Jika masih ada yang kurang, halaman otomatis menggulir ke atas menampilkan kotak merah <strong>Laporan belum dapat diproses</strong> beserta daftar perbaikannya.</li>
      <li>Setelah diajukan, status berubah menjadi <strong>Diajukan</strong> dan isian dikunci sementara agar tidak berubah selama diperiksa Admin.</li>
    </ul>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">6</span>
      <span class="step-title">Menindaklanjuti Status "Perlu Revisi"</span>
      <span class="menu-path">Bagian Catatan Verifikasi</span>
    </div>
    <ol>
      <li>Jika Admin mengembalikan laporan Anda, statusnya berubah menjadi <strong>Perlu Revisi</strong>.</li>
      <li>Buka laporan lalu gulir ke bagian <strong>Catatan verifikasi</strong> di bawah form untuk membaca arahan perbaikan (bisa tertuju ke <em>Seluruh laporan</em> atau indikator spesifik).</li>
      <li>Perbaiki isian/lampiran pada indikator terkait (pastikan periode masih <em>Dibuka</em>), klik <strong>Simpan draf</strong>, lalu klik <strong>Ajukan laporan</strong> kembali.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">7</span>
      <span class="step-title">Melihat Statistik &amp; Mengunduh Rekap Unit</span>
      <span class="menu-path">2. Lihat Rekap</span>
    </div>
    <ol>
      <li>Buka menu <strong>2. Lihat Rekap</strong>.</li>
      <li>Pilih periode yang ingin dilihat (gunakan <em>Periode awal–akhir → Gunakan rentang</em> atau centang daftar periode), pilih indikator tertentu jika perlu, lalu pilih <em>Pengelompokan hasil</em>.</li>
      <li>Klik <strong>Tampilkan Statistik</strong> untuk melihat angka resmi unit, grafik perbandingan tahun sebelumnya, serta tombol <strong>Unduh Laporan Baku</strong>, <strong>Unduh Excel Custom</strong>, dan <strong>Cetak / PDF</strong>.</li>
    </ol>
  </div>

  {COMMON_FORMS_CHAPTER}

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 4</span> Alur Status Laporan, Checklist &amp; Solusi Masalah</h1>

  <h2>4.1 Arti 4 Status Laporan Unit</h2>
  <table>
    <thead><tr><th>Status</th><th>Arti</th><th>Apakah Bisa Diedit Unit?</th><th>Tindakan Berikutnya</th></tr></thead>
    <tbody>
      <tr><td><span class="badge b-info">Draf</span></td><td>Laporan baru dibuat atau sedang diisi sebagian.</td><td><span class="badge b-yes">Ya</span> (selama periode Dibuka)</td><td>Lengkapi isian lalu klik <strong>Ajukan laporan</strong>.</td></tr>
      <tr><td><span class="badge b-part">Diajukan</span></td><td>Laporan sudah dikirim dan menunggu pemeriksaan Admin.</td><td><span class="badge b-no">Dikunci sementara</span></td><td>Tunggu proses verifikasi Admin.</td></tr>
      <tr><td><span class="badge b-danger">Perlu Revisi</span></td><td>Admin mengembalikan laporan karena ada bagian perlu diperbaiki.</td><td><span class="badge b-yes">Ya</span> (selama periode Dibuka)</td><td>Baca <em>Catatan verifikasi</em>, perbaiki, lalu ajukan ulang.</td></tr>
      <tr><td><span class="badge b-yes">Terverifikasi</span></td><td>Disetujui Admin &amp; resmi masuk rekap/statistik.</td><td><span class="badge b-no">Final</span></td><td>Lihat &amp; unduh hasil di menu <strong>2. Lihat Rekap</strong>.</td></tr>
    </tbody>
  </table>

  <h2>4.2 Checklist Sebelum Mengklik "Ajukan Laporan"</h2>
  <div class="callout callout-tip">
    <span class="callout-title">Pastikan 6 Hal Ini Sudah Terpenuhi</span>
    <ul style="margin-bottom:0;">
      <li>Persentase kelengkapan indikator wajib di bagian atas sudah mencapai <strong>100%</strong>.</li>
      <li>Tidak ada kolom angka bertanda <code>*</code> yang dibiarkan kosong (isi <code>0</code> jika nilainya nol).</li>
      <li>Jika mengisi <em>Detail</em> baris, pastikan angka <em>Total detail</em> sama persis dengan nilai utama baris.</li>
      <li>Jika mencentang <em>Tidak ada kegiatan</em> pada tabel dinamis, kotak <em>Penjelasan / alasan kondisi</em> sudah diisi.</li>
      <li>Semua berkas lampiran sudah diklik tombol <strong>Unggah lampiran</strong> (bukan baru dipilih saja).</li>
      <li>Laporan tidak sedang dibuka di dua tab browser sekaligus untuk menghindari bentrok versi.</li>
    </ul>
  </div>

  <h2>4.3 Solusi Kendala yang Sering Ditemui</h2>
  <table>
    <thead><tr><th>Pesan / Kejadian</th><th>Penyebab</th><th>Cara Mengatasi</th></tr></thead>
    <tbody>
      <tr>
        <td><em>"Laporan tidak dapat diubah karena periode belum dibuka atau sudah ditutup."</em></td>
        <td>Status periode di sistem sedang <em>Draf</em>, <em>Ditutup</em>, atau <em>Dikunci</em>.</td>
        <td>Hubungi Admin SatuData agar jadwal dibuka kembali jika memang perlu pengisian/revisi.</td>
      </tr>
      <tr>
        <td><em>"Versi laporan berubah... Muat ulang laporan."</em></td>
        <td>Laporan disimpan dari tab lain atau diperbarui oleh Admin di waktu bersamaan.</td>
        <td>Klik tombol <strong>Muat ulang</strong> di kanan atas agar form mengambil versi terbaru, lalu lanjutkan pengisian.</td>
      </tr>
      <tr>
        <td><em>"Tambahkan minimal satu baris isian..."</em></td>
        <td>Tabel dinamis masih kosong dan kotak <em>Tidak ada kegiatan</em> belum dicentang.</td>
        <td>Klik <strong>Tambah baris</strong> untuk mengisi data, atau centang <em>Tidak ada kegiatan</em> + isi penjelasan.</td>
      </tr>
      <tr>
        <td><em>"Lampiran gagal diunggah / ditolak."</em></td>
        <td>Ekstensi bukan PDF/XLSX/DOCX atau ukuran file melebihi 20 MB.</td>
        <td>Konversi atau kompres file agar ≤ 20 MB dan bertipe PDF, XLSX, atau DOCX.</td>
      </tr>
    </tbody>
  </table>
"""
    return wrap_doc(theme, "Panduan Operator Unit SatuData", body)


def build_pimpinan_html(logo_uri: str) -> str:
    theme = {
        "--c-dark": "#1E223D",
        "--c-main": "#6B2737",
        "--c-deep": "#3E1B2B",
        "--c-accent": "#D49B35",
        "--c-accent-dark": "#A8771E",
        "--c-accent-light": "#FDE68A",
        "--c-soft": "#FDF4F5",
        "--c-border": "#F3C6CF",
    }
    cover = cover_html(
        logo_uri=logo_uri,
        role_badge="Buku Panduan Pengguna · Role PIMPINAN",
        title="Panduan Lengkap<br>Pimpinan SatuData",
        subtitle="Panduan eksekutif untuk memantau kepatuhan pelaporan unit kerja, meninjau laporan dan bukti dukung, serta menyusun statistik dan laporan resmi lintas periode.",
        highlights=[
            ("Dashboard Eksekutif", "Pantau real-time unit yang belum melapor, progres kelengkapan, dan tenggat periode."),
            ("Audit & Tinjauan Unit", "Baca isian seluruh unit, catatan verifikasi, riwayat perubahan, dan unduh bukti."),
            ("Laporan Custom & Tren", "Bandingkan capaian tahun berjalan vs tahun lalu per triwulan atau rekap tahunan."),
            ("Ekspor Siap Rapat", "Unduh Laporan Baku Excel, Excel Custom, dan versi Cetak / PDF siap presentasi."),
        ],
        target_audience="Rektorat, Dekan, Kepala Lembaga, Kepala Biro, & Unsur Pimpinan UIN Syahada",
    )
    body = f"""{cover}
  <h1 class="chapter-title"><span class="chapter-badge">Pengantar</span> Apa Itu SatuData bagi Pimpinan?</h1>
  <div class="toc-box">
    <div class="toc-title">Daftar Isi Panduan Pimpinan</div>
    <ul class="toc-list">
      <li class="toc-item"><span class="toc-num">00</span><span>Apa Itu SatuData bagi Pimpinan?</span></li>
      <li class="toc-item"><span class="toc-num">01</span><span>Peran, Wewenang &amp; Hak Akses Pimpinan</span></li>
      <li class="toc-item"><span class="toc-num">02</span><span>Panduan Tiap Menu &amp; Fitur Pimpinan</span></li>
      <li class="toc-item"><span class="toc-num">03</span><span>Cara Membaca Bentuk Formulir &amp; Angka</span></li>
      <li class="toc-item"><span class="toc-num">04</span><span>Validitas Data, Grafik Tren &amp; FAQ</span></li>
    </ul>
  </div>

  <div class="hero-intro">
    <p style="margin-bottom:6px;"><strong>Bagi Pimpinan</strong>, <strong>SatuData</strong> adalah <em>jendela kendali eksekutif (executive dashboard &amp; analytics)</em> untuk melihat kinerja seluruh unit kerja di lingkungan UIN Syekh Ali Hasan Ahmad Addary Padangsidimpuan dalam satu sumber kebenaran yang terverifikasi.</p>
    <p style="margin-bottom:0;">Pimpinan dapat memantau unit mana yang tertib atau terlambat melapor, membaca detail isi laporan beserta lampiran buktinya tanpa khawatir mengubah data secara tidak sengaja (<em>read-only</em>), serta menarik statistik perbandingan lintas triwulan dan lintas tahun kapan pun dibutuhkan untuk rapat pimpinan, evaluasi kinerja BLU, maupun akreditasi.</p>
  </div>

  {ROLE_INTERACTION_SVG}

  <div class="callout callout-info">
    <span class="callout-title">Jaminan Integritas Angka Resmi</span>
    Pada halaman <strong>Laporan Custom</strong>, SatuData <strong>hanya menghitung laporan yang sudah berstatus Terverifikasi</strong>. Laporan yang masih <em>Draf</em>, <em>Diajukan</em>, atau <em>Perlu Revisi</em> ditandai secara transparan pada daftar <em>Data belum lengkap</em> dan tidak dicampurkan sebagai angka resmi agar keputusan pimpinan selalu berbasis data yang sah.
  </div>

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 1</span> Peran, Wewenang &amp; Matriks Hak Akses Pimpinan</h1>

  <h2>1.1 Posisi Role PIMPINAN dalam Sistem</h2>
  <p>Akun ber-role <code>PIMPINAN</code> memiliki hak akses baca lintas seluruh unit kerja (tidak terkunci ke satu unit saja) untuk keperluan pemantauan, peninjauan dokumen, dan pengambilan keputusan, tanpa izin mengubah data master atau mengedit isian unit.</p>

  <h2>1.2 Matriks Hak Akses &amp; Menu Sidebar Pimpinan</h2>
  <table>
    <thead>
      <tr>
        <th>Menu / Fitur</th>
        <th>Akses Pimpinan</th>
        <th>Apa yang Dapat Dilakukan</th>
        <th>Batasan Akses</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td><strong>Dashboard</strong></td>
        <td><span class="badge b-yes">Seluruh Unit</span></td>
        <td>Memilih periode, melihat 5 kartu ringkasan status (<em>Belum Melapor, Draf, Diajukan, Perlu Revisi, Terverifikasi</em>), daftar unit yang belum melapor, dan tabel progres kelengkapan/tenggat.</td>
        <td>Mode pantau (tidak mengubah status periode).</td>
      </tr>
      <tr>
        <td><strong>Laporan Unit</strong></td>
        <td><span class="badge b-part">Baca &amp; Unduh Bukti</span></td>
        <td>Mencari dan menyaring laporan semua unit, membuka detail pengisian indikator, melihat rincian <em>Detail</em> baris, membaca <em>Catatan verifikasi</em>, meninjau <em>Riwayat perubahan</em>, dan mengunduh lampiran PDF/XLSX/DOCX.</td>
        <td>Tidak dapat mengubah isian, tidak menambah catatan/memverifikasi laporan.</td>
      </tr>
      <tr>
        <td><strong>Laporan Custom</strong></td>
        <td><span class="badge b-yes">Analisis &amp; Ekspor</span></td>
        <td>Menyaring periode, multi-unit, multi-indikator, atau pemetaan institusi; memilih pengelompokan; melihat grafik perbandingan tahun lalu; mengunduh <em>Laporan Baku</em>, <em>Excel Custom</em>, dan <em>Cetak / PDF</em>.</td>
        <td>Hanya menghitung data berstatus <em>Terverifikasi</em>.</td>
      </tr>
      <tr>
        <td><strong>Menu Master &amp; Impor</strong></td>
        <td><span class="badge b-no">Tidak Tersedia</span></td>
        <td>—</td>
        <td>Pengaturan unit, akun, indikator, periode, dan impor dikelola oleh Admin SatuData.</td>
      </tr>
      <tr>
        <td><strong>Profil Saya</strong></td>
        <td><span class="badge b-yes">Penuh</span></td>
        <td>Melihat informasi akun pribadi dan memperbarui password.</td>
        <td>Password baru minimal 10 karakter (huruf besar, huruf kecil, angka).</td>
      </tr>
    </tbody>
  </table>

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 2</span> Panduan Langkah-demi-Langkah Fitur Pimpinan</h1>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">1</span>
      <span class="step-title">Login &amp; Mengamankan Akun Pimpinan</span>
      <span class="menu-path">/login · Profil Saya</span>
    </div>
    <ol>
      <li>Buka halaman login SatuData, isi <strong>Email atau username</strong> serta <strong>Password</strong> Anda.</li>
      <li>Masukkan <strong>Kode Captcha</strong> yang tampil pada gambar, lalu klik <strong>Login</strong>.</li>
      <li>Untuk mengganti password, buka menu profil di kanan atas → <strong>Profil Saya</strong> (minimal 10 karakter kombinasi huruf besar, huruf kecil, dan angka).</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">2</span>
      <span class="step-title">Memantau Kepatuhan Pelaporan di Dashboard</span>
      <span class="menu-path">Dashboard</span>
    </div>
    <ol>
      <li>Pada bagian atas <strong>Dashboard</strong>, pilih periode pada kotak <strong>Periode yang dipantau</strong> (tersedia kotak pencarian periode untuk memudahkan pemilihan antara <em>Data Kinerja Layanan Unit</em> atau <em>Instrumen IAPT</em>).</li>
      <li>Amati bilah ringkasan periode: <strong>Periode aktif</strong>, <strong>Batas pengisian</strong>, dan lencana status periode (<em>Draf / Dibuka / Ditutup / Dikunci</em>).</li>
      <li>Periksa <strong>5 Kartu Status</strong>:
        <ul>
          <li><strong>Belum Melapor (Merah):</strong> Unit yang sudah diberi penugasan tetapi belum memulai laporan sama sekali. Daftar nama unitnya juga muncul pada kotak peringatan tepat di bawah kartu.</li>
          <li><strong>Draf (Biru):</strong> Unit sedang mengisi namun belum mengajukan.</li>
          <li><strong>Diajukan (Oranye):</strong> Menunggu verifikasi Admin.</li>
          <li><strong>Perlu Revisi (Ungu):</strong> Dikembalikan Admin ke unit untuk perbaikan.</li>
          <li><strong>Terverifikasi (Hijau):</strong> Sudah final dan sah.</li>
        </ul>
      </li>
      <li>Pada tabel <strong>Status laporan unit</strong> di bagian bawah, pantau persentase <strong>Kelengkapan</strong> indikator wajib serta status <strong>Tenggat</strong> tiap unit.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">3</span>
      <span class="step-title">Meninjau Detail Laporan &amp; Bukti Dukung Tiap Unit</span>
      <span class="menu-path">Laporan Unit</span>
    </div>
    <ol>
      <li>Buka menu <strong>Laporan Unit</strong> pada sidebar kiri.</li>
      <li>Gunakan filter <strong>Periode</strong>, <strong>Status</strong>, dan kotak <strong>Cari unit</strong> untuk menemukan laporan tertentu, lalu klik <strong>Buka laporan</strong>.</li>
      <li>Di dalam halaman laporan, Anda dapat membaca seluruh isian indikator, mengklik tombol <strong>Detail</strong> untuk melihat daftar rincian (misalnya daftar nama mahasiswa berprestasi), membaca <strong>Penjelasan / alasan kondisi</strong>, dan mengklik tautan nama file untuk mengunduh <strong>Lampiran</strong> bukti pendukung.</li>
      <li>Gulir ke bagian bawah untuk meninjau <strong>Catatan verifikasi</strong> dari Admin serta <strong>Riwayat perubahan (30 terakhir)</strong> lengkap dengan tautan arsip versi sebelumnya.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">4</span>
      <span class="step-title">Menyusun Analisis &amp; Statistik di Laporan Custom</span>
      <span class="menu-path">Laporan Custom</span>
    </div>
    <ol>
      <li>Buka menu <strong>Laporan Custom</strong>, lalu lengkapi 3 bagian filter:
        <ul>
          <li><strong>01 · Rentang Waktu:</strong> Pilih <em>Periode awal</em> dan <em>Periode akhir</em> lalu klik <strong>Gunakan rentang</strong>, atau centang langsung periode tertentu (bisa lintas tahun atau non-berurutan).</li>
          <li><strong>02 · Cakupan Data:</strong> Centang unit dan/atau indikator yang diinginkan. Jika tidak dicentang, sistem otomatis menyertakan seluruh unit &amp; indikator.</li>
          <li><strong>03 · Susunan:</strong> Pilih <em>Pemetaan rekap institusi</em> (jika ingin memakai ukuran khusus tingkat institusi), lalu pilih <strong>Pengelompokan hasil</strong>:
            <em>Per periode pengisian</em> (perbandingan per triwulan/bulan), <em>Ringkasan per tahun</em> (rekap tahunan), atau <em>Gabungan seluruh periode</em>.</li>
        </ul>
      </li>
      <li>Klik <strong>Tampilkan Statistik</strong> untuk membuka halaman hasil analisis.</li>
    </ol>
  </div>

  <div class="step-card">
    <div class="step-head">
      <span class="step-num">5</span>
      <span class="step-title">Membaca Grafik Perbandingan &amp; Mengunduh Laporan</span>
      <span class="menu-path">Statistik Laporan Custom</span>
    </div>
    <ol>
      <li>Pada halaman <strong>Statistik Laporan Custom</strong>:
        <ul>
          <li><strong>01 · Ringkasan:</strong> Menampilkan jumlah periode, unit dengan data, indikator, laporan terverifikasi, dan <em>Data belum lengkap</em> (klik detailnya jika ingin tahu unit mana yang belum terverifikasi).</li>
          <li><strong>02 · Grafik Perbandingan:</strong> Membandingkan nilai <strong>Tahun berjalan</strong> (batang biru) dan <strong>Tahun sebelumnya</strong> (batang abu-abu) untuk maksimal 12 capaian angka terbesar pada triwulan/pola yang sepadan.</li>
        </ul>
      </li>
      <li>Gunakan 3 tombol ekspor di kanan atas sesuai kebutuhan rapat/dokumen:
        <ul>
          <li><strong>Unduh Laporan Baku:</strong> File Excel <code>.xlsx</code> dengan susunan sheet resmi standar institusi.</li>
          <li><strong>Unduh Excel Custom:</strong> File Excel <code>.xlsx</code> sesuai filter dan pengelompokan yang Anda pilih (disertai sheet Rekap, Rincian, dan Belum terverifikasi).</li>
          <li><strong>Cetak / PDF:</strong> Membuka tampilan siap cetak di tab baru; gunakan fasilitas <em>Save as PDF / Simpan sebagai PDF</em> pada browser.</li>
        </ul>
      </li>
    </ol>
  </div>

  {COMMON_FORMS_CHAPTER}

  <div class="page-break"></div>
  <h1 class="chapter-title"><span class="chapter-badge">Bab 4</span> Membaca Validitas Data &amp; Pertanyaan Umum Pimpinan</h1>

  <h2>4.1 Mengapa Nilai Tahun Sebelumnya atau Persentase Bisa Kosong?</h2>
  <div class="grid-2">
    <div class="mini-card">
      <strong>Syarat Perbandingan Tahun Lalu</strong>
      <p>Sistem membandingkan periode dengan urutan yang sama pada tahun sebelumnya (misal <code>TW 2 / 2026</code> vs <code>TW 2 / 2025</code>) <strong>hanya jika</strong> pola pengisian dan versi definisi indikatornya sama. Bila versi berubah atau data pembanding belum terverifikasi, perbandingan ditandai tidak tersedia.</p>
    </div>
    <div class="mini-card">
      <strong>Pembagi Nol &amp; Versi Berbeda</strong>
      <p>Jika nilai tahun sebelumnya adalah <code>0</code>, persentase pertumbuhan tidak dihitung karena pembagian dengan nol tidak valid secara matematis. Jika ada penggabungan indikator dengan versi definisi berbeda, sistem menampilkan peringatan <em>Versi sumber berbeda</em> agar angka tidak tercampur keliru.</p>
    </div>
  </div>

  <h2>4.2 Pertanyaan yang Sering Diajukan (FAQ)</h2>
  <table>
    <thead><tr><th>Pertanyaan Pimpinan</th><th>Penjelasan Sistem</th></tr></thead>
    <tbody>
      <tr>
        <td>Unit sudah mengisi laporan, mengapa angkanya belum muncul di Laporan Custom?</td>
        <td>Status laporannya masih <strong>Draf</strong>, <strong>Diajukan</strong>, atau <strong>Perlu Revisi</strong>. Angka baru masuk ke rekap resmi setelah Admin klik <strong>Verifikasi dan kunci</strong> (status <em>Terverifikasi</em>).</td>
      </tr>
      <tr>
        <td>Mengapa ada peringatan <em>"Data belum lengkap"</em> di halaman Statistik?</td>
        <td>Pada cakupan filter yang Anda pilih, masih ada penugasan unit-periode yang belum memiliki laporan <em>Terverifikasi</em>. Klik <em>Lihat daftar yang belum tersedia</em> untuk menindaklanjuti unit terkait.</td>
      </tr>
      <tr>
        <td>Apakah Pimpinan bisa menuliskan catatan revisi langsung di sistem?</td>
        <td>Hak penambahan catatan dan pengembalian revisi berada pada role <code>ADMIN</code> agar alur verifikasi tetap satu pintu dan tercatat rapi. Pimpinan dapat melihat seluruh catatan dan riwayat versi di menu <em>Laporan Unit</em>.</td>
      </tr>
      <tr>
        <td>Bagaimana memantau dokumen IAPT terpisah dari Data Kinerja Layanan Unit?</td>
        <td>Pada dropdown periode di <em>Dashboard</em>, <em>Laporan Unit</em>, maupun <em>Laporan Custom</em>, label periode diawali nama pengumpulannya (misal <code>Data Kinerja Layanan Unit · TW 3 / 2026</code> dan <code>Instrumen IAPT · Tahun 2026</code>) sehingga mudah difilter terpisah.</td>
      </tr>
    </tbody>
  </table>
"""
    return wrap_doc(theme, "Panduan Pimpinan SatuData", body)


def render_pdf(html_path: Path, pdf_path: Path) -> None:
    browser = EDGE_PATH if EDGE_PATH.exists() else CHROME_PATH
    if not browser.exists():
        raise FileNotFoundError("Neither Microsoft Edge nor Google Chrome was found.")
    uri = html_path.resolve().as_uri()
    cmd = [
        str(browser),
        "--headless",
        "--disable-gpu",
        "--no-pdf-header-footer",
        f"--print-to-pdf={pdf_path.resolve()}",
        uri,
    ]
    subprocess.run(cmd, check=True)


def main() -> None:
    OUT_DIR.mkdir(parents=True, exist_ok=True)
    TMP_HTML_DIR.mkdir(parents=True, exist_ok=True)
    logo_uri = logo_data_uri()

    specs = [
        ("Panduan-Admin-SatuData", build_admin_html(logo_uri)),
        ("Panduan-Operator-Unit-SatuData", build_unit_html(logo_uri)),
        ("Panduan-Pimpinan-SatuData", build_pimpinan_html(logo_uri)),
    ]

    for slug, content in specs:
        html_file = TMP_HTML_DIR / f"{slug}.html"
        pdf_file = OUT_DIR / f"{slug}.pdf"
        html_file.write_text(content, encoding="utf-8")
        render_pdf(html_file, pdf_file)
        print(f"Generated {pdf_file} ({pdf_file.stat().st_size} bytes)")


if __name__ == "__main__":
    main()
