<?php
/**
 * modules/famebase/views/tabs/item-governance.php
 * Entity Provenance: Sources, Citations, and Audit Logs
 */

// 1. Fetch Audit Logs (Revisions) for this item
// We join with users to show who contributed to this node
$stmtAudit = $pdo->prepare("
    SELECT r.*, u.username, u.picture 
    FROM revisions r
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.entity_type = 'item' AND r.entity_id = ?
    ORDER BY r.created_at DESC
    LIMIT 15
");
$stmtAudit->execute([$item['item_id']]);
$auditLogs = $stmtAudit->fetchAll(PDO::FETCH_ASSOC);

// Note: $sources is pre-fetched in the main controller (item-facts.php pre-loading logic)
?>

<div class="space-y-12">
    <div class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center">
                <i class="fas fa-shield-halved text-emerald-600 text-[10px]"></i>
            </div>
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Source Provenance</h3>
        </div>

        <div class="grid grid-cols-1 gap-4">
            <?php if (!empty($sources)): ?>
                <?php foreach ($sources as $stmtId => $refBlocks): ?>
                    <?php foreach ($refBlocks as $refId => $props): 
                        // Map PIDs from your reference_values table logic
                        // We use a helper or manual check for standard source PIDs
                        $url = '#';
                        $site = 'Verified Source';
                        $pubDate = null;

                        foreach($props as $p) {
                            if($p['prop_name'] == 'URL' || $p['property_id'] == 'P854') $url = $p['value_string'];
                            if($p['prop_name'] == 'stated in' || $p['property_id'] == 'P248') $site = $p['value_item_name'] ?? $p['value_string'];
                            if($p['prop_name'] == 'publication date' || $p['property_id'] == 'P577') $pubDate = $p['value_string'];
                        }
                    ?>
                        <div class="bg-white border border-slate-100 p-6 rounded-[2.5rem] flex items-center justify-between group hover:border-emerald-300 transition-all hover:shadow-lg hover:shadow-emerald-900/5">
                            <div class="flex items-center gap-5">
                                <div class="w-14 h-14 rounded-2xl bg-slate-50 text-slate-400 group-hover:bg-emerald-600 group-hover:text-white flex items-center justify-center transition-all duration-500">
                                    <i class="fas fa-quote-right text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-black text-slate-800"><?= htmlspecialchars($site) ?></p>
                                    <div class="flex items-center gap-3 mt-1">
                                        <p class="text-[10px] font-bold text-slate-400 truncate max-w-[200px] md:max-w-md italic"><?= htmlspecialchars($url) ?></p>
                                        <?php if($pubDate): ?>
                                            <span class="text-[9px] font-black text-emerald-500 uppercase tracking-tighter">Verified <?= htmlspecialchars($pubDate) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center gap-4">
                                <a href="<?= htmlspecialchars($url) ?>" target="_blank" class="w-12 h-12 rounded-2xl bg-slate-900 text-white flex items-center justify-center hover:bg-emerald-600 transition-all shadow-md">
                                    <i class="fas fa-arrow-up-right-from-square text-[12px]"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="py-20 text-center border-2 border-dashed border-slate-100 rounded-[3rem]">
                    <p class="text-slate-300 font-black uppercase text-[10px] tracking-[0.2em]">Awaiting Peer-Reviewed Citations</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="space-y-6">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                <i class="fas fa-code-branch text-blue-600 text-[10px]"></i>
            </div>
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-500">Audit & Governance Log</h3>
        </div>

        <div class="bg-white border border-slate-100 rounded-[2.5rem] overflow-hidden shadow-sm">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/50">
                    <tr>
                        <th class="px-8 py-5 text-[9px] font-black uppercase text-slate-400 tracking-widest">Timestamp</th>
                        <th class="px-8 py-5 text-[9px] font-black uppercase text-slate-400 tracking-widest">Contributor</th>
                        <th class="px-8 py-5 text-[9px] font-black uppercase text-slate-400 tracking-widest">Summary</th>
                        <th class="px-8 py-5 text-[9px] font-black uppercase text-slate-400 tracking-widest text-right">ID</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    <?php if (!empty($auditLogs)): ?>
                        <?php foreach ($auditLogs as $log): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-8 py-5">
                                    <p class="text-xs font-black text-slate-700"><?= date('M j, Y', strtotime($log['created_at'])) ?></p>
                                    <p class="text-[9px] font-bold text-slate-400 uppercase"><?= date('H:i T', strtotime($log['created_at'])) ?></p>
                                </td>
                                <td class="px-8 py-5">
                                    <div class="flex items-center gap-3">
                                        <?php 
                                            $avtr = !empty($log['picture']) ? $log['picture'] : 'https://ui-avatars.com/api/?background=f1f5f9&color=64748b&name=' . urlencode($log['username'] ?? 'S');
                                        ?>
                                        <img src="<?= $avtr ?>" class="w-7 h-7 rounded-full border-2 border-white shadow-sm object-cover">
                                        <span class="text-xs font-bold text-slate-600">@<?= htmlspecialchars($log['username'] ?? 'system_agent') ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-5">
                                    <span class="text-xs font-medium text-slate-500 italic">"<?= htmlspecialchars($log['summary'] ?? 'Schema-aligned metadata update') ?>"</span>
                                </td>
                                <td class="px-8 py-5 text-right">
                                    <span class="text-[10px] font-black text-slate-300">#REV-<?= $log['revision_id'] ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="px-8 py-10 text-center text-slate-300 text-[10px] font-black uppercase tracking-widest">No revision history found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>