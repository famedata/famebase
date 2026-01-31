<?php
/**
 * modules/famebase/admin/seo-mapping.php
 * Robust Property to Schema.org Mapper for FameBase Module
 */
global $pdo;

$status_msg = '';
$filter = $_GET['filter'] ?? 'all'; 

// 1. HANDLE UPDATE ACTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $prop_id = (int)$_POST['property_id'];
    $schema_val = trim($_POST['schema_map']);

    try {
        $stmt = $pdo->prepare("UPDATE properties SET schema_map = ? WHERE property_id = ?");
        $stmt->execute([$schema_val ?: null, $prop_id]);
        $status_msg = "Semantic bridge synchronized! 🚀";
    } catch (PDOException $e) {
        $status_msg = "Error: " . $e->getMessage();
    }
}

// 2. FETCH PROPERTIES WITH FILTER LOGIC
$sql = "SELECT * FROM properties";
if ($filter === 'mapped') {
    $sql .= " WHERE schema_map IS NOT NULL AND schema_map != ''";
} elseif ($filter === 'unmapped') {
    $sql .= " WHERE schema_map IS NULL OR schema_map = ''";
}
$sql .= " ORDER BY pid ASC";

$properties = $pdo->query($sql)->fetchAll();

// 3. COMMON SCHEMA.ORG SUGGESTIONS
$suggestions = [
    'name', 'description', 'image', 'url', 'sameAs', 
    'birthDate', 'deathDate', 'gender', 'nationality', 
    'alumniOf', 'worksFor', 'founder', 'foundingDate', 
    'spouse', 'children', 'parent', 'sibling', 'knowsAbout',
    'award', 'honorificPrefix', 'honorificSuffix', 'jobTitle'
];
?>

<div class="space-y-8 animate-fade-in">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-4xl font-black text-slate-900 tracking-tighter italic uppercase">SEO <span class="text-blue-600">Property Mapper</span></h2>
            <p class="text-[10px] font-black uppercase text-slate-400 tracking-widest mt-1">FameBase Repo / Schema.org Vocabulary Alignment</p>
        </div>
        
        <?php if ($status_msg): ?>
            <div class="bg-emerald-50 text-emerald-600 px-6 py-3 rounded-2xl font-black text-xs uppercase border border-emerald-100 shadow-sm shadow-emerald-100/50">
                <i class="fas fa-check-circle mr-2"></i> <?= $status_msg ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white p-4 rounded-[2.5rem] border-2 border-slate-100 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center bg-slate-50 rounded-2xl p-1.5 border border-slate-100">
            <?php 
            $base_url = "index.php?page=famebase&tab=seo-mapping";
            ?>
            <a href="<?= $base_url ?>&filter=all" 
               class="px-6 py-2 rounded-xl text-[10px] font-black uppercase transition-all <?= $filter === 'all' ? 'bg-white shadow-sm text-blue-600' : 'text-slate-400 hover:text-slate-600' ?>">
               All Nodes
            </a>
            <a href="<?= $base_url ?>&filter=mapped" 
               class="px-6 py-2 rounded-xl text-[10px] font-black uppercase transition-all <?= $filter === 'mapped' ? 'bg-white shadow-sm text-emerald-600' : 'text-slate-400 hover:text-slate-600' ?>">
               Mapped
            </a>
            <a href="<?= $base_url ?>&filter=unmapped" 
               class="px-6 py-2 rounded-xl text-[10px] font-black uppercase transition-all <?= $filter === 'unmapped' ? 'bg-white shadow-sm text-rose-500' : 'text-slate-400 hover:text-slate-600' ?>">
               Unmapped
            </a>
        </div>
        <div class="text-[10px] font-black text-slate-400 uppercase tracking-widest px-4 italic">
            Scanning: <?= count($properties) ?> PID Definitions
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <?php if (empty($properties)): ?>
            <div class="xl:col-span-2 p-20 text-center bg-slate-50 rounded-[3rem] border-2 border-dashed border-slate-200">
                <i class="fas fa-search-nodes text-slate-200 text-5xl mb-4"></i>
                <p class="text-slate-400 font-black italic uppercase text-xs tracking-widest">No properties found matching this visibility filter.</p>
            </div>
        <?php endif; ?>

        <?php foreach($properties as $prop): ?>
        <div class="bg-white p-6 rounded-[3rem] border-2 border-slate-100 shadow-sm hover:border-blue-200 hover:shadow-xl hover:shadow-blue-500/5 transition-all group">
            <form method="POST" class="flex flex-col md:flex-row md:items-center gap-6">
                <input type="hidden" name="property_id" value="<?= $prop['property_id'] ?>">
                
                <div class="flex-1">
                    <div class="flex items-center gap-3 mb-1">
                        <span class="bg-slate-900 text-white text-[10px] font-black px-2 py-0.5 rounded-lg italic"><?= $prop['pid'] ?></span>
                        <h4 class="font-black text-slate-800 uppercase text-sm italic group-hover:text-blue-600 transition-colors"><?= htmlspecialchars($prop['name']) ?></h4>
                    </div>
                    <div class="flex items-center gap-2">
                        <p class="text-[9px] text-slate-400 font-bold uppercase tracking-widest"><?= $prop['type'] ?> Value</p>
                        <?php if(!empty($prop['schema_map'])): ?>
                            <span class="w-1.5 h-1.5 bg-emerald-500 rounded-full"></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <div class="relative">
                        <input type="text" name="schema_map" 
                               value="<?= htmlspecialchars($prop['schema_map'] ?? '') ?>" 
                               placeholder="Schema.org key..." 
                               class="bg-slate-50 border-none rounded-2xl px-5 py-4 text-xs font-black text-blue-600 focus:ring-2 focus:ring-blue-500 w-52 shadow-inner"
                               list="schema-suggestions">
                        <i class="fas fa-link absolute right-4 top-1/2 -translate-y-1/2 text-slate-200 group-hover:text-blue-400 transition-colors"></i>
                    </div>
                    <button type="submit" class="bg-slate-900 text-white p-4 rounded-2xl transition-all active:scale-95 shadow-lg shadow-slate-200 hover:bg-blue-600">
                        <i class="fas fa-bolt"></i>
                    </button>
                </div>
            </form>
        </div>
        <?php endforeach; ?>
    </div>

    <datalist id="schema-suggestions">
        <?php foreach($suggestions as $s): ?>
            <option value="<?= $s ?>">
        <?php endforeach; ?>
    </datalist>

    <div class="bg-slate-900 p-12 rounded-[4rem] text-white relative overflow-hidden shadow-2xl">
        <div class="relative z-10 max-w-2xl">
            <div class="w-12 h-12 bg-blue-600 rounded-2xl flex items-center justify-center mb-6 shadow-lg">
                <i class="fas fa-brain"></i>
            </div>
            <h4 class="text-emerald-400 font-black text-xs uppercase tracking-[0.3em] mb-4">Architecture Insight</h4>
            <p class="text-slate-300 text-sm leading-relaxed font-medium">
                Mapping PIDs to Schema.org keys allows the <strong>FameBase Repo</strong> to automatically generate JSON-LD for search engine crawlers. Filtering by <strong>Unmapped</strong> is the standard protocol for identifying semantic gaps in the FameData Network.
            </p>
        </div>
        <i class="fas fa-project-diagram absolute -right-10 -bottom-10 text-[15rem] text-white/5 -rotate-12"></i>
    </div>
</div>