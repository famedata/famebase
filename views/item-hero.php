<?php
/**
 * modules/famebase/views/item-hero.php
 * Branded Entity Hero - Pure FameBase Repo Edition
 */

// 1. Metrics & Reach (Basic fallback)
$monthly_views = 0;
try {
    $stmtViews = $pdo->prepare("SELECT COUNT(*) FROM item_views_monthly WHERE item_id = ? AND view_timestamp >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $stmtViews->execute([$item['item_id']]);
    $monthly_views = $stmtViews->fetchColumn() ?: 0;
} catch (Exception $e) { $monthly_views = 0; }

// 2. Verification Status
$is_verified = false;
try {
    $stmtClaim = $pdo->prepare("SELECT status FROM entity_claims WHERE item_id = ? AND status = 'verified' LIMIT 1");
    $stmtClaim->execute([$item['item_id']]);
    $is_verified = (bool)$stmtClaim->fetchColumn();
} catch (Exception $e) { $is_verified = false; }

// 3. Admin Edit Check
$can_edit = (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin');
?>

<div class="relative pb-10 border-b border-slate-100" id="entity-header-wrapper">
    
    <div class="header-view-mode flex flex-col md:flex-row gap-8 items-start md:items-center">
        <div class="relative group">
            <div class="w-32 h-32 lg:w-40 lg:h-40 rounded-[2.5rem] bg-slate-900 text-white flex items-center justify-center shadow-2xl transition-all duration-500 hover:scale-[1.02]">
                <i class="fas fa-fingerprint text-5xl lg:text-6xl opacity-40"></i>
            </div>
            <?php if ($can_edit): ?>
                <button type="button" onclick="HERO_ENGINE.toggleEdit(true)" class="absolute -bottom-2 -right-2 w-10 h-10 bg-blue-600 text-white shadow-lg rounded-2xl flex items-center justify-center hover:bg-slate-900 transition-all z-20">
                    <i class="fas fa-pen text-xs"></i>
                </button>
            <?php endif; ?>
        </div>

        <div class="flex-1 min-w-0">
            <div class="flex flex-wrap items-center gap-3 mb-3">
                <span class="px-3 py-1 bg-slate-900 text-white text-[9px] font-black uppercase tracking-widest rounded-full italic"><?= htmlspecialchars($item['qid'] ?? 'Q-NODE') ?></span>
                <?php if ($is_verified): ?>  
                    <span class="px-3 py-1 bg-blue-50 text-blue-600 border border-blue-100 text-[9px] font-black uppercase tracking-widest rounded-full"><i class="fas fa-check-circle"></i> Verified Entity</span>  
                <?php endif; ?>
            </div>

            <h1 class="text-4xl lg:text-6xl font-black italic tracking-tighter text-slate-900 mb-2"><?= htmlspecialchars($item['name']) ?></h1>
            
            <p class="text-xs font-bold text-slate-400 uppercase tracking-tighter mb-4 italic">
                <?php 
                $aliases = isset($itemAliases) ? $itemAliases : [];
                echo !empty($aliases) ? htmlspecialchars(implode(' • ', $aliases)) : 'Global Knowledge Graph Node'; 
                ?>
            </p>
            
            <p class="text-lg text-slate-500 font-medium max-w-2xl leading-relaxed mb-6">
                <?= !empty($item['description']) ? htmlspecialchars($item['description']) : 'Registry entry awaiting semantic classification.'; ?>
            </p>

            <div class="flex items-center gap-6">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 bg-blue-500 rounded-full animate-pulse"></span>
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-400"><?= number_format($monthly_views) ?> reach</span>
                </div>
                <span class="text-[11px] font-black uppercase tracking-wider text-slate-300 italic"><i class="fas fa-database mr-1"></i> FameBase Repo</span>
            </div>
        </div>
    </div>

    <div class="header-edit-mode hidden mt-6 bg-white p-8 rounded-[3rem] border-2 border-blue-500 shadow-2xl">
        <form id="header-identity-form" class="space-y-6">
            <input type="hidden" name="qid" value="<?= $item['qid'] ?>">
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Entity Label</label>
                    <input type="text" name="name" required class="w-full bg-slate-50 p-4 rounded-2xl border-none font-black text-slate-900 focus:ring-2 focus:ring-blue-500" value="<?= htmlspecialchars($item['name']) ?>">
                </div>
                <div>
                    <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Aliases (CSV)</label>
                    <input type="text" name="aliases" class="w-full bg-slate-50 p-4 rounded-2xl border-none font-black text-slate-900 focus:ring-2 focus:ring-blue-500" value="<?= htmlspecialchars(implode(', ', $aliases)) ?>">
                </div>
            </div>

            <div>
                <label class="text-[10px] font-black uppercase text-slate-400 ml-4 mb-2 block">Description</label>
                <textarea name="description" rows="2" class="w-full bg-slate-50 p-4 rounded-2xl border-none font-black text-slate-900 focus:ring-2 focus:ring-blue-500"><?= htmlspecialchars($item['description'] ?? '') ?></textarea>
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" onclick="HERO_ENGINE.toggleEdit(false)" class="px-6 py-3 text-[10px] font-black uppercase text-slate-400 hover:text-slate-900">Cancel</button>
                <button type="submit" class="px-10 py-4 bg-blue-600 text-white rounded-2xl font-black text-[10px] uppercase shadow-lg hover:bg-slate-900 transition-all">Update Identity</button>
            </div>
        </form>
    </div>
</div>

<script>
const HERO_ENGINE = {
    toggleEdit: (show) => {
        const wrap = document.getElementById('entity-header-wrapper');
        wrap.querySelector('.header-view-mode').classList.toggle('hidden', show);
        wrap.querySelector('.header-edit-mode').classList.toggle('hidden', !show);
    }
};

document.getElementById('header-identity-form').onsubmit = async function(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true; btn.innerText = 'SYNCING...';

    try {
        const res = await fetch('/modules/famebase/api/entity-update.php', { 
            method: 'POST', 
            body: new FormData(this) 
        });
        const data = await res.json();
        if(data.success) {
            location.reload();
        } else {
            alert(data.message);
            btn.disabled = false; btn.innerText = 'UPDATE IDENTITY';
        }
    } catch (err) {
        alert("System connection failure.");
        btn.disabled = false; btn.innerText = 'UPDATE IDENTITY';
    }
};
</script>