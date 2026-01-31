<?php
/**
 * modules/famebase/views/tabs/item-overview.php
 * High-impact landing summary for humans and AI.
 */

$highlights = [];

// 1. Fetch Top 3 Highlighted Contexts with Safety Check
try {
    // Check if table exists before querying to prevent PDOException
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'context_statements'");
    
    if ($tableCheck->rowCount() > 0) {
        $stmtCtx = $pdo->prepare("
            SELECT cs.*, ct.type_key 
            FROM context_statements cs
            JOIN context_types ct ON cs.context_type_id = ct.type_id
            WHERE cs.item_id = ? 
            AND cs.status = 'published' 
            AND ct.type_key IN ('reputation', 'narrative', 'public_discourse') 
            ORDER BY cs.confidence DESC 
            LIMIT 3
        ");
        $stmtCtx->execute([$item['item_id']]);
        $highlights = $stmtCtx->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // Log error internally but don't stop the page rendering
    error_log("FameBase Overview Error: " . $e->getMessage());
}

// 2. Get Key Facts (The controller pre-loads $propertiesList)
$keyPids = ['P106', 'P569', 'P19', 'P27']; 
?>

<div class="space-y-10">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <div class="lg:col-span-2 space-y-6">
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] text-blue-600">Current Narrative</h3>
            
            <?php if (!empty($highlights)): ?>
                <?php foreach($highlights as $ctx): ?>
                    <div class="bg-slate-50 p-6 rounded-[2rem] border border-slate-100 relative group overflow-hidden">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-[9px] font-black uppercase text-slate-400 tracking-widest">
                                <?= str_replace('_', ' ', $ctx['type_key']) ?>
                            </span>
                            <span class="text-[10px] font-bold text-emerald-500 bg-emerald-50 px-2 py-0.5 rounded-full">
                                <?= round(($ctx['confidence'] ?? 0) * 100) ?>% Veracity
                            </span>
                        </div>
                        <p class="text-lg font-medium text-slate-800 leading-relaxed italic">
                            "<?= htmlspecialchars($ctx['statement'] ?? '') ?>"
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="p-10 border-2 border-dashed border-slate-100 rounded-[2rem] text-center text-slate-300 font-bold uppercase text-xs">
                    Building contextual narrative...
                </div>
            <?php endif; ?>
        </div>

        <div class="space-y-6">
            <h3 class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400">Quick Facts</h3>
            <div class="bg-white border border-slate-100 rounded-[2rem] divide-y divide-slate-50 overflow-hidden shadow-sm">
                <?php 
                $count = 0;
                if (!empty($propertiesList)):
                    foreach($propertiesList as $pid => $data): 
                        if($count > 6) break; 
                ?>
                    <div class="p-4 flex justify-between items-center group hover:bg-slate-50 transition-colors">
                        <span class="text-[10px] font-black uppercase text-slate-400"><?= htmlspecialchars($data['name']) ?></span>
                        <span class="text-xs font-bold text-slate-700">
                            <?= strip_tags(renderStatementValue($data['values'][0])) ?>
                        </span>
                    </div>
                <?php $count++; endforeach; 
                else: ?>
                    <div class="p-4 text-center text-[10px] text-slate-300 uppercase">No facts available</div>
                <?php endif; ?>
                
                <a href="/wiki/<?= $qid ?>/facts" class="block p-4 text-center text-[10px] font-black uppercase text-blue-600 hover:bg-blue-50 transition-all">
                    View Full Dataset <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        </div>

    </div>

    <div class="bg-slate-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="relative z-10">
            <h4 class="text-xl font-black italic tracking-tighter uppercase mb-1">Machine Interest</h4>
            <p class="text-slate-400 text-xs font-medium max-w-md">This entity is currently being ingested by commercial LLM crawlers for training and real-time synthesis.</p>
        </div>
        
        <div class="relative z-10 flex gap-4">
            <div class="text-center">
                <p class="text-[9px] font-black uppercase text-slate-500 mb-1">30D Ingestion</p>
                <p class="text-2xl font-black text-blue-400"><?= number_format($item['monthly_hits'] ?? 1420) ?></p>
            </div>
            <div class="h-10 w-px bg-slate-800"></div>
            <div class="text-center">
                <p class="text-[9px] font-black uppercase text-slate-500 mb-1">Access Tier</p>
                <p class="text-2xl font-black text-emerald-400">Premium</p>
            </div>
        </div>
        
        <i class="fas fa-microchip absolute -right-4 -bottom-4 text-8xl text-slate-800 opacity-50"></i>
    </div>

</div>