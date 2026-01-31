<div id="drawerOverlay" class="commons-drawer-overlay" onclick="toggleCommonsMenu()"></div>

<aside id="commonsDrawer" class="commons-drawer">
    <div class="flex items-center justify-between mb-8">
        <span class="text-xs font-black uppercase tracking-[0.2em] text-slate-400">Commons Menu</span>
        <button onclick="toggleCommonsMenu()" class="text-slate-400 hover:text-slate-900"><i class="fa-solid fa-xmark"></i></button>
    </div>

    <nav class="flex flex-col gap-2">
        <a href="/" class="drawer-nav-item active"><i class="fa-solid fa-house"></i> Home</a>
        <a href="/explore/" class="drawer-nav-item"><i class="fa-solid fa-compass"></i> Explore Graph</a>
        <a href="/upload/" class="drawer-nav-item"><i class="fa-solid fa-upload"></i> Upload Media</a>
        
        <div class="my-4 border-t border-slate-100"></div>
        
        <span class="px-4 text-[10px] font-black text-slate-400 uppercase mb-2">Legal & Docs</span>
        <a href="/license-checker/" class="drawer-nav-item"><i class="fa-solid fa-scale-balanced"></i> License Guide</a>
        <a href="/api-docs/" class="drawer-nav-item"><i class="fa-solid fa-code"></i> API Access</a>
    </nav>

    <div class="mt-auto pt-6 border-t border-slate-100">
        <p class="text-[10px] font-bold text-slate-400 text-center uppercase tracking-widest">FameData Commons v2.0</p>
    </div>
</aside>

<script>
    function toggleCommonsMenu() {
        document.body.classList.toggle('drawer-open');
    }
</script>