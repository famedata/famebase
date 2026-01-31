<?php
/**
 * modules/famebase/admin/items.php
 * Modular Entity Directory Manager - FameBase Repo
 * Optimized: Pure Placeholder Logic (No Image Joins)
 */
global $pdo;

// 1. PAGINATION & SEARCH LOGIC
$limit = 20;
$range = 2; 
$pageNum = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$offset = ($pageNum - 1) * $limit;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

$where = "1=1";
$params = [];

if ($search) {
    $where .= " AND (i.name LIKE ? OR i.qid = ? OR i.description LIKE ?)";
    $params = ["%$search%", $search, "%$search%"];
}

// 2. FETCH ITEMS (Simplified Query)
try {
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM items i WHERE $where");
    $countStmt->execute($params);
    $totalItems = $countStmt->fetchColumn();
    $totalPages = ceil($totalItems / $limit);

    $query = "
        SELECT i.*, 
        (SELECT COUNT(*) FROM entity_claims WHERE item_id = i.item_id AND status = 'verified') as owner_count
        FROM items i 
        WHERE $where 
        ORDER BY i.item_id DESC 
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Query Error: " . $e->getMessage();
}
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-6 mb-10">
    <div>
        <h1 class="text-4xl font-black text-slate-900 tracking-tight italic uppercase">Entity Directory</h1>
        <p class="text-slate-500 text-[10px] font-black uppercase tracking-widest mt-1 italic">
            FameBase Repo / <span class="text-blue-600"><?= number_format($totalItems) ?></span> Registered Nodes
        </p>
    </div>
    <div class="flex gap-3 w-full md:w-auto">
        <form method="GET" action="index.php" class="relative flex-1 md:w-64">
            <input type="hidden" name="page" value="famebase">
            <input type="hidden" name="tab" value="items">
            <i class="fas fa-search absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search QID or Name..." 
                   class="w-full pl-10 pr-4 py-4 bg-white border border-slate-200 rounded-[1.5rem] text-xs font-bold outline-none focus:ring-2 ring-blue-500 shadow-sm transition-all">
        </form>
        <a href="index.php?page=famebase&tab=add-new" class="bg-slate-900 text-white px-8 py-4 rounded-[2rem] font-black text-xs uppercase tracking-widest hover:bg-blue-600 shadow-xl transition-all flex items-center gap-2">
            <i class="fas fa-plus"></i> New Entity
        </a>
    </div>
</div>

<div class="bg-white rounded-[3rem] border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-100">
                    <th class="p-6 text-[10px] font-black uppercase text-slate-400">Identity</th>
                    <th class="p-6 text-[10px] font-black uppercase text-slate-400">Description</th>
                    <th class="p-6 text-[10px] font-black uppercase text-slate-400 text-center">Repo Status</th>
                    <th class="p-6 text-[10px] font-black uppercase text-slate-400 text-right">Control</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                <?php if (empty($items)): ?>
                    <tr><td colspan="4" class="p-20 text-center text-slate-300 italic font-black uppercase">No entities found in this sector.</td></tr>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <tr class="hover:bg-slate-50/50 transition-all group">
                            <td class="p-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 flex items-center justify-center overflow-hidden border border-slate-50 shadow-inner">
                                        <i class="fas fa-fingerprint text-slate-300 text-xl"></i>
                                    </div>
                                    <div>
                                        <p class="text-xs font-black text-slate-900 leading-none"><?= htmlspecialchars($item['name']) ?></p>
                                        <div class="flex items-center gap-2 mt-2">
                                            <span class="text-[9px] font-mono bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-black"><?= $item['qid'] ?></span>
                                            <?php if ($item['owner_count'] > 0): ?>
                                                <span class="text-[8px] font-black text-emerald-500 uppercase italic"><i class="fas fa-check-double mr-1"></i>Verified</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="p-6">
                                <p class="text-[10px] text-slate-400 font-medium leading-relaxed max-w-xs truncate italic">
                                    <?= htmlspecialchars($item['description'] ?: 'Pending narrative data...') ?>
                                </p>
                            </td>
                            <td class="p-6 text-center">
                                <span class="px-3 py-1 rounded-lg text-[8px] font-black uppercase tracking-widest <?= $item['status'] == 'published' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-50 text-amber-600' ?>">
                                    <?= $item['status'] ?>
                                </span>
                            </td>
                            <td class="p-6 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="/wiki/<?= $item['qid'] ?>" target="_blank" class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-slate-900 hover:text-white transition-all shadow-sm">
                                        <i class="fas fa-eye text-xs"></i>
                                    </a>
                                    <a href="index.php?page=famebase&tab=entity-editor&id=<?= $item['item_id'] ?>" class="w-10 h-10 flex items-center justify-center rounded-xl bg-slate-50 text-slate-400 hover:bg-blue-600 hover:text-white transition-all shadow-sm">
                                        <i class="fas fa-pen text-xs"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="p-8 bg-slate-50 border-t border-slate-100 flex flex-wrap justify-center items-center gap-2">
        <?php 
        $base_url = "index.php?page=famebase&tab=items&q=".urlencode($search);
        
        if ($pageNum > 1): ?>
            <a href="<?= $base_url ?>&p=<?= $pageNum - 1 ?>" class="px-4 h-10 flex items-center justify-center rounded-xl bg-white text-slate-400 border border-slate-200 text-[10px] font-black uppercase hover:bg-slate-900 transition-all shadow-sm">
               <i class="fas fa-chevron-left mr-2"></i> Prev
            </a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= $totalPages; $i++):
            if ($i == 1 || $i == $totalPages || ($i >= $pageNum - $range && $i <= $pageNum + $range)):
                $isActive = ($i == $pageNum); ?>
                <a href="<?= $base_url ?>&p=<?= $i ?>" 
                   class="w-10 h-10 flex items-center justify-center rounded-xl text-[10px] font-black transition-all <?= $isActive ? 'bg-slate-900 text-white shadow-lg' : 'bg-white text-slate-400 border border-slate-100 hover:text-blue-600' ?>">
                    <?= $i ?>
                </a>
            <?php elseif ($i == $pageNum - $range - 1 || $i == $pageNum + $range + 1): ?>
                <span class="px-2 text-slate-300">...</span>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($pageNum < $totalPages): ?>
            <a href="<?= $base_url ?>&p=<?= $pageNum + 1 ?>" class="px-4 h-10 flex items-center justify-center rounded-xl bg-white text-slate-400 border border-slate-200 text-[10px] font-black uppercase hover:bg-slate-900 transition-all shadow-sm">
                Next <i class="fas fa-chevron-right ml-2"></i>
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>