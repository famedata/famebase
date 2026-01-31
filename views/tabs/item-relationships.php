<?php
/**
 * modules/famebase/views/tabs/item-relationships.php
 * Robust Graph Relationship Engine
 */

// Filter properties where the value type is an 'item' (node-to-node links)
$relationshipProps = array_filter($propertiesList, function($prop) {
    return isset($prop['values'][0]['property_type']) && $prop['values'][0]['property_type'] === 'item';
});
?>

<div class="space-y-10">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <?php foreach($relationshipProps as $pid => $prop): ?>
            <div class="bg-white border border-slate-100 rounded-[2.5rem] p-8 group relative overflow-hidden">
                
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-10 h-10 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 group-hover:bg-slate-900 group-hover:text-white transition-all duration-500">
                        <i class="fas fa-vector-square text-xs"></i>
                    </div>
                    <div>
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-[0.2em] mb-0.5">Connection Type</p>
                        <span class="text-xs font-black uppercase tracking-widest text-slate-900"><?= htmlspecialchars($prop['name']) ?></span>
                    </div>
                </div>

                <div class="space-y-3" id="rel-list-<?= $pid ?>">
                    <?php foreach($prop['values'] as $val): 
                        if (empty($val['value_item_slug'])) continue; 
                        $sid = $val['statement_id'];
                    ?>
                        <div class="relative group/link-item" id="rel-row-<?= $sid ?>">
                            <a href="/wiki/<?= $val['value_item_slug'] ?>" class="flex items-center justify-between p-4 rounded-3xl bg-slate-50/50 hover:bg-white border border-transparent hover:border-slate-100 transition-all">
                                <div class="flex items-center gap-4">
                                    <div class="w-12 h-12 rounded-full bg-white flex items-center justify-center shadow-inner">
                                        <i class="fas fa-link text-slate-300"></i>
                                    </div>
                                    <div>
                                        <p class="text-sm font-black text-slate-800"><?= htmlspecialchars($val['value_item_name']) ?></p>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter">ID <?= $val['value_item_slug'] ?></p>
                                    </div>
                                </div>
                                <i class="fas fa-arrow-right text-[10px] text-slate-200"></i>
                            </a>

                            <?php if ($can_edit): ?>
                                <button onclick="REL_EDITOR.delete('<?= $sid ?>')" class="absolute -top-1 -right-1 w-7 h-7 bg-white shadow-lg border border-slate-100 rounded-full text-rose-500 text-[10px] flex items-center justify-center opacity-0 group-hover/link-item:opacity-100 hover:bg-rose-500 hover:text-white transition-all z-20">
                                    <i class="fas fa-trash"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($can_edit): ?>
                    <div id="rel-add-zone-<?= $pid ?>" class="mt-6">
                        <button onclick="REL_EDITOR.initSearch('<?= $pid ?>')" class="w-full py-4 rounded-3xl border border-dashed border-slate-200 text-[10px] font-black uppercase text-slate-400 hover:border-blue-400 hover:text-blue-600 transition-all">
                            + Add Relationship
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<script>
/**
 * REL_EDITOR: Graph Connection Controller
 */
const REL_EDITOR = {
    initSearch: function(pid) {
        const zone = document.getElementById(`rel-add-zone-${pid}`);
        const inputId = `search-${pid}`;
        zone.innerHTML = `
            <div class="bg-slate-50 p-4 rounded-3xl border border-slate-200 animate-in fade-in slide-in-from-bottom-2">
                <select id="${inputId}"></select>
                <div class="flex gap-2 mt-3">
                    <button onclick="location.reload()" class="flex-1 text-[10px] font-black uppercase text-slate-400">Cancel</button>
                    <button onclick="REL_EDITOR.save('${pid}', '${inputId}')" class="flex-1 bg-blue-600 text-white rounded-xl py-2 text-[10px] font-black uppercase">Link Node</button>
                </div>
            </div>
        `;

        new TomSelect(`#${inputId}`, {
            valueField: 'item_id', labelField: 'name', searchField: ['name', 'qid'],
            placeholder: 'Search Knowledge Graph...',
            // Path updated to modular API
            load: (q, cb) => fetch(`/modules/famebase/api/search_items.php?q=${q}&for_property_id=${pid}`).then(r => r.json()).then(cb),
            render: {
                option: (data, escape) => `<div class="p-2 text-sm"><b>${escape(data.name)}</b> <small class="text-slate-400">${escape(data.qid)}</small></div>`
            }
        });
    },

    save: async function(pid, inputId) {
        const targetId = document.getElementById(inputId).tomselect.getValue();
        if (!targetId) return;

        const fd = new FormData();
        fd.append('action_type', 'add_statement');
        fd.append('property_id', pid);
        fd.append('subject_item_id', '<?= $item['item_id'] ?>'); // Updated variable name
        fd.append('value_input', targetId);

        // Path updated to modular statement-handler
        const res = await fetch('/modules/famebase/api/statement-handler.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) location.reload();
        else alert(data.message);
    },

    delete: async function(sid) {
        if (!confirm("Destroy this graph connection?")) return;

        const fd = new FormData();
        fd.append('action_type', 'delete_statement');
        fd.append('statement_id', sid);

        try {
            // Path updated to modular statement-handler
            const res = await fetch('/modules/famebase/api/statement-handler.php', { method: 'POST', body: fd });
            const data = await res.json();
            
            if (data.success) {
                const el = document.getElementById(`rel-row-${sid}`);
                el.classList.add('opacity-0', 'scale-95');
                setTimeout(() => el.remove(), 300);
            } else {
                alert("Error: " + data.message);
            }
        } catch (e) {
            alert("Connection to Graph API failed");
        }
    }
};
</script>