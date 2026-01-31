<?php
/**
 * modules/famebase/views/tabs/item-facts.php
 * PURE READ-ONLY VIEW: Wikidata-style Semantic Rendering
 */
global $pdo, $item, $propertiesList;
// Use the global helper from init.php 🗿
$can_manage = famebase_can_edit($item['item_id']);
?>

<div id="facts-engine-root" class="space-y-1">
    
    <div class="flex justify-between items-baseline px-6 py-4 border-b border-slate-100 mb-6">
        <h2 class="text-[11px] font-black uppercase tracking-[0.3em] text-slate-400 italic">Statements & Claims</h2>
        <span class="font-mono text-[10px] text-slate-300"><?= htmlspecialchars($item['qid']) ?></span>
        
        <?php if ($can_manage): ?>
            <a href="/admin/index.php?page=famebase&tab=entity-editor&id=<?= $item['item_id'] ?>" 
               class="flex items-center gap-2 bg-slate-900 text-white px-5 py-2.5 rounded-xl text-[9px] font-black uppercase tracking-widest hover:bg-blue-600 transition-all shadow-lg active:scale-95">
                <i class="fas fa-database text-blue-400"></i>
                Manage Facts
            </a>
        <?php endif; ?>
    </div>

    <?php if(empty($propertiesList)): ?>
        <div class="py-20 text-center opacity-40 italic font-medium text-slate-500">
            No claims available for this entity.
        </div>
    <?php else: foreach($propertiesList as $pid => $prop): ?>
        
        <div class="flex flex-col md:flex-row border-b border-slate-50 group hover:bg-slate-50/30 transition-colors">
            
            <div class="md:w-1/4 p-6 md:border-r border-slate-100 bg-slate-50/20">
                <div class="sticky top-24">
                    <h4 class="text-sm font-bold text-slate-800 leading-tight">
                        <?= htmlspecialchars($prop['name']) ?>
                    </h4>
                    <div class="text-[9px] font-mono text-blue-400 mt-1 uppercase tracking-tighter">
                        <?= htmlspecialchars($prop['pid']) ?>
                    </div>
                </div>
            </div>

            <div class="flex-1">
                <?php foreach($prop['values'] as $index => $v): ?>
                    <div class="p-6 <?= $index > 0 ? 'border-t border-slate-50' : '' ?> space-y-4">
                        
                        <div class="text-lg font-semibold text-slate-900 leading-snug">
                            <?= renderStatementValue($v) ?>
                        </div>

                        <?php if(!empty($v['qualifiers'])): ?>
                        <div class="ml-6 space-y-2 border-l-2 border-slate-100 pl-4 py-1">
                            <?php foreach($v['qualifiers'] as $q): ?>
                                <div class="text-[11px] flex items-baseline gap-3">
                                    <span class="text-slate-400 font-bold uppercase tracking-wide min-w-[80px]">
                                        <?= htmlspecialchars($q['prop_name']) ?>:
                                    </span>
                                    <span class="text-slate-600 font-medium">
                                        <?= $q['display_value'] ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <?php if(!empty($v['references'])): ?>
                        <div class="ml-6 mt-4">
                            <details class="group/ref">
                                <summary class="list-none cursor-pointer flex items-center gap-2 text-[9px] font-black uppercase tracking-widest text-slate-400 hover:text-amber-500 transition-colors">
                                    <i class="fas fa-chevron-right text-[7px] group-open/ref:rotate-90 transition-transform"></i>
                                    <span><?= count($v['references']) ?> Reference<?= count($v['references']) > 1 ? 's' : '' ?></span>
                                </summary>
                                
                                <div class="mt-3 space-y-3 bg-slate-50/80 p-4 rounded-2xl border border-slate-100">
                                    <?php foreach($v['references'] as $refIndex => $ref): ?>
                                        <div class="text-[10px] space-y-1 relative pl-4 border-l border-amber-200">
                                            <span class="absolute -left-[1px] top-0 h-2 w-[2px] bg-amber-400"></span>
                                            <?php foreach($ref['values'] as $rv): ?>
                                                <div class="flex gap-2">
                                                    <span class="font-bold text-slate-500 uppercase"><?= htmlspecialchars($rv['prop_name']) ?>:</span>
                                                    <span class="text-slate-700"><?= $rv['display_value'] ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </details>
                        </div>
                        <?php endif; ?>

                    </div>
                <?php endforeach; ?>
            </div>
        </div>

    <?php endforeach; endif; ?>
</div>

<style>
    /* Wikidata Style Adjustments */
    #facts-engine-root {
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
    }
    
    details summary::-webkit-details-marker {
        display: none;
    }

    /* Reference highlight on hover */
    details[open] summary {
        margin-bottom: 0.5rem;
        color: #d97706; /* Amber-600 */
    }
</style>