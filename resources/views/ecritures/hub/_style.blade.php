<style>
    body, .layout-page { background: #f5f7fb !important; }
    .content-wrapper.hb-page { padding: 12px 20px 20px !important; display: block !important; }
    .hb-page .hb-top > *, .hb-page .hb-sec-head > *, .hb-page .hb-sec-head > div > * { width: auto !important; max-width: none !important; }
    .hb-page { --bleu: #1e40af; --bleu2: #2563eb; --bord: #e5eaf2; --gris: #64748b; --encre: #0f172a; }

    .hb-top { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; background: #fff; border: 1px solid var(--bord);
              border-radius: 14px; padding: 10px 14px; margin-bottom: 14px; }
    .hb-top p { margin: 0; color: var(--gris); font-size: 12.5px; flex: 1 1 260px; }
    .hb-exo { display: inline-flex; align-items: center; gap: 7px; padding: 3px 10px 3px 4px; border-radius: 999px; background: #eff6ff;
              border: 1px solid #dbeafe; color: var(--bleu); font-size: 12px; font-weight: 800; white-space: nowrap; }
    .hb-exo i { width: 22px; height: 22px; border-radius: 50%; background: var(--bleu2); color: #fff; display: grid; place-items: center; font-size: 13px; }
    .hb-search { position: relative; flex: 0 0 260px; }
    .hb-search i { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .hb-search input { height: 36px; width: 260px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; padding: 0 10px 0 31px; font-size: 13px; outline: none; }
    .hb-search input:focus { border-color: #93c5fd; background: #fff; box-shadow: 0 0 0 3px rgba(37, 99, 235, .1); }
    .hb-btn { height: 36px; display: inline-flex; align-items: center; gap: 6px; padding: 0 12px; border-radius: 10px; border: 1px solid #e2e8f0;
              background: #fff; color: #475569; font-size: 12.5px; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .hb-btn:hover { color: var(--bleu); border-color: #bfdbfe; background: #f8fbff; }

    .hb-sec { background: #fff; border: 1px solid var(--bord); border-radius: 14px; margin-bottom: 12px; overflow: hidden; }
    .hb-sec-head { display: flex; align-items: center; gap: 10px; padding: 10px 14px; cursor: pointer; user-select: none; }
    .hb-sec-ico { width: 32px; height: 32px; border-radius: 10px; background: #eff6ff; color: var(--bleu2); display: grid; place-items: center; font-size: 17px; flex: 0 0 32px; }
    .hb-sec-head h2 { margin: 0 !important; font-size: 14px !important; font-weight: 800 !important; color: var(--encre); }
    .hb-sec-head small { color: var(--gris); font-size: 12px; font-weight: 600; margin-left: 4px; }
    .hb-sec-head .hb-grow { flex: 1 1 auto; }
    .hb-voir { display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 8px; background: #eff6ff; color: var(--bleu);
               font-size: 12px; font-weight: 800; text-decoration: none; white-space: nowrap; }
    .hb-voir:hover { background: var(--bleu); color: #fff; }
    .hb-chev { color: #94a3b8; font-size: 20px; transition: transform .2s; }
    .hb-sec.ferme .hb-chev { transform: rotate(-90deg); }
    .hb-sec.ferme .hb-grid { display: none; }

    .hb-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; padding: 0 14px 14px; }
    .hb-card { display: flex; align-items: center; gap: 10px; padding: 9px 11px; border: 1px solid var(--bord); border-radius: 12px;
               text-decoration: none; color: inherit; background: #fff; transition: border-color .15s, box-shadow .15s, transform .15s; min-width: 0; }
    .hb-card:hover { border-color: #93c5fd; box-shadow: 0 8px 20px -14px rgba(30, 64, 175, .6); transform: translateY(-1px); }
    .hb-card .hb-code { font-size: 12.5px; font-weight: 800; color: var(--encre); font-variant-numeric: tabular-nums; }
    .hb-card .hb-lib { font-size: 12px; color: var(--gris); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .hb-card .hb-txt { flex: 1 1 auto; min-width: 0; }
    .hb-count { flex: 0 0 auto; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 999px; background: #ecfdf5; color: #047857; white-space: nowrap; }
    .hb-card.vide { background: #fbfcfe; }
    .hb-card.vide .hb-count { background: #f1f5f9; color: #94a3b8; }
    .hb-vide { text-align: center; padding: 50px 16px; background: #fff; border: 1px dashed #cbd5e1; border-radius: 14px; color: var(--gris); }
    .hb-vide i { font-size: 40px; color: #bfdbfe; }
    .hb-vide h3 { font-size: 16px !important; font-weight: 800 !important; color: var(--encre); margin: 8px 0 4px !important; }
    .hb-aucun { display: none; text-align: center; color: var(--gris); padding: 24px; font-size: 13px; }
</style>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.hb-sec-head').forEach(h => h.addEventListener('click', e => {
            if (e.target.closest('a')) return;
            h.parentElement.classList.toggle('ferme');
        }));
        const champ = document.getElementById('hbRecherche');
        if (!champ) return;
        champ.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            let total = 0;
            document.querySelectorAll('.hb-sec').forEach(sec => {
                let n = 0;
                sec.querySelectorAll('.hb-card').forEach(c => {
                    const ok = !q || c.dataset.q.includes(q);
                    c.style.display = ok ? '' : 'none';
                    if (ok) n++;
                });
                sec.style.display = n ? '' : 'none';
                if (q && n) sec.classList.remove('ferme');
                total += n;
            });
            document.getElementById('hbAucun').style.display = total ? 'none' : 'block';
        });
    });
</script>
