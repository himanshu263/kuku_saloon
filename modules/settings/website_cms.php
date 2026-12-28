<?php
$pageTitle = 'Website CMS & Designer';
include dirname(__DIR__, 2) . '/admin/_header.php';
require_once dirname(__DIR__, 2) . '/includes/website_cms_helper.php';

if (!isAdminOrAbove($role)) {
    echo '<div class="card" style="max-width:520px;margin:40px auto"><div class="card-body" style="text-align:center;padding:32px"><i class="fas fa-lock" style="font-size:32px;color:var(--danger);margin-bottom:12px"></i><h3>Access Denied</h3><p style="color:var(--muted)">Only Owners and Super Admins can customize the public website.</p></div></div>';
    include dirname(__DIR__, 2) . '/admin/_footer.php';
    exit;
}

$cmsConfig = getWebsiteCmsConfig($pdo, $companyName);
$presets   = getWebsiteCmsPresets();
$liveUrl   = APP_BASE . 'website.php';
?>
<style>
  .cms-shell { display:grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr); gap:18px; align-items:start; }
  @media (max-width: 1180px) { .cms-shell { grid-template-columns: 1fr; } }
  .cms-topbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:16px; }
  .cms-tabs { display:flex; flex-wrap:wrap; gap:6px; border-bottom:1px solid var(--border); padding-bottom:10px; margin-bottom:16px; }
  .cms-tab { padding:7px 13px; border-radius:8px; border:1px solid var(--border); background:var(--surface2); color:var(--text); font-size:12.5px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:all .15s; }
  .cms-tab.active { background:var(--primary); color:#fff; border-color:var(--primary); }
  .cms-pane { display:none; }
  .cms-pane.active { display:block; }

  .preset-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:10px; margin-bottom:16px; }
  .preset-card { border:2px solid var(--border); border-radius:12px; padding:10px; cursor:pointer; background:var(--surface); transition:all .15s; text-align:left; }
  .preset-card:hover { border-color:var(--primary); transform:translateY(-1px); }
  .preset-card.active { border-color:var(--primary); box-shadow:0 0 0 3px rgba(184,134,11,.18); }
  .preset-swatches { display:flex; gap:5px; margin-bottom:8px; }
  .preset-swatch { width:20px; height:20px; border-radius:6px; border:1px solid rgba(0,0,0,.12); }

  .color-row { display:grid; grid-template-columns:repeat(auto-fill, minmax(165px, 1fr)); gap:12px; }
  .color-pick { display:flex; align-items:center; gap:8px; border:1px solid var(--border); border-radius:9px; padding:5px 8px; background:var(--surface2); }
  .color-pick input[type="color"] { width:30px; height:26px; border:none; background:none; cursor:pointer; padding:0; }
  .color-pick input[type="text"] { border:none; background:transparent; color:var(--text); font-size:12.5px; font-family:monospace; width:100%; outline:none; }

  .sec-row { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 12px; border:1px solid var(--border); border-radius:10px; background:var(--surface); margin-bottom:8px; }
  .sec-row-left { display:flex; align-items:center; gap:10px; }
  .sec-row-actions { display:flex; align-items:center; gap:6px; }
  .switch { position:relative; display:inline-block; width:40px; height:22px; flex-shrink:0; }
  .switch input { opacity:0; width:0; height:0; }
  .slider { position:absolute; cursor:pointer; inset:0; background:var(--border); border-radius:22px; transition:.2s; }
  .slider:before { position:absolute; content:""; height:16px; width:16px; left:3px; bottom:3px; background:#fff; border-radius:50%; transition:.2s; }
  .switch input:checked + .slider { background:var(--primary); }
  .switch input:checked + .slider:before { transform:translateX(18px); }

  .repeat-item { border:1px solid var(--border); border-radius:10px; padding:12px; background:var(--surface2); margin-bottom:10px; position:relative; }
  .gallery-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(170px, 1fr)); gap:12px; margin-top:12px; }
  .gallery-item { border:1px solid var(--border); border-radius:10px; overflow:hidden; background:var(--surface); }
  .gallery-item img { width:100%; height:115px; object-fit:cover; display:block; background:var(--surface2); }
  .gallery-item-body { padding:8px; display:flex; flex-direction:column; gap:6px; }

  .preview-wrap { position:sticky; top:76px; }
  .preview-toolbar { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:10px 14px; border-bottom:1px solid var(--border); }
  .preview-frame-box { background:#111318; padding:10px; display:flex; justify-content:center; min-height:620px; border-radius:0 0 14px 14px; }
  .preview-frame { width:100%; height:640px; border:1px solid var(--border); border-radius:10px; background:#fff; transition:width .25s ease; }
  .preview-frame.mobile { width:390px; }
  .preview-frame.tablet { width:768px; }
</style>

<div class="cms-topbar">
  <div>
    <h2 style="font-family:'Playfair Display',serif; color:var(--primary); margin:0; font-size:26px">
      <i class="fas fa-palette"></i> Website CMS & Designer
    </h2>
    <p style="color:var(--muted); margin:2px 0 0; font-size:13px">
      Design your public salon website, customize themes, sections, gallery, reviews, and publish live.
    </p>
  </div>
  <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center">
    <button type="button" class="btn btn-outline btn-sm" onclick="resetCms()">
      <i class="fas fa-rotate-left"></i> Reset Default
    </button>
    <a href="<?= htmlspecialchars($liveUrl) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">
      <i class="fas fa-arrow-up-right-from-square"></i> Open Live Site
    </a>
    <button type="button" class="btn btn-primary btn-sm" id="btn-save-cms" onclick="saveCms()">
      <i class="fas fa-floppy-disk"></i> Save & Publish
    </button>
  </div>
</div>

<div class="cms-shell">
  <!-- LEFT: EDITOR -->
  <div class="card">
    <div class="card-body">
      <div class="cms-tabs" role="tablist">
        <button type="button" class="cms-tab active" data-tab="theme" onclick="switchCmsTab('theme', this)"><i class="fas fa-swatchbook"></i> Theme & Brand</button>
        <button type="button" class="cms-tab" data-tab="hero" onclick="switchCmsTab('hero', this)"><i class="fas fa-image"></i> Hero & About</button>
        <button type="button" class="cms-tab" data-tab="sections" onclick="switchCmsTab('sections', this)"><i class="fas fa-layer-group"></i> Sections & Layout</button>
        <button type="button" class="cms-tab" data-tab="gallery" onclick="switchCmsTab('gallery', this)"><i class="fas fa-images"></i> Gallery</button>
        <button type="button" class="cms-tab" data-tab="reviews" onclick="switchCmsTab('reviews', this)"><i class="fas fa-comments"></i> Reviews & FAQ</button>
        <button type="button" class="cms-tab" data-tab="seo" onclick="switchCmsTab('seo', this)"><i class="fas fa-globe"></i> Social & SEO</button>
      </div>

      <!-- TAB 1: THEME & BRAND -->
      <div class="cms-pane active" id="pane-theme">
        <div style="font-weight:700; font-size:13px; margin-bottom:8px">One-Click Design Presets</div>
        <div class="preset-grid" id="preset-grid"></div>

        <div style="font-weight:700; font-size:13px; margin:14px 0 8px">Color Palette</div>
        <div class="color-row">
          <div class="form-group">
            <label class="form-label">Primary Accent</label>
            <div class="color-pick">
              <input type="color" id="c-primary" onchange="syncColor('primary_color', this.value)">
              <input type="text" id="t-primary" oninput="syncColorText('primary_color', this.value)">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Gold / Secondary</label>
            <div class="color-pick">
              <input type="color" id="c-gold" onchange="syncColor('gold_color', this.value)">
              <input type="text" id="t-gold" oninput="syncColorText('gold_color', this.value)">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Light Background</label>
            <div class="color-pick">
              <input type="color" id="c-bg-light" onchange="syncColor('bg_light', this.value)">
              <input type="text" id="t-bg-light" oninput="syncColorText('bg_light', this.value)">
            </div>
          </div>
          <div class="form-group">
            <label class="form-label">Dark Background</label>
            <div class="color-pick">
              <input type="color" id="c-bg-dark" onchange="syncColor('bg_dark', this.value)">
              <input type="text" id="t-bg-dark" oninput="syncColorText('bg_dark', this.value)">
            </div>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:12px">
          <div class="form-group">
            <label class="form-label">Heading Font</label>
            <select class="form-control" id="f-heading-font">
              <option value="Cormorant Garamond">Cormorant Garamond (Editorial)</option>
              <option value="Playfair Display">Playfair Display (Classic Luxury)</option>
              <option value="Cinzel">Cinzel (Regal Serif)</option>
              <option value="Plus Jakarta Sans">Plus Jakarta Sans (Modern)</option>
              <option value="Poppins">Poppins (Clean Geometric)</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Body Font</label>
            <select class="form-control" id="f-body-font">
              <option value="Plus Jakarta Sans">Plus Jakarta Sans</option>
              <option value="Inter">Inter</option>
              <option value="DM Sans">DM Sans</option>
              <option value="Poppins">Poppins</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Default Mode</label>
            <select class="form-control" id="f-default-mode">
              <option value="light">Light Mode</option>
              <option value="dark">Dark Mode</option>
            </select>
          </div>
          <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:22px">
            <label class="switch">
              <input type="checkbox" id="f-allow-toggle">
              <span class="slider"></span>
            </label>
            <span style="font-size:13px; font-weight:600">Allow visitor Light/Dark toggle</span>
          </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:12px">
          <div class="form-group">
            <label class="form-label">Brand Tagline (Navbar & Footer)</label>
            <input class="form-control" id="f-brand-tagline" placeholder="Salon · Spa · Wellness">
          </div>
          <div class="form-group">
            <label class="form-label">Custom Copyright Text (optional)</label>
            <input class="form-control" id="f-copyright" placeholder="Leave blank for auto">
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Footer About Text</label>
            <textarea class="form-control" id="f-footer-about" rows="2"></textarea>
          </div>
        </div>
      </div>

      <!-- TAB 2: HERO & ABOUT -->
      <div class="cms-pane" id="pane-hero">
        <div style="font-weight:700; font-size:13.5px; margin-bottom:10px; color:var(--primary)">Hero Banner</div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px">
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Hero Badge Text</label>
            <input class="form-control" id="h-badge">
          </div>
          <div class="form-group">
            <label class="form-label">Headline Line 1</label>
            <input class="form-control" id="h-line1">
          </div>
          <div class="form-group">
            <label class="form-label">Headline Highlight (Line 2)</label>
            <input class="form-control" id="h-accent">
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Hero Subheadline / Description</label>
            <textarea class="form-control" id="h-lead" rows="2"></textarea>
          </div>
          <div class="form-group">
            <label class="form-label">Primary Button Text</label>
            <input class="form-control" id="h-cta1-text">
          </div>
          <div class="form-group">
            <label class="form-label">Primary Button Link</label>
            <input class="form-control" id="h-cta1-url">
          </div>
          <div class="form-group">
            <label class="form-label">Secondary Button Text</label>
            <input class="form-control" id="h-cta2-text">
          </div>
          <div class="form-group">
            <label class="form-label">Secondary Button Link</label>
            <input class="form-control" id="h-cta2-url">
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Hero Background Image</label>
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap">
              <input class="form-control" id="h-bg-image" placeholder="Default background" style="flex:1; min-width:180px">
              <input type="file" id="upload-hero-input" accept="image/*" style="display:none" onchange="uploadCmsImage(this, 'hero_bg', 'h-bg-image')">
              <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('upload-hero-input').click()"><i class="fas fa-upload"></i> Upload</button>
              <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('h-bg-image').value=''"><i class="fas fa-xmark"></i></button>
            </div>
          </div>
          <div class="form-group" style="grid-column:span 2; display:flex; align-items:center; gap:10px">
            <label class="switch">
              <input type="checkbox" id="h-show-stats">
              <span class="slider"></span>
            </label>
            <span style="font-size:13px; font-weight:600">Show Hero Stats Cards (Services, Branches, Booking)</span>
          </div>
        </div>

        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0">
        <div style="font-weight:700; font-size:13.5px; margin-bottom:10px; color:var(--primary)">About Us Section</div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px">
          <div class="form-group">
            <label class="form-label">Eyebrow Label</label>
            <input class="form-control" id="a-eyebrow">
          </div>
          <div class="form-group">
            <label class="form-label">Section Title</label>
            <input class="form-control" id="a-title">
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Subtitle</label>
            <input class="form-control" id="a-subtitle">
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">Story / Description</label>
            <textarea class="form-control" id="a-desc" rows="3"></textarea>
          </div>
          <div class="form-group" style="grid-column:span 2">
            <label class="form-label">About Section Image (optional)</label>
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap">
              <input class="form-control" id="a-image" placeholder="Optional studio photo" style="flex:1; min-width:180px">
              <input type="file" id="upload-about-input" accept="image/*" style="display:none" onchange="uploadCmsImage(this, 'about_img', 'a-image')">
              <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('upload-about-input').click()"><i class="fas fa-upload"></i> Upload</button>
              <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('a-image').value=''"><i class="fas fa-xmark"></i></button>
            </div>
          </div>
        </div>
      </div>

      <!-- TAB 3: SECTIONS & LAYOUT -->
      <div class="cms-pane" id="pane-sections">
        <div style="font-size:12.5px; color:var(--muted); margin-bottom:12px">
          Toggle sections On/Off and use arrows to change their display order on the live website. Tip: Turn off <strong>ERP Modules</strong> and <strong>Login Portals</strong> for a pure customer-facing website.
        </div>
        <div id="sections-list"></div>

        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0">
        <div style="font-weight:700; font-size:13.5px; margin-bottom:10px; color:var(--primary)">Section Headings</div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px">
          <div class="form-group"><label class="form-label">Services Title</label><input class="form-control" id="st-services-title"></div>
          <div class="form-group"><label class="form-label">Packages Title</label><input class="form-control" id="st-packages-title"></div>
          <div class="form-group"><label class="form-label">Gallery Title</label><input class="form-control" id="st-gallery-title"></div>
          <div class="form-group"><label class="form-label">Testimonials Title</label><input class="form-control" id="st-testimonials-title"></div>
          <div class="form-group"><label class="form-label">Branches Title</label><input class="form-control" id="st-branches-title"></div>
          <div class="form-group"><label class="form-label">FAQ Title</label><input class="form-control" id="st-faq-title"></div>
        </div>
      </div>

      <!-- TAB 4: GALLERY -->
      <div class="cms-pane" id="pane-gallery">
        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap">
          <div>
            <div style="font-weight:700; font-size:13.5px">Lookbook & Studio Gallery</div>
            <div style="font-size:12px; color:var(--muted)">Upload photos of haircuts, styling, spa rooms, or transformations. Enable the <strong>Gallery</strong> section in Sections & Layout to show it.</div>
          </div>
          <div>
            <input type="file" id="upload-gallery-input" accept="image/*" style="display:none" onchange="uploadGalleryPhoto(this)">
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('upload-gallery-input').click()">
              <i class="fas fa-plus"></i> Add Photo
            </button>
          </div>
        </div>
        <div class="gallery-grid" id="gallery-grid"></div>
      </div>

      <!-- TAB 5: REVIEWS & FAQ -->
      <div class="cms-pane" id="pane-reviews">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px">
          <div style="font-weight:700; font-size:13.5px; color:var(--primary)">Client Testimonials</div>
          <button type="button" class="btn btn-outline btn-xs" onclick="addTestimonial()"><i class="fas fa-plus"></i> Add Review</button>
        </div>
        <div id="testimonials-list"></div>

        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px">
          <div style="font-weight:700; font-size:13.5px; color:var(--primary)">Frequently Asked Questions</div>
          <button type="button" class="btn btn-outline btn-xs" onclick="addFaq()"><i class="fas fa-plus"></i> Add FAQ</button>
        </div>
        <div id="faqs-list"></div>
      </div>

      <!-- TAB 6: SOCIAL & SEO -->
      <div class="cms-pane" id="pane-seo">
        <div style="font-weight:700; font-size:13.5px; margin-bottom:10px; color:var(--primary)">Social Links & WhatsApp</div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px">
          <div class="form-group"><label class="form-label">Instagram URL</label><input class="form-control" id="s-instagram" placeholder="https://instagram.com/..."></div>
          <div class="form-group"><label class="form-label">Facebook URL</label><input class="form-control" id="s-facebook" placeholder="https://facebook.com/..."></div>
          <div class="form-group"><label class="form-label">YouTube URL</label><input class="form-control" id="s-youtube" placeholder="https://youtube.com/..."></div>
          <div class="form-group"><label class="form-label">Google Maps Link</label><input class="form-control" id="s-maps" placeholder="https://maps.google.com/..."></div>
          <div class="form-group"><label class="form-label">WhatsApp Number (with country code)</label><input class="form-control" id="s-whatsapp" placeholder="919876543210"></div>
          <div class="form-group" style="display:flex; align-items:center; gap:10px; padding-top:22px">
            <label class="switch">
              <input type="checkbox" id="s-show-wa">
              <span class="slider"></span>
            </label>
            <span style="font-size:13px; font-weight:600">Show Floating WhatsApp Button</span>
          </div>
        </div>

        <hr style="border:none; border-top:1px solid var(--border); margin:16px 0">
        <div style="font-weight:700; font-size:13.5px; margin-bottom:10px; color:var(--primary)">SEO & Custom CSS</div>
        <div class="form-group">
          <label class="form-label">SEO Page Title</label>
          <input class="form-control" id="seo-title">
        </div>
        <div class="form-group" style="margin-top:10px">
          <label class="form-label">SEO Meta Description</label>
          <textarea class="form-control" id="seo-desc" rows="2"></textarea>
        </div>
        <div class="form-group" style="margin-top:10px">
          <label class="form-label">Custom CSS (Advanced)</label>
          <textarea class="form-control" id="seo-css" rows="4" style="font-family:monospace; font-size:12px" placeholder=".hero h1 { letter-spacing: -0.02em; }"></textarea>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT: LIVE PREVIEW -->
  <div class="card preview-wrap">
    <div class="preview-toolbar">
      <div style="display:flex; align-items:center; gap:8px">
        <span style="width:9px; height:9px; border-radius:50%; background:#10b981; display:inline-block"></span>
        <strong style="font-size:13px">Live Website Preview</strong>
      </div>
      <div style="display:flex; gap:6px">
        <button type="button" class="btn btn-outline btn-xs" onclick="setPreviewSize('desktop')" title="Desktop"><i class="fas fa-desktop"></i></button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setPreviewSize('tablet')" title="Tablet"><i class="fas fa-tablet-screen-button"></i></button>
        <button type="button" class="btn btn-outline btn-xs" onclick="setPreviewSize('mobile')" title="Mobile"><i class="fas fa-mobile-screen-button"></i></button>
        <button type="button" class="btn btn-outline btn-xs" onclick="reloadPreview()" title="Refresh Preview"><i class="fas fa-rotate"></i></button>
      </div>
    </div>
    <div class="preview-frame-box">
      <iframe id="cms-preview-frame" class="preview-frame" src="<?= htmlspecialchars($liveUrl) ?>?cms_preview=1" title="Website Live Preview"></iframe>
    </div>
  </div>
</div>

<script>
const APP_BASE_PATH = <?= json_encode(APP_BASE) ?>;
const LIVE_URL = <?= json_encode($liveUrl) ?>;
const CMS_PRESETS = <?= json_encode($presets) ?>;
let cmsConfig = <?= json_encode($cmsConfig) ?>;

const SECTION_META = {
  about:        { label: 'About Us / Our Story',        icon: 'fa-sparkles' },
  services:     { label: 'Live Services Menu',          icon: 'fa-scissors' },
  packages:     { label: 'Packages & Memberships',      icon: 'fa-gift' },
  gallery:      { label: 'Lookbook / Photo Gallery',    icon: 'fa-images' },
  testimonials: { label: 'Client Testimonials',         icon: 'fa-star' },
  portals:      { label: 'Customer Public Portals',     icon: 'fa-compass' },
  branches:     { label: 'Our Studio Branches',         icon: 'fa-location-dot' },
  faq:          { label: 'FAQ / Common Questions',      icon: 'fa-circle-question' },
  modules:      { label: 'ERP Modules Showcase',        icon: 'fa-cubes' },
  logins:       { label: 'Staff & Admin Login Portals', icon: 'fa-key' }
};

function switchCmsTab(tabId, btn) {
  document.querySelectorAll('.cms-tab').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.cms-pane').forEach(p => p.classList.remove('active'));
  if (btn) btn.classList.add('active');
  const pane = document.getElementById('pane-' + tabId);
  if (pane) pane.classList.add('active');
}

function setPreviewSize(mode) {
  const f = document.getElementById('cms-preview-frame');
  f.classList.remove('mobile', 'tablet');
  if (mode === 'mobile') f.classList.add('mobile');
  if (mode === 'tablet') f.classList.add('tablet');
}

function reloadPreview() {
  const f = document.getElementById('cms-preview-frame');
  f.src = LIVE_URL + '?cms_preview=' + Date.now();
}

function renderPresets() {
  const grid = document.getElementById('preset-grid');
  grid.innerHTML = Object.entries(CMS_PRESETS).map(([key, p]) => {
    const active = cmsConfig.theme.preset === key ? 'active' : '';
    return `
      <button type="button" class="preset-card ${active}" onclick="applyPreset('${key}')">
        <div class="preset-swatches">
          <span class="preset-swatch" style="background:${p.primary_color}"></span>
          <span class="preset-swatch" style="background:${p.gold_color}"></span>
          <span class="preset-swatch" style="background:${p.bg_light}"></span>
          <span class="preset-swatch" style="background:${p.bg_dark}"></span>
        </div>
        <div style="font-size:12.5px; font-weight:700; color:var(--text)">${p.label}</div>
        <div style="font-size:11px; color:var(--muted)">${p.heading_font}</div>
      </button>
    `;
  }).join('');
}

function applyPreset(key) {
  const p = CMS_PRESETS[key];
  if (!p) return;
  cmsConfig.theme.preset        = key;
  cmsConfig.theme.primary_color = p.primary_color;
  cmsConfig.theme.gold_color    = p.gold_color;
  cmsConfig.theme.bg_light      = p.bg_light;
  cmsConfig.theme.surface_light = p.surface_light;
  cmsConfig.theme.bg_dark       = p.bg_dark;
  cmsConfig.theme.surface_dark  = p.surface_dark;
  cmsConfig.theme.default_mode  = p.default_mode;
  cmsConfig.theme.heading_font  = p.heading_font;
  cmsConfig.theme.body_font     = p.body_font;
  populateForm();
  showToast('Applied "' + p.label + '" preset — click Save & Publish to update live site.', 'info');
}

function syncColor(field, val) {
  cmsConfig.theme[field] = val;
  const map = { primary_color: 't-primary', gold_color: 't-gold', bg_light: 't-bg-light', bg_dark: 't-bg-dark' };
  if (map[field]) document.getElementById(map[field]).value = val;
}
function syncColorText(field, val) {
  if (/^#[0-9a-fA-F]{6}$/.test(val)) {
    cmsConfig.theme[field] = val;
    const map = { primary_color: 'c-primary', gold_color: 'c-gold', bg_light: 'c-bg-light', bg_dark: 'c-bg-dark' };
    if (map[field]) document.getElementById(map[field]).value = val;
  }
}

function renderSections() {
  const list = document.getElementById('sections-list');
  const order = cmsConfig.sections_order || Object.keys(SECTION_META);
  const enabled = cmsConfig.sections_enabled || {};

  list.innerHTML = order.map((key, idx) => {
    const meta = SECTION_META[key] || { label: key, icon: 'fa-cube' };
    const checked = enabled[key] !== false ? 'checked' : '';
    return `
      <div class="sec-row">
        <div class="sec-row-left">
          <i class="fas ${meta.icon}" style="color:var(--primary); width:18px; text-align:center"></i>
          <div>
            <div style="font-size:13px; font-weight:700">${meta.label}</div>
            <div style="font-size:11px; color:var(--muted)">Section ID: #${key}</div>
          </div>
        </div>
        <div class="sec-row-actions">
          <button type="button" class="btn btn-outline btn-xs" onclick="moveSection(${idx}, -1)" ${idx === 0 ? 'disabled' : ''} title="Move Up"><i class="fas fa-arrow-up"></i></button>
          <button type="button" class="btn btn-outline btn-xs" onclick="moveSection(${idx}, 1)" ${idx === order.length - 1 ? 'disabled' : ''} title="Move Down"><i class="fas fa-arrow-down"></i></button>
          <label class="switch" title="Show/Hide Section">
            <input type="checkbox" ${checked} onchange="cmsConfig.sections_enabled['${key}'] = this.checked">
            <span class="slider"></span>
          </label>
        </div>
      </div>
    `;
  }).join('');
}

function moveSection(idx, dir) {
  const order = cmsConfig.sections_order;
  const target = idx + dir;
  if (target < 0 || target >= order.length) return;
  [order[idx], order[target]] = [order[target], order[idx]];
  renderSections();
}

function renderGallery() {
  const grid = document.getElementById('gallery-grid');
  const items = cmsConfig.gallery || [];
  if (!items.length) {
    grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:28px; border:1px dashed var(--border); border-radius:10px; color:var(--muted); font-size:13px">No gallery photos yet. Click <strong>Add Photo</strong> to upload lookbook images.</div>';
    return;
  }
  grid.innerHTML = items.map((item, idx) => `
    <div class="gallery-item">
      <img src="${APP_BASE_PATH}${escHtml(item.image)}" alt="">
      <div class="gallery-item-body">
        <input class="form-control" style="font-size:12px; padding:5px 8px" placeholder="Caption" value="${escHtml(item.caption || '')}" oninput="cmsConfig.gallery[${idx}].caption = this.value">
        <div style="display:flex; gap:6px">
          <input class="form-control" style="font-size:11.5px; padding:4px 8px" placeholder="Tag (e.g. Hair)" value="${escHtml(item.tag || '')}" oninput="cmsConfig.gallery[${idx}].tag = this.value">
          <button type="button" class="btn btn-outline btn-xs" style="color:var(--danger)" onclick="cmsConfig.gallery.splice(${idx},1); renderGallery()" title="Remove"><i class="fas fa-trash"></i></button>
        </div>
      </div>
    </div>
  `).join('');
}

function renderTestimonials() {
  const el = document.getElementById('testimonials-list');
  const items = cmsConfig.testimonials || [];
  el.innerHTML = items.map((t, idx) => `
    <div class="repeat-item">
      <div style="display:grid; grid-template-columns:1fr 1fr 90px auto; gap:8px; margin-bottom:8px">
        <input class="form-control" placeholder="Client Name" value="${escHtml(t.name || '')}" oninput="cmsConfig.testimonials[${idx}].name = this.value">
        <input class="form-control" placeholder="Role / Service" value="${escHtml(t.role || '')}" oninput="cmsConfig.testimonials[${idx}].role = this.value">
        <select class="form-control" onchange="cmsConfig.testimonials[${idx}].rating = Number(this.value)">
          ${[5,4,3,2,1].map(r => `<option value="${r}" ${Number(t.rating)===r?'selected':''}>${r} ★</option>`).join('')}
        </select>
        <button type="button" class="btn btn-outline btn-xs" style="color:var(--danger)" onclick="cmsConfig.testimonials.splice(${idx},1); renderTestimonials()"><i class="fas fa-trash"></i></button>
      </div>
      <textarea class="form-control" rows="2" placeholder="Review quote..." oninput="cmsConfig.testimonials[${idx}].quote = this.value">${escHtml(t.quote || '')}</textarea>
    </div>
  `).join('');
}

function addTestimonial() {
  cmsConfig.testimonials = cmsConfig.testimonials || [];
  cmsConfig.testimonials.push({ name: 'Happy Client', role: 'Guest', rating: 5, quote: 'Amazing service and relaxing atmosphere!' });
  renderTestimonials();
}

function renderFaqs() {
  const el = document.getElementById('faqs-list');
  const items = cmsConfig.faqs || [];
  el.innerHTML = items.map((f, idx) => `
    <div class="repeat-item">
      <div style="display:flex; gap:8px; margin-bottom:8px">
        <input class="form-control" placeholder="Question" value="${escHtml(f.question || '')}" oninput="cmsConfig.faqs[${idx}].question = this.value">
        <button type="button" class="btn btn-outline btn-xs" style="color:var(--danger)" onclick="cmsConfig.faqs.splice(${idx},1); renderFaqs()"><i class="fas fa-trash"></i></button>
      </div>
      <textarea class="form-control" rows="2" placeholder="Answer..." oninput="cmsConfig.faqs[${idx}].answer = this.value">${escHtml(f.answer || '')}</textarea>
    </div>
  `).join('');
}

function addFaq() {
  cmsConfig.faqs = cmsConfig.faqs || [];
  cmsConfig.faqs.push({ question: 'What are your salon hours?', answer: 'We are open daily. Check our Branches section below for exact timings.' });
  renderFaqs();
}

function populateForm() {
  renderPresets();
  const t = cmsConfig.theme || {};
  document.getElementById('c-primary').value  = t.primary_color || '#b8860b';
  document.getElementById('t-primary').value  = t.primary_color || '#b8860b';
  document.getElementById('c-gold').value     = t.gold_color || '#d4af37';
  document.getElementById('t-gold').value     = t.gold_color || '#d4af37';
  document.getElementById('c-bg-light').value = t.bg_light || '#f7f5f0';
  document.getElementById('t-bg-light').value = t.bg_light || '#f7f5f0';
  document.getElementById('c-bg-dark').value  = t.bg_dark || '#0c0e13';
  document.getElementById('t-bg-dark').value  = t.bg_dark || '#0c0e13';
  document.getElementById('f-heading-font').value = t.heading_font || 'Cormorant Garamond';
  document.getElementById('f-body-font').value    = t.body_font || 'Plus Jakarta Sans';
  document.getElementById('f-default-mode').value = t.default_mode || 'light';
  document.getElementById('f-allow-toggle').checked = t.allow_theme_toggle !== false;

  const b = cmsConfig.branding || {};
  document.getElementById('f-brand-tagline').value = b.brand_tagline || '';
  document.getElementById('f-copyright').value     = b.copyright_text || '';
  document.getElementById('f-footer-about').value  = b.footer_about || '';

  const h = cmsConfig.hero || {};
  document.getElementById('h-badge').value      = h.badge_text || '';
  document.getElementById('h-line1').value      = h.headline_line1 || '';
  document.getElementById('h-accent').value     = h.headline_accent || '';
  document.getElementById('h-lead').value       = h.lead_text || '';
  document.getElementById('h-cta1-text').value  = h.cta_primary_text || '';
  document.getElementById('h-cta1-url').value   = h.cta_primary_url || '';
  document.getElementById('h-cta2-text').value  = h.cta_sec_text || '';
  document.getElementById('h-cta2-url').value   = h.cta_sec_url || '';
  document.getElementById('h-bg-image').value   = h.bg_image || '';
  document.getElementById('h-show-stats').checked = h.show_stats !== false;

  const a = cmsConfig.about || {};
  document.getElementById('a-eyebrow').value  = a.eyebrow || '';
  document.getElementById('a-title').value    = a.title || '';
  document.getElementById('a-subtitle').value = a.subtitle || '';
  document.getElementById('a-desc').value     = a.description || '';
  document.getElementById('a-image').value    = a.image || '';

  const st = cmsConfig.section_titles || {};
  document.getElementById('st-services-title').value     = st.services_title || '';
  document.getElementById('st-packages-title').value     = st.packages_title || '';
  document.getElementById('st-gallery-title').value      = st.gallery_title || '';
  document.getElementById('st-testimonials-title').value = st.testimonials_title || '';
  document.getElementById('st-branches-title').value     = st.branches_title || '';
  document.getElementById('st-faq-title').value          = st.faq_title || '';

  const s = cmsConfig.social || {};
  document.getElementById('s-instagram').value = s.instagram || '';
  document.getElementById('s-facebook').value  = s.facebook || '';
  document.getElementById('s-youtube').value   = s.youtube || '';
  document.getElementById('s-maps').value      = s.maps_url || '';
  document.getElementById('s-whatsapp').value  = s.whatsapp_number || '';
  document.getElementById('s-show-wa').checked = !!s.show_whatsapp_btn;

  const seo = cmsConfig.seo || {};
  document.getElementById('seo-title').value = seo.meta_title || '';
  document.getElementById('seo-desc').value  = seo.meta_description || '';
  document.getElementById('seo-css').value   = seo.custom_css || '';

  renderSections();
  renderGallery();
  renderTestimonials();
  renderFaqs();
}

function collectForm() {
  cmsConfig.theme.primary_color      = document.getElementById('t-primary').value.trim();
  cmsConfig.theme.gold_color         = document.getElementById('t-gold').value.trim();
  cmsConfig.theme.bg_light           = document.getElementById('t-bg-light').value.trim();
  cmsConfig.theme.bg_dark            = document.getElementById('t-bg-dark').value.trim();
  cmsConfig.theme.heading_font       = document.getElementById('f-heading-font').value;
  cmsConfig.theme.body_font          = document.getElementById('f-body-font').value;
  cmsConfig.theme.default_mode       = document.getElementById('f-default-mode').value;
  cmsConfig.theme.allow_theme_toggle = document.getElementById('f-allow-toggle').checked;

  cmsConfig.branding.brand_tagline  = document.getElementById('f-brand-tagline').value;
  cmsConfig.branding.copyright_text = document.getElementById('f-copyright').value;
  cmsConfig.branding.footer_about   = document.getElementById('f-footer-about').value;

  cmsConfig.hero.badge_text       = document.getElementById('h-badge').value;
  cmsConfig.hero.headline_line1   = document.getElementById('h-line1').value;
  cmsConfig.hero.headline_accent  = document.getElementById('h-accent').value;
  cmsConfig.hero.lead_text        = document.getElementById('h-lead').value;
  cmsConfig.hero.cta_primary_text = document.getElementById('h-cta1-text').value;
  cmsConfig.hero.cta_primary_url  = document.getElementById('h-cta1-url').value;
  cmsConfig.hero.cta_sec_text     = document.getElementById('h-cta2-text').value;
  cmsConfig.hero.cta_sec_url      = document.getElementById('h-cta2-url').value;
  cmsConfig.hero.bg_image         = document.getElementById('h-bg-image').value.trim();
  cmsConfig.hero.show_stats       = document.getElementById('h-show-stats').checked;

  cmsConfig.about.eyebrow     = document.getElementById('a-eyebrow').value;
  cmsConfig.about.title       = document.getElementById('a-title').value;
  cmsConfig.about.subtitle    = document.getElementById('a-subtitle').value;
  cmsConfig.about.description = document.getElementById('a-desc').value;
  cmsConfig.about.image       = document.getElementById('a-image').value.trim();

  cmsConfig.section_titles.services_title     = document.getElementById('st-services-title').value;
  cmsConfig.section_titles.packages_title     = document.getElementById('st-packages-title').value;
  cmsConfig.section_titles.gallery_title      = document.getElementById('st-gallery-title').value;
  cmsConfig.section_titles.testimonials_title = document.getElementById('st-testimonials-title').value;
  cmsConfig.section_titles.branches_title     = document.getElementById('st-branches-title').value;
  cmsConfig.section_titles.faq_title          = document.getElementById('st-faq-title').value;

  cmsConfig.social.instagram         = document.getElementById('s-instagram').value.trim();
  cmsConfig.social.facebook          = document.getElementById('s-facebook').value.trim();
  cmsConfig.social.youtube           = document.getElementById('s-youtube').value.trim();
  cmsConfig.social.maps_url          = document.getElementById('s-maps').value.trim();
  cmsConfig.social.whatsapp_number   = document.getElementById('s-whatsapp').value.trim();
  cmsConfig.social.show_whatsapp_btn = document.getElementById('s-show-wa').checked;

  cmsConfig.seo.meta_title       = document.getElementById('seo-title').value;
  cmsConfig.seo.meta_description = document.getElementById('seo-desc').value;
  cmsConfig.seo.custom_css       = document.getElementById('seo-css').value;
}

async function saveCms() {
  collectForm();
  const btn = document.getElementById('btn-save-cms');
  btn.disabled = true;
  try {
    const res = await fetch(APP_BASE_PATH + 'api/website/cms.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'save', config: cmsConfig })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Save failed');
    cmsConfig = data.config;
    showToast(data.message || 'Saved & Published!', 'success');
    reloadPreview();
  } catch (e) {
    showToast(e.message, 'error');
  } finally {
    btn.disabled = false;
  }
}

async function resetCms() {
  if (!confirm('Reset the entire website design back to default settings?')) return;
  try {
    const res = await fetch(APP_BASE_PATH + 'api/website/cms.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ action: 'reset' })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Reset failed');
    cmsConfig = data.config;
    populateForm();
    reloadPreview();
    showToast('Website reset to default design', 'success');
  } catch (e) {
    showToast(e.message, 'error');
  }
}

async function uploadCmsImage(input, type, targetInputId) {
  if (!input.files || !input.files[0]) return;
  const fd = new FormData();
  fd.append('file', input.files[0]);
  fd.append('type', type);
  try {
    const res = await fetch(APP_BASE_PATH + 'api/website/upload.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Upload failed');
    document.getElementById(targetInputId).value = data.path;
    showToast('Image uploaded! Click Save & Publish to apply.', 'success');
  } catch (e) {
    showToast(e.message, 'error');
  } finally {
    input.value = '';
  }
}

async function uploadGalleryPhoto(input) {
  if (!input.files || !input.files[0]) return;
  const fd = new FormData();
  fd.append('file', input.files[0]);
  fd.append('type', 'gallery_img');
  try {
    const res = await fetch(APP_BASE_PATH + 'api/website/upload.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) throw new Error(data.error || 'Upload failed');
    cmsConfig.gallery = cmsConfig.gallery || [];
    cmsConfig.gallery.push({ image: data.path, caption: 'Studio Look', tag: 'Style' });
    cmsConfig.sections_enabled.gallery = true;
    renderGallery();
    renderSections();
    showToast('Photo added to gallery! Click Save & Publish.', 'success');
  } catch (e) {
    showToast(e.message, 'error');
  } finally {
    input.value = '';
  }
}

function escHtml(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

populateForm();
</script>

<?php include dirname(__DIR__, 2) . '/admin/_footer.php'; ?>
