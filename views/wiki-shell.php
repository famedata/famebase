<?php
/**
 * modules/famebase/views/wiki-shell.php
 * Final Integrated Shell: CSS + Modals + JS Engine
 */

if (!defined('MODULES_PATH')) {
    die('MODULES_PATH not defined');
}
// 1. Prepare Metadata
$meta = [
    'title' => ($item['name'] ?? 'Entity') . " | FameData Repo",
];

// 2. Inject CSS into Header
add_action('famedata_head', function() {
    $css_url = '/modules/famebase/assets/css/style.css';
    $css_path = MODULES_PATH . 'famebase/assets/css/style.css';
    $v = file_exists($css_path) ? filemtime($css_path) : '1.0.0';
    echo '<link rel="stylesheet" href="' . $css_url . '?v=' . $v . '">';
    
    // TomSelect CSS for Autocomplete
    echo '<link href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" rel="stylesheet">';
});

// 3. Load Header
include MODULES_PATH . 'famebase/includes/header.php'; 
?>

<div class="flex flex-col lg:flex-row min-h-screen">
    
    <?php 
    $sidebar_path = MODULES_PATH . 'famebase/includes/sidebar.php';
    if (file_exists($sidebar_path)) {
        include $sidebar_path; 
    }
    ?>

    <main class="flex-1 w-full overflow-x-hidden">
        
        <div class="px-6 lg:px-16 py-8 bg-white border-b border-slate-100 relative">
            <?php if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'): ?>
                <a href="/admin/index.php?page=famebase&tab=edit-item&id=<?= $item['item_id'] ?>" 
                   class="absolute top-8 right-16 bg-slate-900 text-white px-5 py-2 rounded-full text-[10px] font-black uppercase italic hover:bg-blue-600 transition-all z-20 shadow-xl">
                   <i class="fas fa-pen-nib mr-2"></i> Edit Node
                </a>
            <?php endif; ?>

            <?php include __DIR__ . '/item-hero.php'; ?>
        </div>

        <div class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-slate-100 px-6 lg:px-16">
            <nav class="flex gap-8 overflow-x-auto scrollbar-hide">
                <?php foreach ($valid_tabs as $key => $filename): ?>
                    <a href="/wiki/<?= $qid ?>/<?= $key ?>" 
                       class="py-5 text-[10px] font-black uppercase tracking-[0.2em] whitespace-nowrap transition-all <?= $tab === $key ? 'text-blue-600 border-b-2 border-blue-600' : 'text-slate-400 hover:text-slate-600' ?>">
                         <?= str_replace('-', ' ', $key) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="flex flex-col xl:flex-row gap-10 p-6 lg:p-16">
            <div class="flex-1 min-h-[600px]">
                <div class="bg-white p-8 lg:p-12 rounded-[3rem] border border-slate-100 shadow-sm">
                    <?php 
                    if (isset($full_template_path) && file_exists($full_template_path)) {
                        include $full_template_path;
                    } else {
                        echo "<div class='py-20 text-center opacity-30 italic font-black uppercase text-xs tracking-widest'>Data Block Not Found</div>";
                    }
                    ?>
                </div>
            </div>

            <aside class="w-full xl:w-80 space-y-6">
                <div class="bg-slate-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden shadow-2xl">
                    <p class="text-[9px] font-black text-blue-400 uppercase mb-1 tracking-widest">Semantic Priority</p>
                    <p class="text-2xl font-black italic tracking-tighter uppercase">High Index</p>
                    <i class="fas fa-microchip absolute -right-4 -bottom-4 text-6xl opacity-10"></i>
                </div>

                <div class="bg-white rounded-[2.5rem] p-8 border border-slate-100 shadow-sm">
                    <h4 class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-4">Repo Integrity</h4>
                    <div class="w-full bg-slate-50 h-2 rounded-full overflow-hidden">
                        <div class="bg-blue-600 h-full w-[92%]"></div>
                    </div>
                    <p class="text-[9px] font-bold text-slate-400 mt-3 uppercase italic">92% Reliable Claims</p>
                </div>
            </aside>
        </div>

        <div class="px-6 lg:px-16 pb-16">
            <?php include MODULES_PATH . 'famebase/includes/footer.php'; ?>
        </div>
    </main>
</div>

<?php 
     
    include MODULES_PATH . 'famebase/views/modals/qualifier-edit-modal.php'; 
    include MODULES_PATH . 'famebase/views/modals/reference-edit-modal.php'; 
?>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

<script src="https://famedata.org/modules/famebase/assets/js/property-rules.js?v=<?= time() ?>"></script>
<script src="https://famedata.org/modules/famebase/assets/js/statement-modal.js?v=<?= time() ?>"></script>
<script src="https://famedata.org/modules/famebase/assets/js/entity-editor.js?v=<?= time() ?>"></script>

</body>
</html>