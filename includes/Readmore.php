<?php 
if (!defined('RM_LOADED')) { define('RM_LOADED', true); ?>
<style>
    .rm-text { display:-webkit-box; -webkit-box-orient:vertical; -webkit-line-clamp:3; line-clamp:3; overflow:hidden; overflow-wrap:anywhere; }
    .rm-text.rm-open { display:block; -webkit-line-clamp:unset; line-clamp:unset; overflow:visible; }
    .rm-btn { display:inline-block; margin:4px 0 10px; padding:0; border:0; background:none; font:inherit; font-size:12px; font-weight:600; color:#4983ae; cursor:pointer; }
    .rm-btn[hidden] { display:none; }
    .rm-btn:hover { color:#2d5477; text-decoration:underline; }
</style>
<script>
(function () {
    function pasang(p) {
        if (!p._rmBtn) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'rm-btn'; b.textContent = 'Selengkapnya'; b.hidden = true;
            b.setAttribute('aria-expanded', 'false');
            b.addEventListener('click', function () {
                var buka = p.classList.toggle('rm-open');
                b.textContent = buka ? 'Lebih sedikit' : 'Selengkapnya';
                b.setAttribute('aria-expanded', buka ? 'true' : 'false');
            });
            p.parentNode.insertBefore(b, p.nextSibling);
            p._rmBtn = b;
            b.style.marginTop = parseFloat(getComputedStyle(p).marginBottom) > 0 ? '-6px' : '4px';
        }
        var terbuka = p.classList.contains('rm-open');
        p.classList.remove('rm-open');
        var panjang = p.scrollHeight > p.clientHeight + 1;
        if (terbuka) p.classList.add('rm-open');
        p._rmBtn.hidden = !(panjang || terbuka);
    }
    function semua() { document.querySelectorAll('[data-readmore]').forEach(pasang); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', semua); else semua();
    window.addEventListener('load', semua);
    window.addEventListener('resize', semua);
})();
</script>
<?php } ?>
