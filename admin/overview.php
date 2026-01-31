<?php
/**
 * modules/famebase/admin/seo-overview.php
 * Knowledge Graph SEO & Semantic Mapping Overview
 */
global $pdo;

// 1. Fetch Real-time Statistics from FameBase Repo
$totalProps = $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn() ?: 0;
$mappedProps = $pdo->query("SELECT COUNT(*) FROM properties WHERE schema_map IS NOT NULL AND schema_map != ''")->fetchColumn() ?: 0;
$unmappedProps = $totalProps - $mappedProps;

// Calculate Coverage Percentage
$coverage = ($totalProps > 0) ? round(($mappedProps / $totalProps) * 100) : 0;

// 2. Fetch Top 8 Recent Mappings
$recentMappings = $pdo->query("SELECT pid, name, schema_map FROM properties WHERE schema_map != '' ORDER BY property_id DESC LIMIT 8")->fetchAll();
?>

<div class="space-y-8 animate-fade-in">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-4xl font-black text-slate-900 tracking-tighter italic uppercase">SEO <span class="text-blue-600">Overview</span></h1>
            <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mt-1">Semantic Bridge Status: FameBase ↔ Schema.org</p>
        </div>
        <div class="flex items-center gap-2 bg-white px-4 py-2 rounded-2xl border border-slate-100 shadow-sm">
            <span class="w-2 h-2 bg-emerald-500 rounded-full animate-ping"></span>
            <span class="text-[10px] font-black uppercase text-slate-400 tracking-widest">Live Engine</span>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-slate-900 p-8 rounded-[3rem] text-white shadow-2xl relative overflow-hidden flex flex-col justify-between min-h-[220px]">
            <div class="relative z-10">
                <p class="text-[10px] font-black uppercase text-slate-500 mb-2 tracking-[0.2em]">Semantic Coverage</p>
                <h3 class="text-6xl font-black italic tracking-tighter"><?= $coverage ?>%</h3>
            </div>
            <div class="relative z-10">
                <div class="w-full bg-white/10 h-2 rounded-full overflow-hidden">
                    <div class="bg-blue-500 h-full rounded-full" style="width: <?= $coverage ?>%"></div>
                </div>
                <p class="text-[10px] font-bold text-blue-400 mt-3 uppercase tracking-wider italic">Syncing with Schema.org Vocabulary</p>
            </div>
            <i class="fas fa-chart-pie absolute -right-6 -top-6 text-9xl text-white/5 rotate-12"></i>
        </div>

        <div class="bg-white p-8 rounded-[3rem] border-2 border-slate-100 shadow-sm flex flex-col justify-between">
            <div>
                <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mb-4 shadow-sm">
                    <i class="fas fa-tags"></i>
                </div>
                <p class="text-[10px] font-black uppercase text-slate-400 mb-1 tracking-widest">Active Properties</p>
                <h3 class="text-4xl font-black text-slate-900 italic"><?= $totalProps ?></h3>
            </div>
            <p class="text-[10px] text-slate-400 font-bold uppercase mt-4">Total PID nodes in repository</p>
        </div>

        <div class="bg-white p-8 rounded-[3rem] border-2 border-slate-100 shadow-sm flex flex-col justify-between">
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Mapped</span>
                    <span class="text-sm font-black text-emerald-500"><?= $mappedProps ?></span>
                </div>
                <div class="w-full bg-slate-50 h-1 rounded-full">
                    <div class="bg-emerald-500 h-full" style="width: <?= ($totalProps > 0) ? ($mappedProps/$totalProps)*100 : 0 ?>%"></div>
                </div>
                
                <div class="flex justify-between items-center">
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Unmapped</span>
                    <span class="text-sm font-black text-rose-500"><?= $unmappedProps ?></span>
                </div>
                <div class="w-full bg-slate-50 h-1 rounded-full">
                    <div class="bg-rose-500 h-full" style="width: <?= ($totalProps > 0) ? ($unmappedProps/$totalProps)*100 : 0 ?>%"></div>
                </div>
            </div>
            <a href="index.php?page=famebase&tab=properties&filter=unmapped" class="mt-4 text-[9px] font-black text-blue-600 uppercase hover:underline">Fix gaps now →</a>
        </div>
    </div>

    <div class="bg-white rounded-[3rem] border-2 border-slate-100 shadow-sm overflow-hidden">
        <div class="px-10 py-7 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
            <div>
                <h3 class="font-black text-slate-800 uppercase text-xs tracking-tighter italic">Active Data Bridges</h3>
                <p class="text-[9px] text-slate-400 font-bold uppercase">Latest properties linked to Schema.org</p>
            </div>
            <i class="fas fa-project-diagram text-slate-200 text-xl"></i>
        </div>
        <div class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php if (empty($recentMappings)): ?>
                    <div class="col-span-full py-10 text-center text-[10px] font-black text-slate-300 uppercase italic">No semantic mappings established yet.</div>
                <?php else: ?>
                    <?php foreach($recentMappings as $item): ?>
                        <div class="bg-slate-50 p-5 rounded-[2rem] border border-transparent hover:border-blue-100 hover:bg-white transition-all group">
                            <div class="flex items-center gap-2 mb-3">
                                <span class="text-[8px] font-black bg-slate-900 text-white px-1.5 py-0.5 rounded italic"><?= $item['pid'] ?></span>
                                <span class="text-[9px] font-bold text-slate-400 truncate uppercase"><?= $item['name'] ?></span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-[10px] font-black text-blue-600 group-hover:scale-110 transition-transform"><?= htmlspecialchars($item['schema_map']) ?></span>
                                <i class="fas fa-check-circle text-emerald-400 text-xs"></i>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>