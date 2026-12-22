<!DOCTYPE html>
<html lang="fr" class="light-style layout-menu-fixed layout-compact" data-assets-path="../assets/" data-template="vertical-menu-template-free" data-bs-theme="light">
@include('components.head')

<style>
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap');

:root {
    --space-bg: #f8fafc;
    --space-surface: #ffffff;
    --space-card: #ffffff;
    --space-card-hover: #f8fafc;
    --space-border: #e2e8f0;
    --space-border-hover: rgba(30, 64, 175, 0.25);
    --blue: #1e40af;
    --blue-dark: #1d4ed8;
    --blue-glow: rgba(30, 64, 175, 0.05);
    --green: #10b981;
    --green-glow: rgba(16, 185, 129, 0.05);
    --violet: #8b5cf6;
    --amber: #b45309;
    --rose: #ef4444;
    --text-primary: #1e293b;
    --text-secondary: #475569;
    --text-muted: #94a3b8;
}

* { box-sizing: border-box; }

body {
    background: var(--space-bg);
    font-family: 'Plus Jakarta Sans', sans-serif;
    color: var(--text-primary);
    min-height: 100vh;
}

/* ── LAYOUT ── */
.espace-wrapper { min-height: 100vh; }

.espace-content {
    padding: 2rem;
    background: #f8fafc;
}

/* ── SIDEBAR NAV LINKS ── */
.space-nav-section-title {
    font-size: 0.62rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--text-muted);
    padding: 0.75rem 0.75rem 0.35rem;
    margin-top: 0.75rem;
}

.space-nav-link {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    padding: 0.7rem 0.85rem;
    border-radius: 10px;
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.85rem;
    font-weight: 600;
    transition: all 0.2s;
    cursor: pointer;
    border: none;
    background: none;
    width: 100%;
    text-align: left;
}

.space-nav-link:hover {
    background: rgba(30, 64, 175, 0.04);
    color: var(--blue);
}

.space-nav-link.active {
    background: rgba(30, 64, 175, 0.08);
    color: var(--blue);
    border: 1px solid rgba(30, 64, 175, 0.12);
}

.space-nav-link .nav-icon {
    width: 32px; height: 32px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 0.8rem;
    flex-shrink: 0;
    background: rgba(0,0,0,0.03);
    transition: all 0.2s;
    color: var(--text-secondary);
}

.space-nav-link.active .nav-icon { background: rgba(30, 64, 175, 0.12); color: var(--blue); }
.space-nav-link:hover .nav-icon { background: rgba(30, 64, 175, 0.08); color: var(--blue); }

/* ── HERO ── */
.space-hero {
    background: linear-gradient(135deg, #1e40af 0%, #2563eb 50%, #3b82f6 100%);
    border-radius: 20px;
    padding: 2.5rem;
    position: relative;
    overflow: hidden;
    margin-bottom: 2rem;
    border: 1px solid rgba(30, 64, 175, 0.15);
    box-shadow: 0 10px 25px -5px rgba(30, 64, 175, 0.1);
}

.space-hero::before {
    content: '';
    position: absolute;
    top: -60px; right: -60px;
    width: 250px; height: 250px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,0.12) 0%, transparent 70%);
    pointer-events: none;
}

.space-hero::after {
    content: '';
    position: absolute;
    bottom: -40px; left: 30%;
    width: 180px; height: 180px;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, transparent 70%);
    pointer-events: none;
}

.hero-avatar {
    width: 60px; height: 60px;
    border-radius: 16px;
    background: rgba(255,255,255,0.2);
    border: 2px solid rgba(255,255,255,0.4);
    display: flex; align-items: center; justify-content: center;
    font-size: 1.4rem; font-weight: 800; color: white;
    backdrop-filter: blur(10px);
}

/* ── KPI CARDS ── */
.kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 2rem; }

.kpi-card {
    background: var(--space-card);
    border: 1px solid var(--space-border);
    border-radius: 16px;
    padding: 1.4rem;
    transition: all 0.3s;
    position: relative;
    overflow: hidden;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
}

.kpi-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0; height: 3px;
    border-radius: 16px 16px 0 0;
}

