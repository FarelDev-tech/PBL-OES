<?php /* CSS komponen leaderboard — mengikuti design system OES (Poppins, Primary Big Stone, Neutral slate). */
if (!defined('LB_STYLES_LOADED')) { define('LB_STYLES_LOADED', true); ?>
<style>
    :root {
        /* Primary — Big Stone */
        --lb-p900:#1c2c3d; --lb-p800:#263e54; --lb-p700:#294863; --lb-p600:#2d5477;
        --lb-p500:#4983ae; --lb-p300:#9fc0da; --lb-p100:#e8eff6;
        /* Neutral & Surfaces */
        --lb-n900:#1e293b; --lb-n700:#475569; --lb-n500:#64748b; --lb-n400:#94a3b8;
        --lb-n200:#e2e8f0; --lb-n100:#f1f5f9; --lb-n50:#f8fafc;
        /* Radius */
        --lb-r-lg:8px; --lb-r-xl:12px; --lb-r-2xl:16px; --lb-r-full:999px;
        /* Shadow tipis (tidak melayang) */
        --lb-shadow:0 1px 2px rgba(28,44,61,.06);
    }

    .lb-stage { text-align:center; position:relative; padding-top:4px; }
    .lb-tabs { display:inline-flex; gap:2px; padding:3px; background:#fff; border:1px solid var(--lb-n200); border-radius:var(--lb-r-full); position:relative; z-index:2; }
    .lb-tab { border:0; background:transparent; padding:6px 18px; font-size:12px; font-weight:600; border-radius:var(--lb-r-full); cursor:pointer; color:var(--lb-n500); font-family:inherit; transition:background .15s, color .15s; }
    .lb-tab:hover { color:var(--lb-p600); }
    .lb-tab.active { background:var(--lb-p500); color:#fff; }
    .lb-tab.active:hover { background:var(--lb-p600); color:#fff; }
    .lb-watermark { margin:6px 0 0; font-size:clamp(54px, 11vw, 112px); font-weight:800; letter-spacing:-2px; line-height:1; color:rgba(73,131,174,.10); user-select:none; pointer-events:none; }

    /* ===== Kartu juara ===== */
    .lb-champs { display:grid; grid-template-columns:repeat(3, minmax(0,1fr)); gap:18px; max-width:880px; margin:-50px auto 0; position:relative; z-index:1; text-align:left; }
    .lb-champ { background:#fff; border-radius:var(--lb-r-2xl); border:1px solid var(--lb-n200); box-shadow:var(--lb-shadow); overflow:hidden; }
    .lb-champ.c1 { transform:translateY(-12px); border-color:var(--lb-p300); }
    .lb-champ-top { position:relative; height:92px; }
    .lb-champ.c1 .lb-champ-top { background:linear-gradient(135deg,var(--lb-p300),var(--lb-p500) 60%,var(--lb-p600)); }
    .lb-champ.c2 .lb-champ-top { background:linear-gradient(135deg,var(--lb-p100),var(--lb-p300) 75%,#7ea7ca); }
    .lb-champ.c3 .lb-champ-top { background:linear-gradient(135deg,#f3f7fb,#cfe0ee 60%,var(--lb-p300)); }
    .lb-ord { position:absolute; right:14px; top:6px; font-size:36px; font-style:italic; font-weight:300; color:#fff; text-shadow:0 1px 4px rgba(28,44,61,.18); }
    .lb-av { display:flex; align-items:center; justify-content:center; font-weight:700; flex:none; border-radius:50%; }
    .lb-champ-av { position:absolute; left:14px; bottom:-28px; width:60px; height:60px; border:3px solid #fff; font-size:20px; }
    .lb-score { position:absolute; right:14px; bottom:-13px; background:var(--lb-p900); color:#fff; border-radius:var(--lb-r-full); padding:4px 12px; font-size:12px; font-weight:600; white-space:nowrap; }
    .lb-champ-body { padding:38px 14px 14px; }
    .lb-champ-name { font-size:15px; font-weight:600; color:var(--lb-p900); display:flex; align-items:center; gap:5px; min-width:0; }
    .lb-champ-name span { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lb-check { width:15px; height:15px; flex:none; }
    .lb-champ-sub { font-size:11px; font-weight:500; color:var(--lb-p500); margin:2px 0 12px; }
    .lb-champ-stats { display:grid; grid-template-columns:repeat(3, 1fr); gap:6px; margin-bottom:14px; }
    .lb-champ-stats b { display:block; font-size:15px; font-weight:600; color:var(--lb-p900); }
    .lb-champ-stats small { font-size:10px; color:var(--lb-n400); }
    a.lb-champ-link { display:block; text-decoration:none; color:inherit; cursor:pointer; transition:border-color .15s; }
    a.lb-champ-link:hover { border-color:var(--lb-p500); }
    .lb-champ-btn { display:block; text-align:left; padding:10px 0 0; border-top:1px solid var(--lb-n100); font-size:12px; font-weight:500; color:var(--lb-n500); }
    .lb-champ-empty { background:var(--lb-n50); border:1px dashed var(--lb-n200); box-shadow:none; min-height:230px; display:flex; align-items:center; justify-content:center; color:var(--lb-n400); font-size:12px; }

    /* ===== Daftar ===== */
    .lb-list { margin:24px 0 20px; }
    .lb-list-head, .lb-row { display:grid; grid-template-columns:44px minmax(150px,2.2fr) 104px 86px 86px 86px 78px 54px; gap:10px; align-items:center; padding:0 32px 0 36px; }
    .lb-list-head > span:first-child { text-align:center; }
    .lb-list-head { font-size:10px; font-weight:600; letter-spacing:.8px; text-transform:uppercase; color:var(--lb-n500); padding-bottom:8px; }
    .lb-row { position:relative; min-height:58px; margin-bottom:8px; font-size:13px; }
    .lb-row::before { content:""; position:absolute; inset:0; background:#fff; border:1px solid var(--lb-n200); border-radius:var(--lb-r-xl); z-index:0; box-shadow:var(--lb-shadow); }
    .lb-row > * { position:relative; z-index:1; }
    .lb-row.lb-top::before { inset:0 9px; transform:skewX(-9deg); border-color:var(--lb-p300); }
    .lb-row.lb-me::before { border-color:var(--lb-p500); box-shadow:0 0 0 1px var(--lb-p500) inset; }
    .lb-row-rank { text-align:center; font-size:15px; font-weight:600; color:var(--lb-n400); }
    .lb-row.lb-top .lb-row-rank { color:var(--lb-p900); }
    .lb-row-id { display:flex; align-items:center; gap:10px; min-width:0; }
    .lb-row-av { width:34px; height:34px; font-size:12px; }
    .lb-row-name { min-width:0; font-weight:600; color:var(--lb-p900); }
    .lb-row-name > span { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .lb-row-name small { display:block; font-size:11px; font-weight:400; color:var(--lb-n500); }
    .lb-pill { justify-self:start; font-size:11px; font-weight:500; padding:3px 10px; border-radius:var(--lb-r-full); background:var(--lb-n100); color:var(--lb-n700); white-space:nowrap; }
    .lb-pill.koor { background:var(--lb-p100); color:var(--lb-p600); }
    .lb-cell { font-weight:500; color:var(--lb-n700); }
    .lb-badge-score { justify-self:start; background:var(--lb-p900); color:#fff; border-radius:var(--lb-r-full); padding:4px 12px; font-size:12px; font-weight:600; white-space:nowrap; }
    .lb-tren { font-size:11px; font-weight:600; white-space:nowrap; }
    .lb-tren-up { color:#15803d; } .lb-tren-down { color:#b91c1c; } .lb-tren-flat { color:var(--lb-n400); }
    .lb-empty { text-align:center; padding:28px 12px; color:var(--lb-n500); font-size:13px; }
    .lb-more { display:block; text-align:center; padding:10px; font-size:13px; font-weight:500; color:var(--lb-p500); text-decoration:none; background:#fff; border:1px solid var(--lb-p500); border-radius:var(--lb-r-full); }
    .lb-more:hover { background:var(--lb-p100); color:var(--lb-p600); border-color:var(--lb-p600); }

    .lb-row-name small.lb-row-meta { display:none; }

    /* ===== Responsif ===== */
    /* Tablet: sembunyikan kolom Peran agar kolom poin tetap terbaca */
    @media (max-width: 1024px) {
        .lb-list-head, .lb-row { grid-template-columns:40px minmax(120px,2fr) 78px 78px 78px 74px 48px; gap:8px; padding:0 24px 0 28px; }
        .lb-list-head > span:nth-child(3), .lb-row > .lb-pill { display:none; }
        .lb-champs { gap:12px; }
        .lb-champ-stats b { font-size:14px; }
    }
    /* HP / tablet kecil: kartu juara ditumpuk, baris daftar jadi ringkas */
    @media (max-width: 760px) {
        .lb-watermark { font-size:clamp(44px, 20vw, 84px); }
        .lb-champs { grid-template-columns:1fr; margin-top:-26px; max-width:420px; gap:14px; }
        .lb-champ.c1 { order:1; transform:none; } .lb-champ.c2 { order:2; } .lb-champ.c3 { order:3; }
        .lb-champ-empty { min-height:80px; }
        .lb-list-head { display:none; }
        .lb-row { grid-template-columns:30px minmax(0,1fr) auto; gap:10px; padding:10px 14px; min-height:62px; }
        .lb-row.lb-top::before { inset:0; transform:none; }
        .lb-row .hide-m { display:none; }
        .lb-row-rank { text-align:center; }
        .lb-row-name small { display:none; }
        .lb-row-name small.lb-row-meta { display:block; white-space:normal; line-height:1.35; margin-top:1px; }
        .lb-badge-score { justify-self:end; }
    }
    @media (max-width: 400px) {
        .lb-champ-stats { gap:4px; }
        .lb-champ-stats small { font-size:9.5px; }
        .lb-row-av { width:30px; height:30px; font-size:11px; }
    }
    @media print {
        .lb-tabs { display:none; }
        .lb-champ, .lb-row { box-shadow:none; break-inside:avoid; }
        .lb-champ-top, .lb-score, .lb-badge-score, .lb-av, .lb-tab.active { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    }
</style>
<?php } ?>
