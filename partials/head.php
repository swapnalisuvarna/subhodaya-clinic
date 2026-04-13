<!-- partials/head.php  — include inside <head> tags -->
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
/* ── RESET & ROOT ── */
:root {
  --blue-dark:  #1a2e6e;
  --blue-mid:   #2d4fcf;
  --accent:     #3b5fe2;
  --blue-light: #e8eefb;
  --blue-pale:  #f0f4ff;
  --green:      #16a34a;
  --red:        #dc2626;
  --orange:     #d97706;
  --text-dark:  #111827;
  --text-mid:   #4b5563;
  --text-light: #6b7280;
  --white:      #ffffff;
  --bg:         #f0f4ff;
  --radius:     14px;
  --shadow:     0 4px 24px rgba(30,50,150,0.09);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; }
body {
  font-family: 'DM Sans', sans-serif;
  background: var(--bg);
  color: var(--text-dark);
  min-height: 100vh;
}

/* ── AUTH CARD (login / signup / modals) ── */
.auth-wrap {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px 16px;
  background: linear-gradient(160deg,#dce8ff 0%,#eaf0ff 60%,#f5f8ff 100%);
}
.auth-card {
  background: var(--white);
  border-radius: 24px;
  padding: 44px 44px 36px;
  width: 100%;
  max-width: 480px;
  box-shadow: 0 12px 48px rgba(30,50,150,0.13);
}
.auth-logo {
  text-align: center;
  margin-bottom: 6px;
}
.auth-logo span { font-size: 2.6rem; }
.auth-title {
  font-family: 'Playfair Display', serif;
  font-size: 1.9rem;
  font-weight: 800;
  text-align: center;
  color: var(--text-dark);
  margin-bottom: 4px;
}
.auth-sub {
  text-align: center;
  color: var(--text-light);
  font-size: 0.95rem;
  margin-bottom: 28px;
}

/* ── FORM ELEMENTS ── */
.form-group { margin-bottom: 18px; }
.form-group label {
  display: block;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--text-dark);
  margin-bottom: 7px;
}
.form-group input,
.form-group textarea,
.form-group select {
  width: 100%;
  border: 1.5px solid #d1d9f0;
  border-radius: 10px;
  padding: 12px 16px;
  font-family: 'DM Sans', sans-serif;
  font-size: 0.95rem;
  color: var(--text-dark);
  background: #f8faff;
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(59,95,226,0.12);
  background: white;
}
.form-group textarea { resize: vertical; min-height: 90px; }

/* ── BUTTONS ── */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 13px 24px;
  border-radius: 11px;
  border: none;
  font-family: 'DM Sans', sans-serif;
  font-size: 1rem;
  font-weight: 600;
  cursor: pointer;
  transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
  text-decoration: none;
}
.btn-primary {
  background: var(--accent);
  color: white;
  box-shadow: 0 4px 20px rgba(59,95,226,0.25);
}
.btn-primary:hover { background: var(--blue-dark); transform: translateY(-1px); }
.btn-danger  { background: var(--red);   color: white; }
.btn-success { background: var(--green); color: white; }
.btn-outline {
  background: white;
  color: var(--accent);
  border: 2px solid var(--accent);
}
.btn-outline:hover { background: var(--blue-light); }
.btn-sm { padding: 7px 14px; font-size: 0.85rem; width: auto; border-radius: 8px; }