.kpi-card.blue::before { background: linear-gradient(90deg, #1e40af, #3b82f6); }
.kpi-card.green::before { background: linear-gradient(90deg, #10b981, #34d399); }
.kpi-card.violet::before { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
.kpi-card.amber::before { background: linear-gradient(90deg, #b45309, #fbbf24); }
.kpi-card.rose::before { background: linear-gradient(90deg, #ef4444, #fb7185); }

.kpi-card:hover { border-color: var(--space-border-hover); transform: translateY(-2px); background: var(--space-card-hover); box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05); }

.kpi-icon {
    width: 42px; height: 42px; border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 1rem; margin-bottom: 1rem;
}
.kpi-icon.blue { background: rgba(30,64,175,0.06); color: var(--blue); }
.kpi-icon.green { background: rgba(16,185,129,0.06); color: var(--green); }
.kpi-icon.violet { background: rgba(139,92,246,0.06); color: var(--violet); }
.kpi-icon.amber { background: rgba(180,83,9,0.06); color: var(--amber); }
.kpi-icon.rose { background: rgba(239,68,68,0.06); color: var(--rose); }

.kpi-value { font-size: 1.6rem; font-weight: 800; color: var(--text-primary); line-height: 1; }
.kpi-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.08em; color: var(--text-muted); margin-top: 4px; }

/* ── SECTION HEADER ── */
.section-header {
    display: flex; align-items: center; gap: 1rem;
    margin-bottom: 1.25rem;
}
.section-title { font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: var(--text-muted); }
.section-divider { flex: 1; height: 1px; background: var(--space-border); }

.company-filter-group {
    display: flex;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.company-directory-filters {
    display: grid;
    grid-template-columns: minmax(220px, 1.4fr) minmax(220px, 1fr) minmax(220px, 1fr);
    gap: 0.75rem;
    margin-bottom: 1rem;
}
.company-directory-filters .dark-input,
.company-directory-filters .filter-select { width: 100%; min-height: 42px; }

.filter-pill {
    background: rgba(15,23,42,0.05);
    color: var(--text-secondary);
    border: 1px solid rgba(226,232,240,0.9);
    border-radius: 999px;
    padding: 0.45rem 0.8rem;
    font-size: 0.72rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.filter-pill.active,
.filter-pill:hover {
    background: rgba(59,130,246,0.12);
    color: var(--blue);
    border-color: rgba(59,130,246,0.25);
}

/* ── COMPANY CARDS ── */
.companies-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 1.25rem; }

.company-card {
    background: var(--space-card);
    border: 1px solid var(--space-border);
    border-radius: 18px;
    overflow: hidden;
    transition: all 0.3s;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
}
.company-card:hover { border-color: rgba(30,64,175,0.3); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(0,0,0,0.05); }

.company-card-header {
    padding: 1.25rem 1.25rem 1rem;
    border-bottom: 1px solid var(--space-border);
    background: rgba(0,0,0,0.01);
    display: flex; align-items: center; gap: 0.85rem;
}

.company-logo {
    width: 44px; height: 44px; border-radius: 12px;
    background: linear-gradient(135deg, #1e40af, #3b82f6);
    display: flex; align-items: center; justify-content: center;
    font-size: 0.95rem; font-weight: 800; color: white; text-transform: uppercase;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(30,64,175,0.2);
}

.company-name { font-size: 0.9rem; font-weight: 700; color: var(--text-primary); }
.company-type { font-size: 0.7rem; color: var(--text-muted); margin-top: 2px; font-weight: 500; }

.company-body { padding: 1.25rem; }

/* Code d'accès dans la carte */
.code-badge {
    display: inline-flex; align-items: center; gap: 0.5rem;
    background: rgba(16,185,129,0.08);
    border: 1px dashed rgba(16,185,129,0.35);
    border-radius: 8px;
    padding: 0.4rem 0.85rem;
    font-family: 'Courier New', monospace;
    font-size: 0.85rem; font-weight: 800; color: #10b981;
    letter-spacing: 0.06em;
    margin-bottom: 1rem;
}
.code-badge.missing {
    background: rgba(239,68,68,0.06);
    border-color: rgba(239,68,68,0.3);
    color: #ef4444;
    font-family: inherit;
    font-size: 0.75rem;
}

.company-kpis { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.5rem; margin-bottom: 1rem; }
.ckpi { text-align: center; background: rgba(0,0,0,0.02); border: 1px solid var(--space-border); border-radius: 8px; padding: 0.5rem 0.25rem; }
.ckpi-val { font-size: 1rem; font-weight: 800; color: var(--blue); line-height: 1.2; }
.ckpi-lbl { font-size: 0.58rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-muted); }

.company-actions { display: flex; gap: 0.6rem; }

.btn-work {
    flex: 1; background: linear-gradient(135deg, #1e40af, #3b82f6);
    color: white; border: none; border-radius: 10px;
    padding: 0.6rem; font-size: 0.78rem; font-weight: 700;
    cursor: pointer; transition: all 0.2s;
    display: flex; align-items: center; justify-content: center; gap: 0.4rem;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(30,64,175,0.15);
}
.btn-work:hover { transform: translateY(-1px); box-shadow: 0 8px 20px rgba(30,64,175,0.25); color: white; }

.btn-secondary-dark {
    background: rgba(0,0,0,0.03);
    border: 1px solid var(--space-border);
    color: var(--text-secondary);
    border-radius: 10px; padding: 0.6rem 0.9rem;
    font-size: 0.78rem; font-weight: 600; cursor: pointer; transition: all 0.2s;
    display: flex; align-items: center; gap: 0.4rem;
}
.btn-secondary-dark:hover { background: rgba(0,0,0,0.06); color: var(--text-primary); border-color: rgba(0,0,0,0.1); }

.btn-secondary-sm {
    background: rgba(15,23,42,0.06);
    border: 1px solid rgba(148,163,184,0.25);
    color: var(--text-secondary);
    border-radius: 7px;
    padding: 0.35rem 0.75rem;
    font-size: 0.75rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
    transition: all 0.2s;
}
.btn-secondary-sm:hover { background: rgba(148,163,184,0.12); color: var(--text-primary); border-color: rgba(148,163,184,0.35); }

.btn-generate {
    background: rgba(16,185,129,0.08);
    border: 1px solid rgba(16,185,129,0.25);
    color: #10b981;
    border-radius: 8px; padding: 0.35rem 0.7rem;
    font-size: 0.7rem; font-weight: 700; cursor: pointer; transition: all 0.2s;
}
.btn-generate:hover { background: rgba(16,185,129,0.14); }

/* ── TABLES ── */
.dark-table { width: 100%; border-collapse: collapse; }
.dark-table th {
    font-size: 0.65rem; font-weight: 800; text-transform: uppercase;
    letter-spacing: 0.08em; color: var(--text-muted);
    padding: 0.9rem 1rem; border-bottom: 1px solid var(--space-border);
    text-align: left; background: rgba(0,0,0,0.01);
}
.dark-table td {
    padding: 1rem; border-bottom: 1px solid var(--space-border);
    font-size: 0.85rem; color: var(--text-secondary);
    vertical-align: middle; font-weight: 500;
}
.dark-table tr:hover td { background: rgba(0,0,0,0.015); }
.dark-table tr:last-child td { border-bottom: none; }

.avatar-sm {
    width: 34px; height: 34px; border-radius: 9px;
    background: linear-gradient(135deg, #1e40af, #3b82f6);
    color: white; font-size: 0.7rem; font-weight: 800;
    display: inline-flex; align-items: center; justify-content: center;
    text-transform: uppercase;
}

.badge-role {
    padding: 0.3rem 0.7rem; border-radius: 6px;
    font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;
}
.badge-admin { background: rgba(30,64,175,0.08); color: var(--blue); }
.badge-comptable { background: rgba(0,0,0,0.04); color: var(--text-secondary); }

.btn-danger-sm {
    background: rgba(239,68,68,0.06); border: 1px solid rgba(239,68,68,0.2);
    color: #ef4444; border-radius: 7px; padding: 0.3rem 0.7rem;
    font-size: 0.7rem; font-weight: 700; cursor: pointer; transition: all 0.2s;
}
.btn-danger-sm:hover { background: rgba(239,68,68,0.12); border-color: rgba(239,68,68,0.3); }

/* ── CORBEILLE ── */
.esp-corb-ligne { display: flex; align-items: center; gap: 14px; padding: 14px 0; border-top: 1px solid var(--space-border); }
.esp-corb-ico { width: 40px; height: 40px; flex: 0 0 40px; border-radius: 11px; display: grid; place-items: center; background: #f1f5f9; color: #64748b; }
.esp-corb-jours { display: inline-block; margin-left: 6px; padding: 1px 8px; border-radius: 999px; background: #eff6ff; color: #1e40af; font-weight: 700; font-size: 0.68rem; }
.esp-corb-jours.urgent { background: #fef2f2; color: #b91c1c; }
.esp-corb-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.esp-corb-btn { border-radius: 9px; padding: 0.45rem 0.9rem; font-size: 0.78rem; font-weight: 700; cursor: pointer; border: 1px solid; background: #fff; }
.esp-corb-btn.restaurer { background: #2563eb; border-color: #2563eb; color: #fff; }
.esp-corb-btn.restaurer:hover { background: #1e40af; }
.esp-corb-btn.effacer { border-color: #fecaca; color: #b91c1c; }
.esp-corb-btn.effacer:hover { background: #fef2f2; }

/* ── FORMS ── */
.dark-card {
    background: var(--space-card);
    border: 1px solid var(--space-border);
    border-radius: 18px;
    padding: 1.75rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03);
}

.dark-label {
    display: block;
    font-size: 0.65rem; font-weight: 800; text-transform: uppercase;
    letter-spacing: 0.07em; color: var(--text-muted); margin-bottom: 0.4rem;
}

.dark-input {
    width: 100%; background: rgba(0,0,0,0.02);
    border: 1px solid var(--space-border);
    color: var(--text-primary);
    border-radius: 10px; padding: 0.7rem 0.9rem;
    font-size: 0.85rem; font-weight: 500; outline: none; transition: all 0.2s;
    font-family: inherit;
}
.dark-input:focus { border-color: rgba(30,64,175,0.4); background: rgba(30,64,175,0.02); box-shadow: 0 0 0 3px rgba(30,64,175,0.08); }
.dark-input::placeholder { color: var(--text-muted); }

/* ── ALERTS ── */
.space-alert {
    border-radius: 12px; padding: 0.85rem 1.25rem;
    font-size: 0.82rem; font-weight: 600;
    display: flex; align-items: center; gap: 0.75rem;
    margin-bottom: 1.5rem;
}
.field-invalid { border-color: #ef4444 !important; box-shadow: 0 0 0 3px rgba(239,68,68,0.12) !important; }
.field-error { color: #ef4444; font-size: 0.75rem; font-weight: 600; margin-top: 0.3rem; }
.space-alert.success { background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.2); color: #10b981; }
.space-alert.error { background: rgba(239,68,68,0.08); border: 1px solid rgba(239,68,68,0.18); color: #ef4444; }
.space-alert.info { background: rgba(30,64,175,0.08); border: 1px solid rgba(30,64,175,0.18); color: var(--blue); }

/* ── CHAT ── */
.chat-wrap { display: flex; height: 540px; border: 1px solid var(--space-border); border-radius: 18px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.03); }
.chat-contacts { width: 260px; background: var(--space-surface); border-right: 1px solid var(--space-border); overflow-y: auto; flex-shrink: 0; }
.chat-contact-item { padding: 0.85rem 1rem; display: flex; align-items: center; gap: 0.75rem; cursor: pointer; transition: all 0.2s; border-bottom: 1px solid var(--space-border); }
.chat-contact-item:hover, .chat-contact-item.active { background: rgba(30,64,175,0.04); border-left: 3px solid var(--blue); }
.chat-main { flex: 1; display: flex; flex-direction: column; background: var(--space-card); }
.chat-header { padding: 1rem 1.25rem; border-bottom: 1px solid var(--space-border); background: var(--space-surface); }
.chat-messages { flex: 1; overflow-y: auto; padding: 1.25rem; display: flex; flex-direction: column; gap: 0.85rem; background: #f8fafc; }
.msg-me { background: linear-gradient(135deg, #1e40af, #3b82f6); color: white; border-radius: 14px 14px 4px 14px; padding: 0.7rem 1rem; align-self: flex-end; max-width: 65%; font-size: 0.85rem; box-shadow: 0 4px 10px rgba(30,64,175,0.15); }
.msg-other { background: var(--space-card); border: 1px solid var(--space-border); color: var(--text-secondary); border-radius: 14px 14px 14px 4px; padding: 0.7rem 1rem; align-self: flex-start; max-width: 65%; font-size: 0.85rem; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
.msg-time { font-size: 0.6rem; color: var(--text-muted); margin-top: 3px; }
.chat-input-area { padding: 1rem 1.25rem; border-top: 1px solid var(--space-border); display: flex; gap: 0.75rem; background: var(--space-surface); }
.chat-input { flex: 1; background: rgba(0,0,0,0.02); border: 1px solid var(--space-border); color: var(--text-primary); border-radius: 10px; padding: 0.65rem 0.9rem; font-size: 0.85rem; outline: none; resize: none; font-family: inherit; transition: all 0.2s; }
.chat-input:focus { border-color: rgba(30,64,175,0.3); }
.chat-send { background: var(--blue); border: none; color: white; border-radius: 10px; padding: 0.65rem 1.1rem; cursor: pointer; transition: all 0.2s; }
.chat-send:hover { background: var(--blue-dark); }

/* ── FILTER KPI ── */
.filter-select {
    background: var(--space-card); border: 1px solid var(--space-border);
    color: var(--text-primary); border-radius: 10px; padding: 0.5rem 1rem;
    font-size: 0.82rem; font-weight: 600; outline: none; cursor: pointer;
}

/* ── MODALS ── */
.dark-modal-backdrop { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1060; display: none; align-items: flex-start; justify-content: center; backdrop-filter: blur(2px); padding: 3vh 1rem; overflow-y: auto; }
.dark-modal-backdrop.show { display: flex; }
/* Une fenetre ne depasse jamais l'ecran : ses champs defilent, le titre et
   les boutons restent en vue. */
.dark-modal { background: var(--space-card); border: 1px solid var(--space-border); border-radius: 22px; padding: 2rem; width: 100%; max-width: 580px; max-height: 94vh; display: flex; flex-direction: column; box-shadow: 0 20px 40px rgba(0,0,0,0.1); animation: fadeInUp 0.25s ease; }
.dark-modal .corps-defilant { overflow-y: auto; overflow-x: hidden; flex: 1 1 auto; min-height: 0; padding-right: 0.4rem; margin-right: -0.4rem; }
.dark-modal.large { max-width: 820px; }
@keyframes fadeInUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }
.modal-close { background: rgba(0,0,0,0.04); border: 1px solid var(--space-border); color: var(--text-secondary); border-radius: 8px; padding: 0.3rem 0.6rem; cursor: pointer; font-size: 1rem; transition: all 0.2s; }
.modal-close:hover { background: rgba(239,68,68,0.08); color: #ef4444; border-color: rgba(239,68,68,0.2); }

/* ── SECTIONS ── */
.page-section { display: none; }
.page-section.active { display: block; }

@media (max-width: 1100px) {
    .espace-wrapper { margin-left: 0; flex-direction: column; }
    .espace-sidebar { width: 100%; height: auto; position: relative; flex-direction: row; flex-wrap: wrap; padding: 1rem; }
    .kpi-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 640px) {
    .kpi-grid { grid-template-columns: 1fr; }
    .companies-grid { grid-template-columns: 1fr; }
    .company-directory-filters { grid-template-columns: 1fr; }
    .company-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}
</style>

<body>
@php
    // La section ouverte est choisie ici, pas après chargement : la page arrive
    // directement sur la bonne section, sans montrer le tableau de bord avant.
    $pageEspace = in_array(request('page'), ['dashboard', 'companies', 'collaborators', 'fusion', 'chat', 'informations', 'corbeille'], true)
        ? request('page') : 'dashboard';
@endphp

<div class="layout-wrapper layout-content-navbar">
<div class="layout-container">
    @include('components.sidebar')
    <div class="layout-page">
        {{-- Le titre nomme la maison : un espace de cabinet n'est pas un espace
             personnel, et le gérant doit le voir au premier coup d'œil. --}}
        @include('components.header', ['page_title' => !empty($informations['cabinet'])
            ? 'Espace Cabinet <span style="color:#818cf8;font-weight:800;">'
                . e($informations['cabinet']) . '</span>'
            : 'Mon Espace'])

        <div class="content-wrapper p-0">
        <div class="espace-wrapper">
            <div class="espace-content">

                @if(session('success'))
                <div class="space-alert success"><i class="fas fa-check-circle"></i>{{ session('success') }}</div>
                @endif
                @if(session('error'))
                <div class="space-alert error"><i class="fas fa-exclamation-circle"></i>{{ session('error') }}</div>
                @endif
                @if(session('info'))
                <div class="space-alert info"><i class="fas fa-info-circle"></i>{{ session('info') }}</div>
                @endif
                @if($errors->any())
                <div class="space-alert error" id="validation-errors" style="align-items:flex-start;">
                    <i class="fas fa-exclamation-circle" style="margin-top:2px;"></i>
                    <div>
                        <div style="font-weight:800;margin-bottom:0.25rem;">
                            {{ $errors->count() > 1 ? 'Le formulaire contient ' . $errors->count() . ' erreurs :' : 'Le formulaire contient une erreur :' }}
                        </div>
                        <ul style="margin:0;padding-left:1.1rem;">
                            @foreach($errors->all() as $message)
                            <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                @endif

                <!-- ──────────────── DASHBOARD ──────────────── -->
                <div class="page-section {{ $pageEspace === 'dashboard' ? 'active' : '' }}" id="section-dashboard">

                    <!-- Hero -->
                    <div class="space-hero">
                        <div class="d-flex align-items-center gap-4 position-relative" style="z-index:1;">
                            <div class="hero-avatar">{{ strtoupper(substr(auth()->user()->name,0,1).substr(auth()->user()->last_name??'',0,1)) }}</div>
                            <div>
                                <div style="color:rgba(255,255,255,0.6);font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;margin-bottom:4px;">Portail de gestion multi-sociétés</div>
                                <h2 style="color:white;font-weight:800;font-size:1.5rem;margin:0;">Bonjour, {{ auth()->user()->name }} {{ auth()->user()->last_name }}</h2>
                                <div style="color:rgba(255,255,255,0.75);font-size:0.82rem;margin-top:4px;">{{ $stats['total_companies'] }} société(s) · {{ number_format($stats['total_entries']) }} écritures au total</div>
                            </div>
                        </div>
                    </div>

                    <!-- KPIs globaux -->
                    <div class="kpi-grid">
                        <div class="kpi-card blue">
                            <div class="kpi-icon blue"><i class="fas fa-building"></i></div>
                            <div class="kpi-value">{{ $stats['total_companies'] }}</div>
                            <div class="kpi-label">Sociétés gérées</div>
                        </div>
                        <div class="kpi-card green">
                            <div class="kpi-icon green"><i class="fas fa-file-invoice"></i></div>
                            <div class="kpi-value">{{ number_format($stats['total_entries']) }}</div>
                            <div class="kpi-label">Écritures totales</div>
                        </div>
                        <div class="kpi-card violet">
                            <div class="kpi-icon violet"><i class="fas fa-user-friends"></i></div>
                            <div class="kpi-value">{{ $stats['total_collaborators'] }}</div>
                            <div class="kpi-label">Collaborateurs</div>
                        </div>
                        <div class="kpi-card amber">
                            <div class="kpi-icon amber"><i class="fas fa-link"></i></div>
                            <div class="kpi-value">{{ $stats['assigned_companies'] }}</div>
                            <div class="kpi-label">Affectations ext.</div>
                        </div>
                    </div>

                    <!-- KPIs financiers par société (filtrés) -->
                    <div class="dark-card mb-4">
                        <div class="d-flex align-items-center gap-3 mb-4" style="flex-wrap:wrap;">
                            <div>
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;color:var(--text-muted);margin-bottom:2px;">Indicateurs Financiers</div>
                                <div style="font-size:0.82rem;color:var(--text-secondary);">Sélectionnez une société pour voir ses KPIs</div>
                            </div>
                            <select class="filter-select ms-auto" id="company-filter" onchange="filterCompanyKpi(this.value)">
                                <option value="all">Toutes les sociétés</option>
                                @foreach($companiesData as $d)
                                <option value="{{ $d['model']->id }}">{{ $d['model']->company_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="kpi-grid" id="financial-kpis">
                            @php
                                $totalCa = $companiesData->sum('ca');
                                $totalTreso = $companiesData->sum('tresorerie');
                                $totalResult = $companiesData->sum('resultat_net');
                                $totalVentes = $companiesData->sum('ventes_count');
                            @endphp
                            <div class="kpi-card green">
                                <div class="kpi-icon green"><i class="fas fa-chart-line"></i></div>
                                <div class="kpi-value" style="font-size:1.2rem;">{{ number_format($totalCa, 0, ',', ' ') }}</div>
                                <div class="kpi-label">CA (FCFA)</div>
                            </div>
                            <div class="kpi-card blue">
                                <div class="kpi-icon blue"><i class="fas fa-shopping-cart"></i></div>
                                <div class="kpi-value">{{ $totalVentes }}</div>
                                <div class="kpi-label">Ventes (Écritures)</div>
                            </div>
                            <div class="kpi-card amber">
                                <div class="kpi-icon amber"><i class="fas fa-piggy-bank"></i></div>
                                <div class="kpi-value" style="font-size:1.1rem;">{{ number_format($totalTreso, 0, ',', ' ') }}</div>
                                <div class="kpi-label">Trésorerie (FCFA)</div>
                            </div>
                            <div class="kpi-card {{ $totalResult >= 0 ? 'green' : 'rose' }}">
                                <div class="kpi-icon {{ $totalResult >= 0 ? 'green' : 'rose' }}"><i class="fas fa-balance-scale"></i></div>
                                <div class="kpi-value" style="font-size:1.1rem; color:{{ $totalResult >= 0 ? 'var(--green)' : 'var(--rose)' }}">{{ number_format($totalResult, 0, ',', ' ') }}</div>
                                <div class="kpi-label">Résultat Net (FCFA)</div>
                            </div>
                        </div>
                    </div>

                    <!-- Data hidden for JS filtering -->
                    <div id="companies-kpi-data" style="display:none;">
                        @foreach($companiesData as $d)
                        <span data-id="{{ $d['model']->id }}"
                              data-ca="{{ $d['ca'] }}"
                              data-ventes="{{ $d['ventes_count'] }}"
                              data-treso="{{ $d['tresorerie'] }}"
                              data-result="{{ $d['resultat_net'] }}"></span>
                        @endforeach
                    </div>

                </div>

                <!-- ──────────────── CORBEILLE ──────────────── -->
                {{-- Entreprises supprimées depuis moins de 30 jours : restaurables,
                     puis effacées pour de bon par la purge quotidienne. --}}
                <div class="page-section {{ $pageEspace === 'corbeille' ? 'active' : '' }}" id="section-corbeille">
                    <div class="section-header">
                        <div class="section-title">Corbeille</div>
                        <div class="section-divider"></div>
                    </div>
                    <div class="dark-card">
                        <p style="font-size:0.85rem;color:var(--text-muted);margin:0 0 1rem;">
                            Une entreprise supprimée reste ici {{ \App\Models\Company::CORBEILLE_JOURS }} jours, avec son paramétrage.
                            Passé ce délai, elle est effacée définitivement.
                        </p>
                        @forelse($corbeille as $c)
                            @php $ent = $c['modele']; @endphp
                            <div class="esp-corb-ligne">
                                <div class="esp-corb-ico"><i class="fas fa-building"></i></div>
                                <div style="flex:1;min-width:0;">
                                    <div style="font-weight:800;color:var(--text-primary);">{{ $ent->company_name }}</div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);">
                                        Supprimée le {{ $c['supprimee_le']->format('d/m/Y à H:i') }} ·
                                        effacement définitif le {{ $c['expire_le']->format('d/m/Y') }}
                                        <span class="esp-corb-jours {{ $c['jours_restants'] <= 5 ? 'urgent' : '' }}">{{ $c['jours_restants'] }} jour(s) restant(s)</span>
                                    </div>
                                </div>
                                <div class="esp-corb-actions">
                                    <form method="POST" action="{{ route('accountant.space.corbeille.restaurer', $ent->id) }}">
                                        @csrf
                                        <button type="submit" class="esp-corb-btn restaurer"><i class="fas fa-rotate-left"></i> Restaurer</button>
                                    </form>
                                    <form method="POST" action="{{ route('accountant.space.corbeille.supprimer', $ent->id) }}"
                                          onsubmit="return confirm('Effacer définitivement « {{ addslashes($ent->company_name) }} » ? Cette action est irréversible.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="esp-corb-btn effacer" title="Effacer définitivement"><i class="fas fa-trash"></i> Effacer</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div style="text-align:center;padding:2.5rem 1rem;color:var(--text-muted);">
                                <i class="fas fa-trash-can" style="font-size:2rem;color:#cbd5e1;display:block;margin-bottom:0.6rem;"></i>
                                La corbeille est vide.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- ──────────────── MES SOCIÉTÉS ──────────────── -->
                <div class="page-section {{ $pageEspace === 'companies' ? 'active' : '' }}" id="section-companies">
                    <div class="section-header">
                        <div class="section-title">Mon portefeuille sociétés</div>
                        <div class="section-divider"></div>
                        <div class="company-filter-group">
                            <button type="button" class="filter-pill active" data-filter="all">Toutes</button>
                            <button type="button" class="filter-pill" data-filter="created">Créées</button>
                            <button type="button" class="filter-pill" data-filter="assigned">Affectées</button>
                        </div>
                        <button class="btn-work" onclick="document.getElementById('modal-new-company').classList.add('show')" style="flex:0;white-space:nowrap;padding:0.5rem 1rem;font-size:0.75rem;">
                            <i class="fas fa-plus"></i> Nouvelle
                        </button>
                    </div>

                    <div class="company-directory-filters" role="search" aria-label="Filtres du portefeuille sociétés">
                        <input type="search" class="dark-input" id="company-search"
                               placeholder="Rechercher une entreprise par nom, activité ou code..."
                               aria-label="Rechercher une entreprise">
                        <select class="filter-select" id="company-directory-filter" aria-label="Choisir une entreprise du cabinet">
                            <option value="all">Toutes les entreprises du cabinet</option>
                            @foreach($companiesData as $d)
                                <option value="{{ $d['model']->id }}">{{ $d['model']->company_name }}</option>
                            @endforeach
                        </select>
                        <select class="filter-select" id="company-user-filter" aria-label="Filtrer par utilisateur responsable du référentiel">
                            <option value="all">Tous les utilisateurs du référentiel</option>
                            @foreach($referentielUsersOptions as $responsable)
                                <option value="{{ $responsable['id'] }}">{{ $responsable['name'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="companies-grid" id="company-cards-grid">
                        @forelse($companiesData as $data)
                        @php $comp = $data['model']; @endphp
                        <div class="company-card"
                             data-company-status="{{ $data['assigned_status'] }}"
                             data-company-id="{{ $comp->id }}"
                             data-company-name="{{ strtolower($comp->company_name) }}"
                             data-company-activity="{{ strtolower($comp->activity ?? '') }}"
                             data-company-code="{{ strtolower($comp->company_code ?? '') }}"
                             data-referentiel-user-ids="{{ $data['referentiel_users']->pluck('id')->implode(',') }}">
                            <div class="company-card-header">
                                <div class="company-logo">{{ strtoupper(substr($comp->company_name,0,2)) }}</div>
                                <div style="flex:1; min-width:0;">
                                    <div class="company-name">{{ $comp->company_name }}</div>
                                    <div class="company-type">
                                        @if($data['is_owner'])
                                            <span style="color:#34d399;">★ Propriétaire</span>
                                        @else
                                            <span style="color:var(--blue);">→ Affecté</span>
                                        @endif
                                        &nbsp;· {{ $comp->activity }}
                                    </div>
                                </div>
                                @if($comp->is_blocked)
                                <span style="background:rgba(244,63,94,0.1);color:#fb7185;border-radius:6px;padding:2px 8px;font-size:0.62rem;font-weight:800;">BLOQUÉE</span>
                                @endif
                            </div>

                            <div class="company-body">
                                <!-- Attribution -->
                                <div class="mb-3">
                                    @if($data['assigned_status'] === 'created')
                                        <div style="font-size:0.78rem;color:#047857;font-weight:700;">Créée par vous</div>
                                    @else
                                        <div style="font-size:0.78rem;color:#1d4ed8;font-weight:700;">Affectée par {{ $data['assigned_by_name'] ?? 'un administrateur' }}</div>
                                    @endif
                                </div>

                                <!-- Code d'accès -->
                                @if($comp->company_code)
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <div class="code-badge"><i class="fas fa-key"></i>{{ $comp->company_code }}</div>
                                    <button onclick="navigator.clipboard.writeText('{{ $comp->company_code }}');this.innerHTML='✓';setTimeout(()=>this.innerHTML='<i class=\'fas fa-copy\'></i>',1500);" class="btn-secondary-dark" style="padding:0.3rem 0.6rem;font-size:0.7rem;" title="Copier">
                                        <i class="fas fa-copy"></i>
                                    </button>
                                </div>
                                @else
                                <div class="code-badge missing mb-3"><i class="fas fa-exclamation-triangle"></i>Code non généré</div>
                                @endif

                                <!-- Mini KPIs -->
                                <div class="company-kpis mb-3">
                                    <div class="ckpi">
                                        <div class="ckpi-val">{{ number_format($data['entries_count']) }}</div>
                                        <div class="ckpi-lbl">Écritures</div>
                                    </div>
                                    <div class="ckpi">
                                        <div class="ckpi-val">{{ $data['accounts_count'] }}</div>
                                        <div class="ckpi-lbl">Comptes</div>
                                    </div>
                                    <div class="ckpi">
                                        <div class="ckpi-val">{{ $data['journals_count'] }}</div>
                                        <div class="ckpi-lbl">Journaux</div>
                                    </div>
                                    <div class="ckpi">
                                        <div class="ckpi-val">{{ $data['tiers_count'] }}</div>
                                        <div class="ckpi-lbl">Tiers</div>
                                    </div>
                                    <div class="ckpi">
                                        <div class="ckpi-val" style="font-size:0.85rem;">{{ $data['exercice_actif'] }}</div>
                                        <div class="ckpi-lbl">Exercice</div>
                                    </div>
                                </div>

                                @if($data['referentiel_users']->isNotEmpty())
                                <details class="mb-3" style="border:1px solid var(--space-border);border-radius:9px;padding:0.65rem 0.8rem;">
                                    <summary style="cursor:pointer;font-size:0.72rem;font-weight:800;color:var(--blue);">
                                        Référentiel par utilisateur ({{ $data['referentiel_users']->count() }})
                                    </summary>
                                    <div style="display:grid;gap:0.55rem;margin-top:0.7rem;">
                                        @foreach($data['referentiel_users'] as $responsable)
                                        <div style="display:flex;justify-content:space-between;gap:0.6rem;align-items:flex-start;font-size:0.7rem;">
                                            <strong style="color:var(--text-primary);">{{ $responsable['name'] }}</strong>
                                            <span style="color:var(--text-secondary);text-align:right;">
                                                {{ $responsable['accounts_count'] }} comptes ·
                                                {{ $responsable['journals_count'] }} journaux ·
                                                {{ $responsable['clients_count'] }} clients ·
                                                {{ $responsable['fournisseurs_count'] }} fournisseurs ·
                                                {{ $responsable['autres_count'] }} autres tiers
                                            </span>
                                        </div>
                                        @endforeach
                                    </div>
                                </details>
                                @endif

                                <!-- Équipe -->
                                @if($data['assigned_users']->count() > 0)
                                <div class="d-flex align-items-center gap-1 mb-3" style="flex-wrap:wrap;">
                                    <span style="font-size:0.6rem;color:var(--text-muted);font-weight:700;text-transform:uppercase;margin-right:4px;">Équipe :</span>
                                    @foreach($data['assigned_users']->take(5) as $au)
                                    <span title="{{ $au->name }} ({{ $au->role }})"
                                          style="width:26px;height:26px;border-radius:7px;background:rgba(59,130,246,0.12);color:var(--blue);font-size:0.6rem;font-weight:800;display:inline-flex;align-items:center;justify-content:center;">
                                        {{ strtoupper(substr($au->name,0,1).substr($au->last_name??'',0,1)) }}
                                    </span>
                                    @endforeach
                                    @if($data['assigned_users']->count() > 5)
                                    <span style="font-size:0.7rem;color:var(--text-muted);">+{{ $data['assigned_users']->count()-5 }}</span>
                                    @endif
                                </div>
                                @endif

                                <div class="company-actions" style="display:flex; gap:0.5rem;">
                                    <a href="{{ route('accountant.space.switch', $comp->id) }}" class="btn-work" style="flex:1; text-align:center; justify-content:center;">
                                        <i class="fas fa-arrow-right"></i> Accéder
                                    </a>

                                    {{-- Suppression : le gérant pour un dossier de cabinet, le créateur sinon.
                                         Impossible si la comptabilité contient des écritures. --}}
                                    @if($data['peut_supprimer'] ?? false)
                                        @php $bloquee = ($data['entries_count'] ?? 0) > 0; @endphp
                                        <button type="button"
                                                class="btn-work"
                                                style="flex:0 0 auto; padding:0 0.9rem; background:{{ $bloquee ? 'rgba(148,163,184,0.15)' : 'rgba(239,68,68,0.12)' }}; color:{{ $bloquee ? '#94a3b8' : '#ef4444' }}; {{ $bloquee ? 'cursor:not-allowed;' : '' }}"
                                                @if($bloquee)
                                                    disabled
                                                    title="Suppression impossible : {{ $data['entries_count'] }} écriture(s) enregistrée(s)"
                                                @else
                                                    title="Supprimer cette comptabilité"
                                                    onclick="ouvrirSuppressionEntreprise({{ $comp->id }}, @js($comp->company_name))"
                                                @endif>
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @empty
                        {{-- Un espace vide sans explication fait croire a une panne. On dit
                             pourquoi il l'est : appartenir a un cabinet ne donne acces a
                             aucune comptabilite, il faut qu'on vous en confie. --}}
                        <div class="dark-card text-center" style="grid-column:1/-1;padding:3rem;">
                            <i class="fas fa-building" style="font-size:2.5rem;color:var(--text-muted);display:block;margin-bottom:1rem;"></i>
                            <div style="font-weight:700;color:var(--text-primary);margin-bottom:0.5rem;">Aucune comptabilité ne vous est confiée</div>

                            @if($informations['est_gerant'] ?? false)
                                <div style="color:var(--text-muted);font-size:0.82rem;margin-bottom:1.5rem;">
                                    Vous gérez le cabinet, mais aucun dossier ne lui est encore rattaché.
                                    Créez la première entreprise pour commencer.
                                </div>
                            @elseif(!empty($informations['cabinet']))
                                <div style="color:var(--text-muted);font-size:0.82rem;margin-bottom:1.5rem;line-height:1.6;">
                                    Vous appartenez au cabinet <strong>{{ $informations['cabinet'] }}</strong>.
                                    <br>Appartenir à un cabinet ne donne accès à aucune comptabilité :
                                    le responsable doit vous confier les dossiers un par un.
                                    <br><span style="font-size:0.76rem;">Demandez-lui de vous les affecter — ce n'est pas une panne.</span>
                                </div>
                            @else
                                <div style="color:var(--text-muted);font-size:0.82rem;margin-bottom:1.5rem;">
                                    Créez votre première entreprise pour commencer.
                                </div>
                            @endif

                            <button class="btn-work" onclick="document.getElementById('modal-new-company').classList.add('show')" style="flex:0;margin:0 auto;">
                                <i class="fas fa-plus"></i> Créer une société
                            </button>
                        </div>
                        @endforelse
                    </div>
                    <div id="company-filter-empty" class="dark-card text-center" style="grid-column:1/-1;padding:1.5rem;display:none;">
                        <i class="fas fa-filter" style="font-size:1.8rem;color:var(--text-muted);display:block;margin-bottom:0.75rem;"></i>
                        <div style="font-weight:700;color:var(--text-primary);margin-bottom:0.35rem;">Aucune entreprise ne correspond à ces filtres.</div>
                        <div style="color:var(--text-muted);font-size:0.82rem;">Modifiez la recherche, l'entreprise ou l'utilisateur sélectionné.</div>
                    </div>
                </div>

                <!-- ──────────────── COLLABORATEURS ──────────────── -->
                <div class="page-section {{ $pageEspace === 'collaborators' ? 'active' : '' }}" id="section-collaborators">
                    <div class="row g-4">
                        <!-- Formulaire affecter -->
                        <div class="col-12">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;"><i class="fas fa-user-plus me-2"></i>Affecter un collaborateur</div>
                                <form method="POST" action="{{ route('accountant.space.assign') }}">
                                    @csrf
                                    <div class="row g-3">
                                        <div class="col-md-4">
                                            <label class="dark-label">Entreprise cible</label>
                                            <select name="company_id" class="dark-input" required>
                                                <option value="" disabled selected>Choisir une entreprise</option>
                                                @foreach($companiesData as $d)
                                                <option value="{{ $d['model']->id }}">{{ $d['model']->company_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="dark-label">Collaborateur</label>
                                            <select id="assign_collaborator_select" name="user_id" class="dark-input" required>
                                                <option value="" disabled selected>Choisir un collaborateur</option>
                                                @foreach($assignableCollaborators as $c)
                                                {{-- On ne cite que mes sociétés : celles des autres gérants ne sont pas affichées --}}
                                                <option value="{{ $c->id }}">{{ $c->name }} {{ $c->last_name }}@if($c->linked_companies->count()) - {{ $c->linked_companies->pluck('name')->join(', ') }}@endif</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="dark-label">Étendue de l'accès sur cette comptabilité</label>
                                            <select name="acces" id="assign_acces" class="dark-input" required>
                                                <option value="total" selected>Accès total au dossier (par défaut)</option>
                                                <option value="habilitations">Restreindre : habilitations à cocher</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="mt-3" id="assign_habilitations">
                                        <div class="dark-label mb-2">
                                            Ces droits ne valent que pour l'entreprise choisie. Ceux reçus ailleurs ne bougent pas.
                                        </div>
                                        @include('components.habilitations_grid', ['prefixe' => 'affect'])
                                    </div>

                                    <button type="submit" class="btn-work w-100 mt-3" style="justify-content:center;">
                                        <i class="fas fa-link me-1"></i>Lier à l'entreprise
                                    </button>
                                </form>
                            </div>
                        </div>
                        <!-- Tableau -->
                        <div class="col-12">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;"><i class="fas fa-users me-2"></i>Mes collaborateurs</div>
                                <div class="table-responsive">
                                    <table class="dark-table">
                                        <thead>
                                            <tr>
                                                <th>Collaborateur</th>
                                                <th>Email</th>
                                                <th>Entreprise(s)</th>
                                                <th>Rôle</th>
                                                <th>Statut</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($collaborators as $collab)
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="avatar-sm">{{ strtoupper(substr($collab->name,0,1).substr($collab->last_name??'',0,1)) }}</div>
                                                        <span style="color:var(--text-primary);font-weight:600;">{{ $collab->name }} {{ $collab->last_name }}</span>
                                                    </div>
                                                    @if($collab->creator)
                                                    <div style="font-size:0.7rem;color:var(--text-muted);">Invité par {{ $collab->creator->name }} {{ $collab->creator->last_name }}</div>
                                                    @endif
                                                </td>
                                                <td>{{ $collab->email_adresse }}</td>
                                                <td>
                                                    {{-- Uniquement les sociétés que je gère : celles des autres gérants ne sont pas les miennes --}}
                                                    @if($collab->linked_companies->count() > 0)
                                                        @foreach($collab->linked_companies as $company)
                                                            <div style="display:flex;align-items:center;gap:0.4rem;flex-wrap:wrap;margin-bottom:0.25rem;">
                                                                <span style="font-size:0.75rem;font-weight:700;color:var(--text-primary);">{{ Str::limit($company['name'], 18) }}</span>
                                                                            </div>
                                                        @endforeach
                                                    @elseif($collab->du_cabinet ?? false)
                                                        {{-- Membre du cabinet sans dossier confie : il doit figurer ici,
                                                             avec son adresse, sinon on ne peut meme pas lui en confier un. --}}
                                                        <span style="color:#60a5fa;font-size:0.76rem;font-weight:700;">
                                                            <i class="fas fa-building-user"></i> Membre du cabinet
                                                        </span>
                                                        <div style="color:var(--text-muted);font-size:0.7rem;">aucun dossier confié</div>
                                                    @else
                                                        <span style="color:var(--text-muted);font-size:0.8rem;">Aucune entreprise</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge-role badge-{{ $collab->role }}">
                                                        {{ $collab->role === 'admin' ? 'Accès total' : 'Sur habilitations' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if($collab->is_active)
                                                    <span style="background:rgba(16,185,129,0.1);color:#34d399;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.65rem;font-weight:700;">Actif</span>
                                                    @else
                                                    <span style="background:rgba(244,63,94,0.1);color:#fb7185;padding:0.25rem 0.6rem;border-radius:6px;font-size:0.65rem;font-weight:700;">Inactif</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;">
                                                        @if($collab->linked_companies->count() > 0)
                                                        {{-- On ne propose au détachement que les sociétés que je gère et
                                                             auxquelles je l'ai lié (liste préparée dans le contrôleur).
                                                             json_encode hors directive @json : une virgule dans l'expression
                                                             privait Blade de ses options d'échappement. --}}
                                                        <button type="button" class="btn-danger-sm" onclick="openDetachCollaboratorModal({{ $collab->id }}, this)" title="Retirer {{ $collab->name }} d'une ou plusieurs de mes entreprises"
                                                            data-companies="{{ json_encode($collab->linked_companies, JSON_UNESCAPED_UNICODE) }}">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        @else
                                                        <span style="color:var(--text-muted);font-size:0.8rem;">Aucune entreprise assignée</span>
                                                        @endif
                                                        <button type="button" class="btn-secondary-sm" onclick="selectCollaboratorForAssign({{ $collab->id }})" title="Affecter à une autre société">
                                                            <i class="fas fa-link"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            @empty
                                            <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:2rem;">
                                                Aucun collaborateur — ni dans vos dossiers, ni dans votre cabinet.
                                            </td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ──────────────── FUSION ──────────────── -->
                <div class="page-section {{ $pageEspace === 'fusion' ? 'active' : '' }}" id="section-fusion">
                    <div class="row g-4">
                        <div class="col-lg-6">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;"><i class="fas fa-exchange-alt me-2"></i>Déverser la configuration</div>
                                <div class="space-alert info mb-4">
                                    <i class="fas fa-info-circle"></i>
                                    Copie la structure (plan, journaux, tiers) d'une société source vers une cible. Aucune écriture n'est transférée.
                                </div>
                                <form method="POST" action="{{ route('accountant.space.fusion') }}" onsubmit="return confirm('Confirmer le déversement ?');">
                                    @csrf
                                    <div class="mb-3">
                                        <label class="dark-label">Source (données à copier)</label>
                                        <select name="source_company_id" class="dark-input">
                                            @foreach($companiesData as $d)
                                            <option value="{{ $d['model']->id }}">{{ $d['model']->company_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="dark-label">Cible (destination)</label>
                                        <select name="target_company_id" class="dark-input">
                                            @foreach($companiesData as $d)
                                            <option value="{{ $d['model']->id }}">{{ $d['model']->company_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-4">
                                        <label class="dark-label" style="margin-bottom:0.75rem;">Éléments à copier</label>
                                        <div class="d-flex flex-column gap-2">
                                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;font-size:0.85rem;color:var(--text-secondary);">
                                                <input type="checkbox" name="scope[]" value="accounts" checked style="accent-color:var(--blue);"> Plan Comptable
                                            </label>
                                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;font-size:0.85rem;color:var(--text-secondary);">
                                                <input type="checkbox" name="scope[]" value="journals" checked style="accent-color:var(--blue);"> Codes Journaux
                                            </label>
                                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;font-size:0.85rem;color:var(--text-secondary);">
                                                <input type="checkbox" name="scope[]" value="tiers" style="accent-color:var(--blue);"> Fiches Tiers
                                            </label>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn-work w-100" style="justify-content:center;">
                                        <i class="fas fa-rocket me-1"></i>Lancer le déversement
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <div class="dark-card" style="height:100%;">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--text-muted);margin-bottom:1.25rem;"><i class="fas fa-info-circle me-2"></i>Comment ça fonctionne</div>
                                <div style="color:var(--text-secondary);font-size:0.85rem;line-height:1.8;">
                                    <p class="mb-3">Le déversement inter-sociétés standardise vos comptabilités :</p>
                                    <ul style="padding-left:1.2rem;display:flex;flex-direction:column;gap:0.75rem;">
                                        <li><strong style="color:var(--text-primary);">Doublons ignorés :</strong> Si un compte existe déjà dans la cible, il est conservé.</li>
                                        <li><strong style="color:var(--text-primary);">Isolation totale :</strong> Les écritures et transactions restent dans leurs dossiers.</li>
                                        <li><strong style="color:var(--text-primary);">Rapide :</strong> Idéal pour déployer un plan comptable type sur de nouvelles structures.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ──────────────── MESSAGERIE ──────────────── -->
                <div class="page-section {{ $pageEspace === 'chat' ? 'active' : '' }}" id="section-chat">
                    <div class="chat-wrap">
                        <div class="chat-contacts">
                            <div style="padding:0.85rem 1rem;font-size:0.62rem;font-weight:800;text-transform:uppercase;letter-spacing:0.1em;color:var(--text-muted);border-bottom:1px solid var(--space-border);">Contacts</div>
                            @forelse($chatUsers as $cu)
                            <div class="chat-contact-item" id="contact-{{ $cu->id }}"
                                 onclick="openChat({{ $cu->id }},'{{ $cu->name }} {{ $cu->last_name }}','{{ strtoupper(substr($cu->name,0,1).substr($cu->last_name??'',0,1)) }}')">
                                <div class="avatar-sm">{{ strtoupper(substr($cu->name,0,1).substr($cu->last_name??'',0,1)) }}</div>
                                <div>
                                    <div style="color:var(--text-primary);font-size:0.82rem;font-weight:700;">{{ $cu->name }} {{ $cu->last_name }}</div>
                                    <div style="color:var(--text-muted);font-size:0.68rem;">{{ $cu->role }}</div>
                                </div>
                            </div>
                            @empty
                            <div style="padding:2rem;text-align:center;color:var(--text-muted);font-size:0.8rem;">Aucun contact</div>
                            @endforelse
                        </div>
                        <div class="chat-main">
                            <div class="chat-header" id="chat-header">
                                <div style="color:var(--text-muted);font-size:0.85rem;">Sélectionnez un contact</div>
                            </div>
                            <div class="chat-messages" id="chat-messages">
                                <div style="text-align:center;color:var(--text-muted);padding:4rem 0;">
                                    <i class="fas fa-comments" style="font-size:2.5rem;display:block;margin-bottom:0.75rem;"></i>
                                    Choisissez un contact pour démarrer
                                </div>
                            </div>
                            <div class="chat-input-area" id="chat-input-area" style="display:none;">
                                <input type="hidden" id="current_recipient_id">
                                <textarea class="chat-input" id="chat-msg-input" rows="1" placeholder="Écrire un message..."></textarea>
                                <button class="chat-send" onclick="sendMsg()"><i class="fas fa-paper-plane"></i></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ──────────────── INFORMATIONS ──────────────── -->
                {{-- Page de lecture seule. Le gérant y voit tout son cabinet ;
                     un collaborateur n'y voit que ce qui le concerne. --}}
                <div class="page-section {{ $pageEspace === 'informations' ? 'active' : '' }}" id="section-informations">
                    <div class="row g-4">
                        <div class="col-12">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;">
                                    <i class="fas fa-circle-info me-2"></i>{{ $informations['est_gerant'] ? 'Mon cabinet' : 'Mes rattachements' }}
                                </div>

                                @forelse($informations['cabinets'] as $cab)
                                <div class="row g-3 mb-3 pb-3" style="border-bottom:1px solid rgba(148,163,184,0.15);">
                                    <div class="col-md-4">
                                        <div class="dark-label">Cabinet</div>
                                        <div style="font-weight:800;color:var(--text-primary);font-size:1.05rem;">{{ $cab['nom'] }}</div>
                                        <div style="font-size:0.75rem;color:var(--text-muted);">Ouvert le {{ $cab['cree_le'] }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="dark-label">Code cabinet</div>
                                        <div style="font-family:monospace;font-weight:800;color:var(--blue);font-size:1.05rem;">{{ $cab['code'] }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="dark-label">Gérant</div>
                                        <div style="font-weight:700;color:var(--text-primary);">{{ $cab['gerant'] }}</div>
                                        @if($cab['est_gerant'])
                                        <span style="background:rgba(59,130,246,0.12);color:#60a5fa;padding:0.15rem 0.5rem;border-radius:6px;font-size:0.65rem;font-weight:800;">C'EST VOUS</span>
                                        @endif
                                    </div>
                                </div>
                                @empty
                                <div style="color:var(--text-muted);font-size:0.9rem;">
                                    Aucun cabinet ne vous est rattaché. Les comptabilités que vous créez restent les vôtres.
                                </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Le titulaire fait partie du personnel : sa fiche figure ici,
                             avec de quoi remplacer un mot de passe oublié. --}}
                        <div class="col-12">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;">
                                    <i class="fas fa-id-badge me-2"></i>Ma fiche
                                </div>
                                <div class="row g-3 align-items-start">
                                    <div class="col-md-3">
                                        <div class="dark-label">Nom</div>
                                        <div style="font-weight:800;color:var(--text-primary);font-size:1.02rem;">
                                            {{ auth()->user()->name }} {{ auth()->user()->last_name }}
                                        </div>
                                        <div style="font-size:0.75rem;color:var(--text-muted);">
                                            {{ $informations['est_gerant'] ? 'Gérant du cabinet' : (auth()->user()->isAdmin() ? 'Accès total' : 'Sur habilitations') }}
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="dark-label">Adresse e-mail</div>
                                        <div style="font-weight:700;color:var(--text-primary);word-break:break-all;">
                                            {{ auth()->user()->email_adresse }}
                                        </div>
                                        <div style="font-size:0.75rem;color:var(--text-muted);">Identifiant de connexion</div>
                                    </div>
                                    <div class="col-md-6">
                                        <form method="POST" action="{{ route('accountant.space.password') }}" class="row g-2 align-items-end">
                                            @csrf
                                            <input type="hidden" name="form_origin" value="password">
                                            <div class="col-sm-5">
                                                <label class="dark-label">Nouveau mot de passe</label>
                                                <input type="password" name="password" class="dark-input @error('password') field-invalid @enderror"
                                                       required minlength="8" placeholder="Au moins 8 caractères" autocomplete="new-password">
                                            </div>
                                            <div class="col-sm-4">
                                                <label class="dark-label">Confirmer</label>
                                                <input type="password" name="password_confirmation" class="dark-input"
                                                       required minlength="8" placeholder="Retapez-le" autocomplete="new-password">
                                            </div>
                                            <div class="col-sm-3">
                                                <button type="submit" class="btn-work w-100" style="justify-content:center;">
                                                    <i class="fas fa-key me-1"></i>Changer
                                                </button>
                                            </div>
                                            @error('password')
                                            <div class="col-12"><div class="field-error">{{ $message }}</div></div>
                                            @enderror
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-7">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;">
                                    <i class="fas fa-building me-2"></i>{{ $informations['est_gerant'] ? 'Comptabilités du cabinet' : 'Les comptabilités que j\'ai créées' }}
                                </div>
                                <div class="table-responsive">
                                    <table class="dark-table">
                                        <thead>
                                            <tr>
                                                <th>Comptabilité</th>
                                                <th>Code</th>
                                                <th>Créée par</th>
                                                <th>Collaborateurs</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($informations['societes'] as $soc)
                                            <tr>
                                                <td>
                                                    <span style="color:var(--text-primary);font-weight:700;">{{ $soc['nom'] }}</span>
                                                    <div style="font-size:0.7rem;color:var(--text-muted);">Créée le {{ $soc['cree_le'] }}</div>
                                                </td>
                                                <td style="font-family:monospace;">{{ $soc['code'] }}</td>
                                                <td>{{ $soc['createur'] }}</td>
                                                <td>
                                                    @forelse($soc['collaborateurs'] as $membre)
                                                    <div style="font-size:0.78rem;margin-bottom:0.2rem;">
                                                        <span style="color:var(--text-primary);font-weight:600;">{{ $membre['nom'] }}</span>
                                                        <span style="color:var(--text-muted);"> — {{ $membre['acces'] }}</span>
                                                    </div>
                                                    @empty
                                                    <span style="color:var(--text-muted);font-size:0.8rem;">Personne d'autre</span>
                                                    @endforelse
                                                </td>
                                            </tr>
                                            @empty
                                            <tr><td colspan="4" style="text-align:center;color:var(--text-muted);padding:2rem;">Aucune comptabilité</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-lg-5">
                            <div class="dark-card">
                                <div style="font-size:0.65rem;font-weight:800;text-transform:uppercase;letter-spacing:0.08em;color:var(--blue);margin-bottom:1.25rem;">
                                    <i class="fas fa-users me-2"></i>Le personnel et ses droits
                                </div>
                                @forelse($informations['collaborateurs'] as $membre)
                                <div class="mb-3 pb-3" style="border-bottom:1px solid rgba(148,163,184,0.15);">
                                    <div style="font-weight:700;color:var(--text-primary);">
                                        {{ $membre['nom'] }}
                                        @if($membre['c_est_vous'] ?? false)
                                        <span style="background:rgba(59,130,246,0.12);color:#60a5fa;padding:0.1rem 0.45rem;border-radius:6px;font-size:0.62rem;font-weight:800;">VOUS</span>
                                        @endif
                                        @if($membre['cree_par_vous'])
                                        <span style="background:rgba(16,185,129,0.12);color:#34d399;padding:0.1rem 0.45rem;border-radius:6px;font-size:0.62rem;font-weight:800;">CRÉÉ PAR VOUS</span>
                                        @endif
                                    </div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);margin-bottom:0.4rem;">{{ $membre['email'] }}</div>
                                    @foreach($membre['dossiers'] as $dossier)
                                    <div style="font-size:0.78rem;">
                                        <i class="fas fa-caret-right" style="color:var(--blue);"></i>
                                        {{ $dossier['societe'] }} — <span style="color:var(--text-muted);">{{ $dossier['acces'] }}</span>
                                    </div>
                                    @endforeach
                                </div>
                                @empty
                                <div style="color:var(--text-muted);font-size:0.9rem;">Personne n'est encore rattaché à vos comptabilités.</div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
        </div>
    </div>
</div>
</div>

<!-- ══════════ MODALS ══════════ -->

<!-- Nouvelle Société -->
<div class="dark-modal-backdrop" id="modal-new-company" onclick="if(event.target===this)this.classList.remove('show')">
    <div class="dark-modal large">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h5 style="font-weight:800;color:var(--text-primary);margin:0;"><i class="fas fa-building me-2" style="color:var(--blue);"></i>Créer une nouvelle société</h5>
            <button class="modal-close" onclick="document.getElementById('modal-new-company').classList.remove('show')">✕</button>
        </div>
        <div class="space-alert info mb-4"><i class="fas fa-key"></i>Un code d'accès unique sera généré automatiquement.</div>
        <form method="POST" action="{{ route('accountant.space.company.store') }}"
              style="display:flex;flex-direction:column;min-height:0;flex:1 1 auto;">
            @csrf
            {{-- Permet de rouvrir la bonne modale après un échec de validation --}}
            <input type="hidden" name="form_origin" value="company">
            <div class="row g-3 corps-defilant">
                <div class="col-md-6">
                    <label class="dark-label">Nom de la société *</label>
                    <input type="text" name="company_name" class="dark-input @error('company_name') field-invalid @enderror" required placeholder="Ex: Groupe ABC SARL" value="{{ old('company_name') }}">
                    @error('company_name')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                @php $companyFailed = old('form_origin') === 'company'; @endphp
                <div class="col-md-6">
                    <label class="dark-label">Mail société <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(facultatif)</span></label>
                    <input type="email" name="email_adresse" class="dark-input @if($companyFailed && $errors->has('email_adresse')) field-invalid @endif" placeholder="contact@société.com" value="{{ $companyFailed ? old('email_adresse') : '' }}">
                    @if($companyFailed && $errors->has('email_adresse'))
                    <div class="field-error">{{ $errors->first('email_adresse') }}</div>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="dark-label">Activité *</label>
                    <input type="text" name="activity" class="dark-input @error('activity') field-invalid @enderror" required placeholder="Commerce, BTP..." value="{{ old('activity') }}">
                    @error('activity')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6"><label class="dark-label">Forme juridique *</label>
                    <select name="juridique_form" class="dark-input @error('juridique_form') field-invalid @enderror" required>
                        @foreach(['SARL','SA','SAS','SASU','SNC','EI','Association','ONG'] as $forme)
                        <option value="{{ $forme }}" @selected(old('juridique_form') === $forme)>{{ $forme }}</option>
                        @endforeach
                    </select>
                    @error('juridique_form')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6"><label class="dark-label">Capital social <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(optionnel)</span></label>
                    <input type="number" name="social_capital" class="dark-input @error('social_capital') field-invalid @enderror" placeholder="1000000" value="{{ old('social_capital') }}">
                    @error('social_capital')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-6"><label class="dark-label">Téléphone <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(optionnel)</span></label>
                    <input type="text" name="phone_number" class="dark-input @error('phone_number') field-invalid @enderror" placeholder="+225 XX XX XX XX" value="{{ old('phone_number') }}">
                    @error('phone_number')<div class="field-error">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-8"><label class="dark-label">Adresse <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(optionnel)</span></label><input type="text" name="adresse" class="dark-input" placeholder="Rue, Quartier..." value="{{ old('adresse') }}"></div>
                <div class="col-md-4"><label class="dark-label">Code postal <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(optionnel)</span></label><input type="text" name="code_postal" class="dark-input" placeholder="01 BP..." value="{{ old('code_postal') }}"></div>
                <div class="col-md-6"><label class="dark-label">Ville <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(optionnel)</span></label><input type="text" name="city" class="dark-input" placeholder="Abidjan" value="{{ old('city') }}"></div>
                <div class="col-md-6"><label class="dark-label">Pays <span style="color:var(--text-muted);font-weight:500;font-size:0.7rem;">(optionnel)</span></label><input type="text" name="country" class="dark-input" placeholder="Côte d'Ivoire" value="{{ old('country') }}"></div>
            </div>
            <div class="d-flex gap-2 mt-4 justify-content-end">
                <button type="button" class="btn-secondary-dark" onclick="document.getElementById('modal-new-company').classList.remove('show')">Annuler</button>
                <button type="submit" class="btn-work" style="flex:0;padding:0.6rem 1.5rem;"><i class="fas fa-plus me-1"></i>Créer</button>
            </div>
        </form>
    </div>
</div>

<!-- Nouveau Membre -->
<div class="dark-modal-backdrop" id="modal-new-member" onclick="if(event.target===this)this.classList.remove('show')">
    <div class="dark-modal large">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div style="display:flex;align-items:center;gap:0.75rem;">
                <i class="fas fa-user-plus me-2" style="color:var(--green);"></i>
                <div style="display:flex;gap:0.5rem;align-items:center;">
                    <button type="button" id="mode_invite" class="mode-btn" style="background:none;border:none;font-weight:800;color:var(--text-primary);">Inviter</button>
                    <span style="color:var(--text-muted);">/</span>
                    <button type="button" id="mode_create" class="mode-btn" style="background:none;border:none;font-weight:800;color:var(--text-muted);">Créer</button>
                </div>
            </div>
            <button class="modal-close" onclick="document.getElementById('modal-new-member').classList.remove('show')">✕</button>
        </div>
        <form method="POST" id="newMemberForm" action="{{ route('accountant.space.member.store') }}"
              style="display:flex;flex-direction:column;min-height:0;flex:1 1 auto;">
            @csrf
            {{-- Permet de rouvrir la bonne modale après un échec de validation --}}
            <input type="hidden" name="form_origin" value="member">
            @php $memberFailed = old('form_origin') === 'member'; @endphp
            <div class="row g-3 corps-defilant">
                <div class="col-6 member-name-fields"><label class="dark-label">Prénom *</label><input type="text" id="member_name" name="name" class="dark-input @error('name') field-invalid @enderror" required placeholder="Jean" value="{{ $memberFailed ? old('name') : '' }}"></div>
                <div class="col-6 member-name-fields"><label class="dark-label">Nom *</label><input type="text" id="member_last_name" name="last_name" class="dark-input @error('last_name') field-invalid @enderror" required placeholder="DUPONT" value="{{ $memberFailed ? old('last_name') : '' }}"></div>
                <div class="col-12">
                    <label class="dark-label">Email *</label>
                    <input type="email" id="member_email_adresse" name="email_adresse" class="dark-input @if($memberFailed && $errors->has('email_adresse')) field-invalid @endif" required placeholder="jean@email.com" value="{{ $memberFailed ? old('email_adresse') : '' }}">
                    @if($memberFailed && $errors->has('email_adresse'))
                    <div class="field-error">{{ $errors->first('email_adresse') }}</div>
                    @endif
                    <div id="member_email_status" style="margin-top:0.45rem;font-size:0.82rem;color:var(--text-muted);min-height:1.2rem;"></div>
                </div>
                <div class="col-12" id="member_password_field"><label class="dark-label">Mot de passe *</label><input type="password" id="member_password" name="password" class="dark-input" placeholder="Minimum 6 caractères"></div>
                <input type="hidden" id="member_mode" name="mode" value="invite">

                <div class="col-12 member-acces-fields">
                    <label class="dark-label">Étendue de l'accès</label>
                    <select name="acces" id="member_acces" class="dark-input">
                        <option value="total" selected>Accès total au dossier (par défaut)</option>
                        <option value="habilitations">Restreindre : habilitations à cocher</option>
                    </select>
                </div>
                <div class="col-12 member-acces-fields" id="member_habilitations">
                    @include('components.habilitations_grid', ['prefixe' => 'membre'])
                </div>
            </div>
            <div class="d-flex gap-2 mt-4 justify-content-end">
                <button type="button" class="btn-secondary-dark" onclick="document.getElementById('modal-new-member').classList.remove('show')">Annuler</button>
                <button type="submit" id="newMemberSubmit" class="btn-work" style="flex:0;padding:0.6rem 1.5rem;background:linear-gradient(135deg,#059669,#10b981);"><i class="fas fa-user-plus me-1"></i>Créer</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de désaffectation -->
<div class="dark-modal-backdrop" id="modal-detach-collaborator" onclick="if(event.target===this)this.classList.remove('show')">
    <div class="dark-modal">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <h5 style="font-weight:800;color:var(--text-primary);margin:0;"><i class="fas fa-trash me-2" style="color:#ef4444;"></i>Désaffecter un collaborateur</h5>
            <button class="modal-close" onclick="document.getElementById('modal-detach-collaborator').classList.remove('show')">✕</button>
        </div>
        <form id="detachCollaboratorForm" method="POST" action="{{ route('accountant.space.remove_user') }}">
            @csrf
            <input type="hidden" name="user_id" id="detach_user_id">
            <div style="margin-bottom:1rem;color:var(--text-muted);font-size:0.92rem;">Choisissez les sociétés à supprimer pour ce collaborateur. Cochez au moins une société puis validez.</div>
            <div id="detach_companies_list" style="display:flex;flex-direction:column;gap:0.75rem;margin-bottom:1rem;"></div>
            <button type="button" id="detach_select_all_btn" class="btn-secondary-sm" style="margin-bottom:1rem;" onclick="toggleDetachAll(true)">Tout sélectionner</button>
            <div class="d-flex gap-2 mt-4 justify-content-end">
                <button type="button" class="btn-secondary-dark" onclick="document.getElementById('modal-detach-collaborator').classList.remove('show')">Annuler</button>
                <button type="button" class="btn-work" onclick="submitDetachCollaborator()" style="flex:0;padding:0.6rem 1.5rem;">Valider</button>
            </div>
        </form>
    </div>
</div>

@if($errors->any() && old('form_origin'))
<script>
// Après un échec de validation, on rouvre la modale concernée avec les valeurs
// déjà saisies : l'utilisateur voit immédiatement le champ à corriger.
document.addEventListener('DOMContentLoaded', function () {
    const origin = @json(old('form_origin'));
    const modalId = origin === 'company' ? 'modal-new-company' : 'modal-new-member';
    const modal = document.getElementById(modalId);
    if (modal) modal.classList.add('show');

    const alertBox = document.getElementById('validation-errors');
    if (alertBox) alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
});
</script>
@endif

<script>
// La grille d'habilitations ne sert que si l'accès n'est pas total.
document.addEventListener('DOMContentLoaded', function () {
    [['assign_acces', 'assign_habilitations'], ['member_acces', 'member_habilitations']].forEach(function (paire) {
        const choix = document.getElementById(paire[0]);
        const grille = document.getElementById(paire[1]);
        if (!choix || !grille) return;

        function refleter() {
            grille.style.display = choix.value === 'total' ? 'none' : '';
        }

        choix.addEventListener('change', refleter);
        refleter();
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const emailInput = document.getElementById('member_email_adresse');
    const emailStatus = document.getElementById('member_email_status');
    const nameInput = document.getElementById('member_name');
    const lastNameInput = document.getElementById('member_last_name');
    const passwordField = document.getElementById('member_password_field');
    const submitBtn = document.getElementById('newMemberSubmit');
    const modeInviteBtn = document.getElementById('mode_invite');
    const modeCreateBtn = document.getElementById('mode_create');
    const memberModeInput = document.getElementById('member_mode');
    const nameFieldCols = document.querySelectorAll('.member-name-fields');
    const selectedCollaboratorId = '{{ $selectedCollaboratorId ?? '' }}';
    let currentFoundUser = null;

    if (!emailInput) return;

    // Mode par défaut : invite — sauf après un échec de validation, où l'on
    // restaure le mode utilisé lors de la tentative.
    setMode(@json(old('form_origin') === 'member' ? (old('mode') ?: 'invite') : 'invite'));
    if (selectedCollaboratorId) {
        const assignSelect = document.getElementById('assign_collaborator_select');
        if (assignSelect) {
            assignSelect.value = selectedCollaboratorId;
        }
    }

    modeInviteBtn.addEventListener('click', function () { setMode('invite'); });
    modeCreateBtn.addEventListener('click', function () { setMode('create'); });

    let timeout;
    emailInput.addEventListener('input', function () {
        clearTimeout(timeout);
        timeout = setTimeout(checkEmailExists, 600);
    });

    function setMode(mode) {
        memberModeInput.value = mode;
        if (mode === 'invite') {
            nameFieldCols.forEach(n => n.style.display = 'none');
            passwordField.style.display = 'none';
            modeInviteBtn.style.color = 'var(--text-primary)';
            modeCreateBtn.style.color = 'var(--text-muted)';
            submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Inviter';
            submitBtn.disabled = !currentFoundUser;
            if (!currentFoundUser) {
                updateEmailStatus('Saisissez l’email existant pour inviter ou passez en mode Créer.', 'var(--text-muted)');
            }
            nameInput.readOnly = false;
            lastNameInput.readOnly = false;
        } else {
            nameFieldCols.forEach(n => n.style.display = 'block');
            passwordField.style.display = '';
            modeInviteBtn.style.color = 'var(--text-muted)';
            modeCreateBtn.style.color = 'var(--text-primary)';
            submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Créer';
            submitBtn.disabled = false;
            if (currentFoundUser) {
                updateEmailStatus('Cet email existe déjà. Passez en mode Inviter pour sélectionner ce collaborateur.', 'var(--rose)');
            } else {
                updateEmailStatus('', 'var(--text-muted)');
            }
            nameInput.readOnly = false;
            lastNameInput.readOnly = false;
        }
    }

    function updateEmailStatus(message, color) {
        if (!emailStatus) return;
        emailStatus.textContent = message;
        emailStatus.style.color = color;
    }

    function checkEmailExists() {
        const email = emailInput.value.trim();
        if (!email) {
            currentFoundUser = null;
            submitBtn.disabled = memberModeInput.value === 'invite';
            updateEmailStatus('', 'var(--text-muted)');
            return;
        }

        fetch('{{ route('accountant.space.user.by_email') }}?email=' + encodeURIComponent(email), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(resp => resp.json())
        .then(data => {
            if (data && data.found) {
                currentFoundUser = data.user;
                nameInput.value = data.user.name || '';
                lastNameInput.value = data.user.last_name || '';
                nameFieldCols.forEach(n => n.style.display = 'block');
                nameInput.readOnly = true;
                lastNameInput.readOnly = true;
                passwordField.style.display = 'none';
                modeInviteBtn.style.color = 'var(--text-primary)';
                modeCreateBtn.style.color = 'var(--text-muted)';
                const assignSelect = document.getElementById('assign_collaborator_select');
                const alreadyInDropdown = assignSelect && assignSelect.querySelector(`option[value="${data.user.id}"]`);
                if (alreadyInDropdown) {
                    if (assignSelect) {
                        assignSelect.value = data.user.id;
                    }
                    submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Inviter';
                    submitBtn.disabled = true;
                    updateEmailStatus('Cet utilisateur est déjà présent dans la liste déroulante. Rendez-vous dans Mes collaborateurs pour l’affecter.', 'var(--text-primary)');
                    return;
                }

                if (memberModeInput.value === 'invite') {
                    submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Sélectionner';
                    submitBtn.disabled = false;
                    updateEmailStatus('Utilisateur existant trouvé. Cliquez sur Inviter pour sélectionner.', 'var(--green)');
                } else {
                    submitBtn.disabled = true;
                    updateEmailStatus('Cet email existe déjà. Passez en mode Inviter pour sélectionner ce collaborateur.', 'var(--rose)');
                }

                if (assignSelect) {
                    let option = assignSelect.querySelector(`option[value="${data.user.id}"]`);
                    if (!option) {
                        option = document.createElement('option');
                        option.value = data.user.id;
                        option.text = `${data.user.name} ${data.user.last_name} (${data.user.role || 'collaborateur'})`;
                        assignSelect.appendChild(option);
                    }
                    assignSelect.value = data.user.id;
                }
            } else {
                currentFoundUser = null;
                if (memberModeInput.value === 'invite') {
                    updateEmailStatus('Email incorrect ou inexistant. Passez en mode Créer pour ajouter ce collaborateur.', 'var(--rose)');
                    submitBtn.innerHTML = '<i class="fas fa-user-plus me-1"></i>Inviter';
                    submitBtn.disabled = true;
                    nameInput.readOnly = false;
                    lastNameInput.readOnly = false;
                } else {
                    submitBtn.disabled = false;
                    updateEmailStatus('Email libre : vous pouvez créer ce collaborateur.', 'var(--green)');
                }
            }
        })
        .catch(() => {
            // on error, do nothing
        });
    }
});
</script>
        </form>
    </div>
</div>

<script>
// ── NAVIGATION ──
function showSection(section) {
    document.querySelectorAll('.page-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.menu-link-new').forEach(l => {
        if (l.getAttribute('data-page-link')) {
            l.classList.remove('active');
        }
    });

    document.getElementById('section-' + section).classList.add('active');
    
    // Activer l'élément dans la sidebar principale
    const activeLink = document.querySelector(`.menu-link-new[data-page-link="${section}"]`);
    if (activeLink) {
        activeLink.classList.add('active');
    }

    if (section === 'chat') {
        const first = document.querySelector('.chat-contact-item');
        if (first) first.click();
    }
    history.replaceState(null, '', '?page=' + section);
}

function selectCollaboratorForAssign(userId) {
    const select = document.getElementById('assign_collaborator_select');
    if (!select) return;
    select.value = userId;
    // Jump to the affectation card to let the user pick company and role
    const section = document.getElementById('section-collaborators');
    if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

let companyStatusFilter = 'all';

function applyCompanyDirectoryFilters() {
    const cards = document.querySelectorAll('.company-card[data-company-status]');
    const emptyMessage = document.getElementById('company-filter-empty');
    const search = (document.getElementById('company-search')?.value || '').trim().toLocaleLowerCase();
    const companyId = document.getElementById('company-directory-filter')?.value || 'all';
    const userId = document.getElementById('company-user-filter')?.value || 'all';
    let shown = 0;

    cards.forEach(card => {
        const statusMatches = companyStatusFilter === 'all' || card.dataset.companyStatus === companyStatusFilter;
        const searchable = [
            card.dataset.companyName || '',
            card.dataset.companyActivity || '',
            card.dataset.companyCode || ''
        ].join(' ').toLocaleLowerCase();
        const searchMatches = !search || searchable.includes(search);
        const companyMatches = companyId === 'all' || card.dataset.companyId === companyId;
        const userIds = (card.dataset.referentielUserIds || '').split(',').filter(Boolean);
        const userMatches = userId === 'all' || userIds.includes(userId);
        const visible = statusMatches && searchMatches && companyMatches && userMatches;

        card.style.display = visible ? 'block' : 'none';
        if (visible) shown += 1;
    });

    if (emptyMessage) {
        emptyMessage.style.display = cards.length > 0 && shown === 0 ? 'block' : 'none';
    }
}

function filterCompanyCards(filter) {
    companyStatusFilter = filter;
    applyCompanyDirectoryFilters();
}

function setupCompanyFilters() {
    const buttons = document.querySelectorAll('.filter-pill');
    buttons.forEach(button => {
        button.addEventListener('click', () => {
            buttons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');
            filterCompanyCards(button.dataset.filter);
        });
    });

    ['company-search', 'company-directory-filter', 'company-user-filter'].forEach(id => {
        const control = document.getElementById(id);
        if (!control) return;
        control.addEventListener(id === 'company-search' ? 'input' : 'change', applyCompanyDirectoryFilters);
    });

    applyCompanyDirectoryFilters();
}

function openDetachCollaboratorModal(userId, button) {
    let companiesData = [];
    try {
        companiesData = button?.dataset?.companies ? JSON.parse(button.dataset.companies) : [];
    } catch (e) {
        console.error('Liste des sociétés illisible :', e, button?.dataset?.companies);
        companiesData = [];
    }
    const modal = document.getElementById('modal-detach-collaborator');
    const list = document.getElementById('detach_companies_list');
    const userInput = document.getElementById('detach_user_id');
    const selectAllBtn = document.getElementById('detach_select_all_btn');
    if (!modal || !list || !userInput || !selectAllBtn) return;

    userInput.value = userId;
    list.innerHTML = '';

    if (companiesData.length === 0) {
        list.innerHTML = '<div style="color:var(--text-muted);">Aucune entreprise à détacher.</div>';
        selectAllBtn.style.display = 'none';
    } else {
        companiesData.forEach(company => {
            // Construction par le DOM : un nom de société contenant < ou &
            // reste affiché tel quel au lieu d'être interprété comme du HTML.
            const label = document.createElement('label');
            label.setAttribute('style', 'display:flex;align-items:center;gap:0.65rem;cursor:pointer;color:var(--text-secondary);font-size:0.92rem;');

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.name = 'company_id[]';
            checkbox.value = company.id;
            checkbox.checked = true;
            checkbox.setAttribute('style', 'accent-color:var(--blue);');

            const span = document.createElement('span');
            span.textContent = company.name;

            label.appendChild(checkbox);
            label.appendChild(span);
            list.appendChild(label);
        });
        selectAllBtn.style.display = companiesData.length > 1 ? 'inline-flex' : 'none';
    }

    modal.classList.add('show');
}

function toggleDetachAll(selectAll) {
    const checkboxes = document.querySelectorAll('#detach_companies_list input[type="checkbox"]');
    checkboxes.forEach(cb => cb.checked = selectAll);
}

function submitDetachCollaborator() {
    const form = document.getElementById('detachCollaboratorForm');
    if (!form) return;
    const checked = form.querySelectorAll('input[name="company_id[]"]:checked');
    if (checked.length === 0) {
        alert('Veuillez sélectionner au moins une entreprise.');
        return;
    }
    form.submit();
}

setupCompanyFilters();

// Lire la page depuis l'URL
const urlPage = new URLSearchParams(window.location.search).get('page');
if (urlPage) showSection(urlPage);

// ── FILTRAGE KPIs FINANCIERS ──
function filterCompanyKpi(companyId) {
    const spans = document.querySelectorAll('#companies-kpi-data span');
    let ca = 0, ventes = 0, treso = 0, result = 0;
    spans.forEach(s => {
        if (companyId === 'all' || s.dataset.id === companyId) {
            ca += parseFloat(s.dataset.ca) || 0;
            ventes += parseInt(s.dataset.ventes) || 0;
            treso += parseFloat(s.dataset.treso) || 0;
            result += parseFloat(s.dataset.result) || 0;
        }
    });
    const fmt = n => Math.round(n).toLocaleString('fr-FR');
    const cards = document.querySelectorAll('#financial-kpis .kpi-card');
    cards[0].querySelector('.kpi-value').textContent = fmt(ca);
    cards[1].querySelector('.kpi-value').textContent = ventes;
    cards[2].querySelector('.kpi-value').textContent = fmt(treso);
    const resCard = cards[3];
    resCard.querySelector('.kpi-value').textContent = fmt(result);
    resCard.querySelector('.kpi-value').style.color = result >= 0 ? 'var(--green)' : 'var(--rose)';
}

// ── CHAT ──
let currentRecipient = null;

function openChat(id, name, initials) {
    currentRecipient = id;
    document.getElementById('current_recipient_id').value = id;
    document.querySelectorAll('.chat-contact-item').forEach(el => el.classList.remove('active'));
    const el = document.getElementById('contact-' + id);
    if (el) el.classList.add('active');
    document.getElementById('chat-header').innerHTML = `
        <div class="d-flex align-items-center gap-2">
            <div class="avatar-sm">${initials}</div>
            <div>
                <div style="color:var(--text-primary);font-weight:700;font-size:0.85rem;">${name}</div>
                <div style="color:var(--green);font-size:0.68rem;font-weight:600;"><i class="fas fa-circle" style="font-size:0.4rem;"></i> En ligne</div>
            </div>
        </div>`;
    document.getElementById('chat-input-area').style.display = 'flex';
    loadMessages(id);
}

function loadMessages(id) {
    fetch(`{{ route('accountant.space.chat.messages') }}?recipient_id=${id}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).then(r => r.json()).then(messages => {
        const c = document.getElementById('chat-messages');
        if (!messages.length) {
            c.innerHTML = '<div style="text-align:center;color:var(--text-muted);padding:2rem;font-size:0.82rem;">Aucun message. Dites bonjour ! 👋</div>';
            return;
        }
        c.innerHTML = messages.map(m => `
            <div style="display:flex;flex-direction:column;align-items:${m.is_me?'flex-end':'flex-start'};">
                <div class="${m.is_me?'msg-me':'msg-other'}">${m.message}</div>
                <div class="msg-time">${m.time}</div>
            </div>`).join('');
        c.scrollTop = c.scrollHeight;
    }).catch(()=>{});
}

function sendMsg() {
    const input = document.getElementById('chat-msg-input');
    const msg = input.value.trim();
    if (!msg || !currentRecipient) return;
    fetch('{{ route("accountant.space.chat.send") }}', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ recipient_id: currentRecipient, message: msg })
    }).then(() => { input.value = ''; loadMessages(currentRecipient); });
}

document.getElementById('chat-msg-input')?.addEventListener('keydown', e => {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendMsg(); }
});
</script>

{{-- Suppression d'une comptabilite --}}
<div class="modal fade" id="modal-delete-company" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border:0; border-radius:18px; overflow:hidden;">
            <div class="modal-header border-0" style="background:linear-gradient(135deg,#b91c1c,#ef4444); color:#fff;">
                <h5 class="modal-title fw-bold text-white"><i class="fas fa-trash me-2"></i>Supprimer la comptabilité</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-3">
                    Vous êtes sur le point de supprimer <strong id="delete-company-name"></strong>.
                </p>
                <ul class="text-muted mb-3 ps-3" style="font-size:0.85rem; line-height:1.6;">
                    <li>Le plan comptable, le plan tiers, les journaux et les exercices de cette comptabilité sont supprimés avec elle.</li>
                    <li>Tout est conservé <strong>30 jours</strong> dans l'Archive des suppressions.</li>
                    <li>Une comptabilité contenant des écritures ne peut pas être supprimée.</li>
                </ul>
                <div class="p-3 rounded-3" style="background:#fffbeb; border:1px solid #fde68a; font-size:0.82rem; color:#92400e;">
                    <strong>Action définitive après 30 jours.</strong> Confirmez uniquement si vous êtes certain.
                </div>
            </div>
            <div class="modal-footer border-0 px-4 pb-4 pt-0">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Annuler</button>
                <form id="form-delete-company" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        <i class="fas fa-trash me-2"></i>Supprimer définitivement
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function ouvrirSuppressionEntreprise(id, nom) {
        document.getElementById('delete-company-name').textContent = nom;
        document.getElementById('form-delete-company').action = '{{ url('mon-espace/company') }}/' + id;
        new bootstrap.Modal(document.getElementById('modal-delete-company')).show();
    }
</script>

</body>
</html>
