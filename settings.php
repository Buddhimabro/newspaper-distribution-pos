<?php
include "connection.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
include "Main/settings_helper.php";
$biz = getBusinessSettings();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings | <?= htmlspecialchars($biz['business_name']) ?></title>
    <link rel="stylesheet" href="bootstrap.css">
    <link rel="stylesheet" href="home.css">
    <style>
        .settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 768px) { .settings-grid { grid-template-columns: 1fr; } }

        .logo-preview-area { display: flex; flex-direction: column; align-items: center; gap: 16px; padding: 30px; background: #f8fafc; border-radius: 16px; border: 2px dashed #e2e8f0; transition: all 0.3s; }
        .logo-preview-area:hover { border-color: #6366f1; background: #f5f3ff; }
        .logo-preview-area img { max-width: 200px; max-height: 200px; border-radius: 12px; object-fit: contain; }
        .logo-preview-area .placeholder { width: 120px; height: 120px; border-radius: 16px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; font-size: 40px; color: #94a3b8; }

        .upload-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 22px; background: linear-gradient(135deg, #6366f1, #4f46e5); color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: transform 0.15s, box-shadow 0.2s; }
        .upload-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(99,102,241,0.35); }
        .upload-hint { font-size: 12px; color: #94a3b8; text-align: center; }

        .name-input-group { display: flex; flex-direction: column; gap: 8px; }
        .name-input-group label { font-size: 13px; font-weight: 600; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; }
        .name-input-large { padding: 14px 18px; border: 1.5px solid #e2e8f0; border-radius: 12px; font-size: 20px; font-weight: 700; color: #1e293b; outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
        .name-input-large:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12); }

        .preview-card { background: #1e293b; border-radius: 16px; padding: 24px; color: #fff; text-align: center; }
        .preview-card img { max-width: 80px; max-height: 80px; border-radius: 10px; object-fit: contain; margin-bottom: 12px; }
        .preview-card .preview-name { font-size: 20px; font-weight: 800; letter-spacing: 1px; }
        .preview-label { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 8px; }

        .save-section { display: flex; justify-content: flex-end; gap: 12px; margin-top: 24px; }

        .toast { position: fixed; bottom: 30px; right: 30px; padding: 14px 24px; border-radius: 12px; color: #fff; font-size: 14px; font-weight: 600; z-index: 10000; opacity: 0; transform: translateY(20px); transition: all 0.3s; pointer-events: none; box-shadow: 0 8px 30px rgba(0,0,0,0.2); }
        .toast.show { opacity: 1; transform: translateY(0); }
        .toast-success { background: #16a34a; }
        .toast-error { background: #dc2626; }

        /* Print Header Customizer */
        .print-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        @media (max-width: 900px) { .print-grid { grid-template-columns: 1fr; } }

        .print-form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 18px; }
        .print-form-group label { font-size: 12px; font-weight: 600; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; }
        .print-form-group input, .print-form-group textarea {
            padding: 12px 16px; border: 1.5px solid #e2e8f0; border-radius: 10px; font-size: 14px;
            color: #1e293b; outline: none; transition: border-color 0.2s, box-shadow 0.2s; font-family: inherit;
        }
        .print-form-group input:focus, .print-form-group textarea:focus {
            border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
        }
        .print-form-group textarea { resize: vertical; min-height: 80px; }
        .print-form-group .field-hint { font-size: 11px; color: #94a3b8; margin-top: 2px; }

        /* Receipt Preview */
        .receipt-preview-wrapper { position: sticky; top: 24px; }
        .receipt-preview {
            background: #fff; border: 1px solid #e2e8f0; border-radius: 4px;
            width: 280px; margin: 0 auto; padding: 16px 12px; font-family: 'Courier New', monospace;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        }
        .receipt-preview .rp-shop-name { font-size: 16px; font-weight: bold; text-align: center; margin-bottom: 2px; }
        .receipt-preview .rp-sub { font-size: 10px; text-align: center; color: #555; }
        .receipt-preview .rp-divider { border-top: 1px dashed #999; margin: 8px 0; }
        .receipt-preview .rp-double-divider { border-top: 2px double #999; margin: 8px 0; }
        .receipt-preview .rp-info-row { display: flex; justify-content: space-between; font-size: 10px; padding: 1px 0; }
        .receipt-preview .rp-item-row { display: flex; justify-content: space-between; font-size: 10px; padding: 1px 0; }
        .receipt-preview .rp-total { display: flex; justify-content: space-between; font-size: 13px; font-weight: bold; padding: 4px 0; }
        .receipt-preview .rp-footer { font-size: 9px; text-align: center; margin-top: 8px; color: #555; }
        .receipt-preview-label { text-align: center; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 10px; font-weight: 600; }
    </style>
</head>
<body>
<div class="dashboard">
    <?php $currentPage = 'settings'; include "sidebar.php"; ?>

    <?php if (($_SESSION['role'] ?? 'operator') !== 'admin'): ?>
        <header class="topbar"><h1 class="topbar-title">Access Denied</h1></header>
        <main class="main-content"><p style="padding:30px;color:#f43f5e;font-size:18px;">You do not have permission to access this page.</p></main></div></body></html>
        <?php exit; endif; ?>

    <header class="topbar">
        <h1 class="topbar-title">⚙️ Business Settings</h1>
        <div class="topbar-right">
            <div class="topbar-user">
                <span>👤 <?= htmlspecialchars($_SESSION['username'] ?? 'User') ?></span>
                <a href="Main/logout.php" class="topbar-logout-btn">Logout</a>
            </div>
        </div>
    </header>
    <main class="main-content">

        <section class="card-section">
            <div class="card-header-tag">🏢 Business Identity</div>
            <form id="settingsForm" enctype="multipart/form-data">
                <div class="settings-grid">
                    <!-- LEFT: Logo -->
                    <div>
                        <div style="margin-bottom:16px;">
                            <label style="font-size:13px;font-weight:600;color:#475569;text-transform:uppercase;letter-spacing:0.5px;">Business Logo</label>
                        </div>
                        <div class="logo-preview-area" id="logoDropZone">
                            <img id="logoPreview" src="<?= htmlspecialchars($biz['business_logo']) ?>" alt="Business Logo" />
                            <input type="file" name="business_logo" id="logoFileInput" accept="image/*" style="display:none;" />
                            <button type="button" class="upload-btn" id="uploadTrigger">📁 Choose Logo</button>
                            <div class="upload-hint">PNG, JPG, GIF, WebP, SVG — Max 2MB<br>Recommended: Square, at least 200×200px</div>
                        </div>
                    </div>

                    <!-- RIGHT: Name + Preview -->
                    <div>
                        <div class="name-input-group" style="margin-bottom:30px;">
                            <label>Business Name</label>
                            <input type="text" name="business_name" id="businessNameInput" class="name-input-large" value="<?= htmlspecialchars($biz['business_name']) ?>" required />
                        </div>

                        <div class="preview-card" id="previewCard">
                            <div class="preview-label">Sidebar Preview</div>
                            <img id="previewLogo" src="<?= htmlspecialchars($biz['business_logo']) ?>" alt="Logo" />
                            <div class="preview-name" id="previewName"><?= htmlspecialchars($biz['business_name']) ?></div>
                        </div>
                    </div>
                </div>

                <div class="save-section">
                    <button type="submit" class="btn-primary" style="padding:12px 36px;font-size:15px;">💾 Save Settings</button>
                </div>
            </form>
        </section>

        <!-- CURRENT SETTINGS INFO -->
        <section class="card-section">
            <div class="card-header-tag">ℹ️ Info</div>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px;">
                <div style="padding:16px;background:#f8fafc;border-radius:12px;">
                    <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;letter-spacing:0.5px;margin-bottom:6px;">Current Logo Path</div>
                    <div style="font-size:13px;color:#475569;font-family:monospace;" id="infoLogoPath"><?= htmlspecialchars($biz['business_logo']) ?></div>
                </div>
                <div style="padding:16px;background:#f8fafc;border-radius:12px;">
                    <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;letter-spacing:0.5px;margin-bottom:6px;">Business Name</div>
                    <div style="font-size:13px;color:#475569;font-weight:600;" id="infoBusinessName"><?= htmlspecialchars($biz['business_name']) ?></div>
                </div>
                <div style="padding:16px;background:#f8fafc;border-radius:12px;">
                    <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;letter-spacing:0.5px;margin-bottom:6px;">Where It Appears</div>
                    <div style="font-size:13px;color:#475569;">Sidebar, Login Page, Print Headers</div>
                </div>
            </div>
        </section>

        <!-- PRINT HEADER CUSTOMIZER -->
        <section class="card-section">
            <div class="card-header-tag">🖨️ Print Header & Footer</div>
            <p style="color:#64748b;font-size:13px;margin-bottom:20px;">Customize what appears on your printed receipts and bill headers.</p>

            <form id="printHeaderForm">
                <div class="print-grid">
                    <!-- LEFT: Form Fields -->
                    <div>
                        <div class="print-form-group">
                            <label>Shop Name (Receipt Header)</label>
                            <input type="text" name="print_shop_name" id="pShopName" value="<?= htmlspecialchars($biz['print_shop_name']) ?>" />
                            <div class="field-hint">Main title on printed receipts — typically your business trading name</div>
                        </div>

                        <div class="print-form-group">
                            <label>Subtitle / Tagline</label>
                            <input type="text" name="print_subtitle" id="pSubtitle" value="<?= htmlspecialchars($biz['print_subtitle']) ?>" />
                            <div class="field-hint">Appears below the shop name, e.g. "Newspaper & Magazine Distribution"</div>
                        </div>

                        <div class="print-form-group">
                            <label>Address / Location</label>
                            <input type="text" name="print_address" id="pAddress" value="<?= htmlspecialchars($biz['print_address']) ?>" />
                            <div class="field-hint">Your business address or location line</div>
                        </div>

                        <div class="print-form-group">
                            <label>Phone Number</label>
                            <input type="text" name="print_phone" id="pPhone" value="<?= htmlspecialchars($biz['print_phone']) ?>" />
                            <div class="field-hint">Contact number shown on receipts</div>
                        </div>

                        <div class="print-form-group">
                            <label>Receipt Footer Message</label>
                            <textarea name="print_footer" id="pFooter" rows="3"><?= htmlspecialchars($biz['print_footer']) ?></textarea>
                            <div class="field-hint">Shown at the bottom of every receipt. Each line appears on a new line.</div>
                        </div>

                        <div class="print-form-group">
                            <label>Receipt Language</label>
                            <select name="print_language" id="pLanguage" style="padding:12px 16px;border:1.5px solid #e2e8f0;border-radius:10px;font-size:14px;color:#1e293b;outline:none;">
                                <option value="english" <?= ($biz['print_language'] === 'english') ? 'selected' : '' ?>>English</option>
                                <option value="sinhala" <?= ($biz['print_language'] === 'sinhala') ? 'selected' : '' ?>>සිංහල (Sinhala)</option>
                            </select>
                            <div class="field-hint">Controls all receipt labels — Invoice, Date, Qty, Total, Account Summary, etc.</div>
                        </div>

                        <div class="save-section">
                            <button type="submit" class="btn-primary" style="padding:12px 36px;font-size:15px;">💾 Save Print Header</button>
                        </div>
                    </div>

                    <!-- RIGHT: Live Receipt Preview -->
                    <div class="receipt-preview-wrapper">
                        <div class="receipt-preview-label">Live Receipt Preview</div>
                        <div class="receipt-preview">
                            <div class="rp-shop-name" id="rpShopName"><?= htmlspecialchars($biz['print_shop_name']) ?></div>
                            <div class="rp-sub" id="rpSubtitle"><?= htmlspecialchars($biz['print_subtitle']) ?></div>
                            <div class="rp-sub" id="rpAddress"><?= htmlspecialchars($biz['print_address']) ?></div>
                            <div class="rp-sub" id="rpPhone">Tel: <span id="rpPhoneVal"><?= htmlspecialchars($biz['print_phone']) ?></span></div>
                            <div class="rp-divider"></div>
                            <div class="rp-info-row"><span>Invoice #:</span><span>INV-20250101-0001</span></div>
                            <div class="rp-info-row"><span>Date:</span><span><?= date('Y-m-d') ?></span></div>
                            <div class="rp-info-row"><span>Dealer:</span><span>Sample Dealer</span></div>
                            <div class="rp-double-divider"></div>
                            <div class="rp-item-row"><span>Daily Mirror</span><span>×5 = 250.00</span></div>
                            <div class="rp-item-row"><span>Lankadeepa</span><span>×10 = 400.00</span></div>
                            <div class="rp-item-row"><span>Sunday Times</span><span>×3 = 360.00</span></div>
                            <div class="rp-double-divider"></div>
                            <div class="rp-total"><span>TOTAL:</span><span>Rs. 1,010.00</span></div>
                            <div class="rp-double-divider"></div>
                            <div class="rp-footer" id="rpFooter"><?= nl2br(htmlspecialchars($biz['print_footer'])) ?></div>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <div class="toast" id="toast"></div>
    </main>
</div>

<script>
function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'toast toast-' + type + ' show';
    setTimeout(() => t.classList.remove('show'), 3000);
}

// Live preview — name
document.getElementById('businessNameInput').addEventListener('input', function() {
    document.getElementById('previewName').textContent = this.value || 'Business Name';
});

// Logo file picker
document.getElementById('uploadTrigger').addEventListener('click', function() {
    document.getElementById('logoFileInput').click();
});

// Drag & drop
const dropZone = document.getElementById('logoDropZone');
dropZone.addEventListener('dragover', function(e) {
    e.preventDefault();
    this.style.borderColor = '#6366f1';
    this.style.background = '#f5f3ff';
});
dropZone.addEventListener('dragleave', function() {
    this.style.borderColor = '#e2e8f0';
    this.style.background = '#f8fafc';
});
dropZone.addEventListener('drop', function(e) {
    e.preventDefault();
    this.style.borderColor = '#e2e8f0';
    this.style.background = '#f8fafc';
    if (e.dataTransfer.files.length > 0) {
        document.getElementById('logoFileInput').files = e.dataTransfer.files;
        previewFile(e.dataTransfer.files[0]);
    }
});

// Preview selected file
document.getElementById('logoFileInput').addEventListener('change', function() {
    if (this.files.length > 0) {
        previewFile(this.files[0]);
    }
});

function previewFile(file) {
    if (!file.type.startsWith('image/')) {
        showToast('Please select an image file', 'error');
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        showToast('File too large. Max 2MB', 'error');
        return;
    }
    const reader = new FileReader();
    reader.onload = function(e) {
        document.getElementById('logoPreview').src = e.target.result;
        document.getElementById('previewLogo').src = e.target.result;
    };
    reader.readAsDataURL(file);
}

// Save settings
document.getElementById('settingsForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    
    fetch('Main/update_settings.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                showToast('Settings saved! Refresh other pages to see changes.');
                document.getElementById('infoBusinessName').textContent = fd.get('business_name');
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(() => showToast('Connection error', 'error'));
});

// ===================== PRINT HEADER LIVE PREVIEW =====================
document.getElementById('pShopName').addEventListener('input', function() {
    document.getElementById('rpShopName').textContent = this.value || 'Shop Name';
});
document.getElementById('pSubtitle').addEventListener('input', function() {
    document.getElementById('rpSubtitle').textContent = this.value || 'Tagline';
});
document.getElementById('pAddress').addEventListener('input', function() {
    document.getElementById('rpAddress').textContent = this.value || 'Address';
});
document.getElementById('pPhone').addEventListener('input', function() {
    document.getElementById('rpPhoneVal').textContent = this.value || '0XX-XXXXXXX';
});
document.getElementById('pFooter').addEventListener('input', function() {
    document.getElementById('rpFooter').innerHTML = (this.value || 'Footer message').replace(/\n/g, '<br>');
});

// Save print header
document.getElementById('printHeaderForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);

    fetch('Main/update_settings.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                showToast('Print header saved! Changes apply to new receipts.');
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(() => showToast('Connection error', 'error'));
});
</script>
</body>
</html>