/* ── ALERTS / FLASH ── */
.alert {
  padding: 12px 16px;
  border-radius: 10px;
  font-size: 0.92rem;
  margin-bottom: 18px;
}
.alert-error   { background: #fef2f2; color: var(--red);    border: 1px solid #fecaca; }
.alert-success { background: #f0fdf4; color: var(--green);  border: 1px solid #bbf7d0; }
.alert-info    { background: #fffbeb; color: var(--orange);  border: 1px solid #fde68a; }

/* ── BACK LINK ── */
.back-link {
  display: block;
  text-align: center;
  color: var(--accent);
  font-size: 0.9rem;
  font-weight: 500;
  text-decoration: none;
  margin-top: 18px;
}
.back-link:hover { text-decoration: underline; }

/* ── DEMO BOX ── */
.demo-box {
  background: #f8faff;
  border: 1px solid var(--blue-light);
  border-radius: 12px;
  padding: 14px 18px;
  font-size: 0.85rem;
  color: var(--text-mid);
  margin-top: 20px;
}
.demo-box strong { color: var(--text-dark); display: block; margin-bottom: 4px; }

/* ── DASHBOARD LAYOUT ── */
.dash-wrap { min-height: 100vh; background: #f8faff; }
.dash-nav {
  background: white;
  border-bottom: 1px solid var(--blue-light);
  padding: 0 36px;
  height: 66px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: 0 2px 12px rgba(30,50,150,0.06);
}
.dash-nav-title { font-family:'Playfair Display',serif; font-size:1.3rem; color:var(--blue-dark); font-weight:700; }
.dash-nav-sub   { font-size:0.82rem; color:var(--text-light); }
.dash-nav-right { display:flex; align-items:center; gap:12px; }
.dash-body { padding: 32px 36px; max-width: 1200px; margin: 0 auto; }

/* ── STAT CARDS ── */
.stat-row { display:grid; grid-template-columns:repeat(3,1fr); gap:20px; margin-bottom:28px; }
.stat-card {
  background: white;
  border-radius: var(--radius);
  padding: 24px 28px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  box-shadow: var(--shadow);
}
.stat-label { font-size:0.85rem; color:var(--text-light); margin-bottom:6px; }
.stat-value { font-size:2rem; font-weight:700; }
.stat-value.blue   { color: var(--accent); }
.stat-value.orange { color: var(--orange); }
.stat-value.green  { color: var(--green);  }
.stat-value.purple { color: #7c3aed; }
.stat-icon { font-size:2.2rem; opacity:0.25; }

/* ── TABLE ── */
.table-card {
  background: white;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  overflow: hidden;
  margin-bottom: 28px;
}
.table-card h2 { padding:18px 24px; font-size:1.05rem; font-weight:700; border-bottom:1px solid var(--blue-light); }
table { width:100%; border-collapse:collapse; }
th {
  background:#f8faff;
  padding:11px 16px;
  text-align:left;
  font-size:0.78rem;
  font-weight:700;
  color:var(--text-light);
  letter-spacing:0.5px;
  text-transform:uppercase;
  border-bottom:1px solid var(--blue-light);
}
td {
  padding:13px 16px;
  font-size:0.92rem;
  border-bottom:1px solid #f0f4ff;
  color:var(--text-dark);
  vertical-align:middle;
}
tr:last-child td { border-bottom:none; }
tr:hover td { background:#fafbff; }

/* ── BADGES ── */
.badge {
  display:inline-block;
  padding:3px 10px;
  border-radius:20px;
  font-size:0.75rem;
  font-weight:600;
  text-transform:capitalize;
}
.badge-online    { background:#eff6ff; color:#2563eb; }
.badge-walkin    { background:#f5f3ff; color:#7c3aed; }
.badge-waiting   { background:#fffbeb; color:#d97706; }
.badge-arrived   { background:#ecfdf5; color:#16a34a; }
.badge-consult   { background:#eff6ff; color:#2563eb; }
.badge-completed { background:#f0fdf4; color:#15803d; }
.badge-cancelled { background:#fef2f2; color:#dc2626; }
.badge-ready     { background:#ecfdf5; color:#16a34a; }

/* ── TOKEN DISPLAY ── */
.token-big {
  font-family:'Playfair Display',serif;
  font-size:2.4rem;
  font-weight:800;
  color: var(--accent);
  letter-spacing:2px;
}

/* ── ACTION ICONS ── */
.action-btn {
  background:none;
  border:none;
  cursor:pointer;
  font-size:1.1rem;
  padding:4px;
  border-radius:6px;
  transition:background 0.15s;
}
.action-btn:hover { background:var(--blue-light); }

@media (max-width:768px) {
  .auth-card { padding:28px 20px; }
  .stat-row  { grid-template-columns:1fr; }
  .dash-body { padding:20px 16px; }
  .dash-nav  { padding:0 16px; }
  table      { font-size:0.82rem; }
  th,td      { padding:10px 10px; }
}
</style>