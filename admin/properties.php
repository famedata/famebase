<?php
/**
 * modules/famebase/admin/properties.php
 * Property Schema Manager - FameBase Repo
 */
global $pdo;

// 1. HANDLE DELETE ACTION
if (isset($_GET['delete_id']) && $_SESSION['user_role'] === 'admin') {
    $deleteId = (int)$_GET['delete_id'];
    try {
        $pdo->prepare("DELETE FROM properties WHERE property_id = ?")->execute([$deleteId]);
        header("Location: index.php?page=famebase&tab=properties&status=deleted");
        exit;
    } catch (Exception $e) {
        $error = "Integrity Lock: Property is currently in use by entities.";
    }
}

// 2. FETCH PROPERTIES
$query = "
    SELECT p.*, 
    (SELECT COUNT(*) FROM external_platforms ep WHERE ep.property_id = p.property_id) as is_external,
    (SELECT COUNT(*) FROM property_aliases pa WHERE pa.property_id = p.property_id) as alias_count
    FROM properties p 
    ORDER BY p.property_id DESC
";
$properties = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

/**
 * HELPER: Get Property Icon based on Data Type
 */
function getPropertyIcon($type, $is_external) {
    if ($is_external) return 'fa-brands fa-hubspot'; // Branded feel for external links
    
    switch ($type) {
        case 'item':   return 'fa-link-slash';
        case 'date':   return 'fa-calendar-day';
        case 'url':    return 'fa-globe';
        case 'media':  return 'fa-photo-film';
        case 'int':    return 'fa-arrow-1-9';
        case 'string': return 'fa-quote-left';
        default:       return 'fa-tag';
    }
}
?>

<div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-10">
    <div>
        <h1 class="text-4xl font-black text-slate-900 tracking-tight italic uppercase">Property Schema</h1>
        <p class="text-slate-500 text-[10px] font-black uppercase tracking-widest mt-1 italic">
            FameBase Repo / <span class="text-blue-600"><?= count($properties) ?></span> PID Definitions
        </p>
    </div>
    <a href="index.php?page=famebase&tab=add-property" class="bg-slate-900 text-white px-8 py-4 rounded-[2rem] font-black text-xs uppercase tracking-widest hover:bg-blue-600 shadow-xl transition-all flex items-center gap-2">
        <i class="fas fa-plus"></i> New Property
    </a>
</div>

<?php if (isset($error)): ?>
    <div class="mb-8 p-5 bg-red-50 text-red-700 rounded-[2rem] border-2 border-red-100 font-black text-xs uppercase italic flex items-center gap-3 animate-pulse">
        <i class="fas fa-exclamation-triangle"></i> <?= $error ?>
    </div>
<?php endif; ?>

<div class="bg-white rounded-[3rem] border border-slate-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-slate-50 border-b border-slate-100">
                    <th class="p-8 text-[10px] font-black uppercase text-slate-400 tracking-widest">Descriptor</th>
                    <th class="p-8 text-[10px] font-black uppercase text-slate-400 tracking-widest">Details</th>
                    <th class="p-8 text-[10px] font-black uppercase text-slate-400 tracking-widest">Type Constraints</th>
                    <th class="p-8 text-[10px] font-black uppercase text-slate-400 text-center tracking-widest">Aliases</th>
                    <th class="p-8 text-[10px] font-black uppercase text-slate-400 text-right tracking-widest">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                <?php if (empty($properties)): ?>
                    <tr><td colspan="5" class="p-20 text-center text-slate-300 italic font-black uppercase">No schema entries detected.</td></tr>
                <?php else: ?>
                    <?php foreach ($properties as $p): 
                        $icon = getPropertyIcon($p['type'], $p['is_external']);
                    ?>
                        <tr class="hover:bg-slate-50/50 transition-all group">
                            <td class="p-8">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-2xl bg-white border border-slate-100 flex items-center justify-center shadow-sm group-hover:bg-slate-900 group-hover:text-white transition-all">
                                        <i class="fas <?= $icon ?> text-xs"></i>
                                    </div>
                                    <span class="text-[10px] font-mono bg-slate-50 text-slate-500 px-3 py-1 rounded-lg font-black border border-slate-100">
                                        <?= $p['pid'] ?: 'P'.$p['property_id'] ?>
                                    </span>
                                </div>
                            </td>
                            <td class="p-8">
                                <p class="text-xs font-black text-slate-900 uppercase italic"><?= htmlspecialchars($p['name']) ?></p>
                                <p class="text-[9px] text-slate-400 font-bold uppercase tracking-tighter mt-1 max-w-xs truncate"><?= htmlspecialchars($p['description']) ?></p>
                            </td>
                            <td class="p-8">
                                <span class="px-3 py-1 rounded-full text-[8px] font-black uppercase italic bg-blue-50 text-blue-600 border border-blue-100 tracking-widest">
                                    <?= $p['type'] ?>
                                </span>
                            </td>
                            <td class="p-8 text-center">
                                <span class="text-[10px] font-black text-slate-400">
                                    <?= $p['alias_count'] ?>
                                </span>
                            </td>
                            <td class="p-8 text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-4">
                                    <a href="index.php?page=famebase&tab=edit-property&id=<?= $p['property_id'] ?>" class="text-slate-300 hover:text-blue-600 transition-all">
                                        <i class="fas fa-pen-nib text-xs"></i>
                                    </a>
                                    <a href="index.php?page=famebase&tab=properties&delete_id=<?= $p['property_id'] ?>" 
                                       onclick="return confirm('DANGER: Schema deletion affects all existing entities. Confirm PID removal?')"
                                       class="text-slate-300 hover:text-red-500 transition-all">
                                        <i class="fas fa-trash-can text-xs"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>