<?php
/**
 * modules/famebase/admin/entity-editor.php
 * DEBUGGER EDITION: On-screen response tracking 🗿
 */
global $pdo;

$itemId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$itemId) die("Q-NODE ID REQUIRED");

// Fetch Entity
$stmt = $pdo->prepare("SELECT * FROM items WHERE item_id = ?");
$stmt->execute([$itemId]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);

// Fetch Statements
$stmtS = $pdo->prepare("
    SELECT s.*, p.name as prop_name, p.pid, p.type as prop_type, i.name as val_item_name
    FROM statements s
    JOIN properties p ON s.property_id = p.property_id
    LEFT JOIN items i ON s.value_item_id = i.item_id
    WHERE s.subject_item_id = ?
    ORDER BY p.name ASC
");
$stmtS->execute([$itemId]);
$statements = $stmtS->fetchAll(PDO::FETCH_ASSOC);
$grouped = []; foreach($statements as $s) { $grouped[$s['property_id']][] = $s; }
?>

<div id="semantic-debug" class="fixed top-5 right-5 w-80 bg-slate-900 text-green-400 p-4 rounded-2xl font-mono text-[10px] shadow-2xl z-[9999] border border-slate-700 hidden">
    <div class="flex justify-between mb-2 border-b border-slate-700 pb-2">
        <span class="text-white font-black">GRAPH LOGS 🗿</span>
        <button onclick="document.getElementById('semantic-debug').classList.add('hidden')" class="text-slate-500">X</button>
    </div>
    <div id="debug-logs" class="max-h-60 overflow-y-auto space-y-1"></div>
</div>

<div class="max-w-6xl mx-auto space-y-10 pb-40" id="editor-root" data-qid="<?= $item['qid'] ?>">
    <div class="px-4 flex justify-between items-center">
        <div>
            <h1 class="text-4xl font-black italic uppercase"><?= htmlspecialchars($item['name']) ?></h1>
            <p class="text-[10px] font-mono text-blue-600 font-black uppercase tracking-widest">Node ID: <?= $item['qid'] ?></p>
        </div>
        <button onclick="location.reload()" class="bg-slate-100 p-4 rounded-full hover:bg-slate-200 transition-all">
            <i class="fas fa-sync-alt"></i>
        </button>
    </div>

    <div class="bg-white rounded-[3.5rem] border border-slate-200 shadow-sm relative overflow-visible">
        <table class="w-full text-left">
            <tbody id="statement-rows" class="divide-y divide-slate-100">
                <?php foreach ($grouped as $pid => $group): $p = $group[0]; ?>
                <tr class="prop-group-header" data-pid="<?= $pid ?>" data-type="<?= $p['prop_type'] ?>">
                    <td class="p-8 w-1/3 align-top bg-slate-50/30 border-r border-slate-50">
                        <p class="text-sm font-black text-slate-900 uppercase italic"><?= htmlspecialchars($p['prop_name']) ?></p>
                        <span class="text-[9px] font-mono text-slate-400"><?= $p['pid'] ?></span>
                        <button onclick="EditorEngine.addNewValueRow(this)" class="block mt-4 text-[9px] font-black text-blue-500 uppercase">+ Add Value</button>
                    </td>
                    <td class="p-0">
                        <div class="values-list divide-y divide-slate-50">
                            <?php foreach ($group as $s): ?>
                            <div class="stmt-row flex items-center justify-between p-8 group relative" data-sid="<?= $s['statement_id'] ?>">
                                <div class="flex-1">
                                    <div class="val-display text-sm font-bold text-slate-700">
                                        <?= $p['prop_type'] === 'item' ? htmlspecialchars($s['val_item_name']) : htmlspecialchars($s['value_string'] ?? $s['value_date'] ?? 'Empty') ?>
                                    </div>
                                    <div class="val-edit hidden"></div>
                                    <input type="hidden" class="actual-value" value="<?= $s['value_item_id'] ?? $s['value_string'] ?? $s['value_date'] ?>">
                                </div>
                                <div class="flex gap-4">
                                    <button onclick="EditorEngine.toggleEdit(this)" class="text-[10px] font-black text-slate-300 hover:text-blue-500 uppercase">Edit</button>
                                    <button onclick="EditorEngine.publishSingle(this)" class="publish-btn hidden bg-blue-600 text-white px-5 py-2 rounded-xl text-[9px] font-black uppercase shadow-lg">Publish 🗿</button>
                                    <button onclick="EditorEngine.handleDelete('<?= $s['statement_id'] ?>', this)" class="text-slate-200 hover:text-rose-500"><i class="fas fa-trash-alt"></i></button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <div class="new-values-container"></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="p-10 bg-slate-900 rounded-b-[3.5rem] mt-10">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-end">
                <div class="space-y-3">
                    <label class="text-[9px] font-black text-slate-500 uppercase ml-4">Property</label>
                    <select id="new-prop-trigger"></select>
                </div>
                <div id="new-val-wrapper" class="space-y-3 opacity-20 pointer-events-none transition-all">
                    <label class="text-[9px] font-black text-slate-500 uppercase ml-4">Value</label>
                    <div id="new-val-input-area"></div>
                    <input type="hidden" id="new-val-field-hidden">
                </div>
                <button onclick="EditorEngine.publishNewStatement(this)" class="bg-blue-600 text-white h-[58px] rounded-2xl font-black text-[10px] uppercase shadow-lg hover:bg-white hover:text-slate-900 transition-all">
                    Publish New 🗿
                </button>
            </div>
        </div>
    </div>
</div>

<style>
    .ts-dropdown { z-index: 9999 !important; position: absolute !important; }
    .ts-control { border-radius: 1.5rem !important; padding: 14px 20px !important; border: none !important; background: #f8fafc !important; font-weight: 800 !important; }
</style>

<script>
const EditorEngine = {
    tempProp: null,
    propSearch: null,
    currentNewVal: null,

    log: function(msg, isError = false) {
        const debug = document.getElementById('semantic-debug');
        const logs = document.getElementById('debug-logs');
        debug.classList.remove('hidden');
        const time = new Date().toLocaleTimeString();
        logs.innerHTML += `<div class="${isError ? 'text-rose-400' : 'text-green-400'}">[${time}] ${msg}</div>`;
        logs.scrollTop = logs.scrollHeight;
    },

    init: function() {
        this.propSearch = new TomSelect('#new-prop-trigger', {
            valueField: 'id', labelField: 'name', searchField: ['name', 'pid'],
            load: (q, cb) => { fetch(`/modules/famebase/api/search_properties.php?q=${q}`).then(r => r.json()).then(j => cb(j)); },
            onChange: (id) => this.handlePropSelect(id)
        });
    },

    handlePropSelect: async function(pid) {
        if(!pid) return;
        this.log("Fetching rules for Property: " + pid);
        const res = await fetch(`/modules/famebase/api/meta/get_property_rules.php?property_id=${pid}`);
        const json = await res.json();
        
        if(json.success) {
            this.tempProp = { type: json.data.type, id: pid, name: this.propSearch.options[pid].name };
            document.getElementById('new-val-wrapper').classList.remove('opacity-20', 'pointer-events-none');
            this.renderField(document.getElementById('new-val-input-area'), json.data.type, 'main', '', null, true);
        } else {
            this.log("Error loading rules: " + json.message, true);
        }
    },

    renderField: function(container, type, id, currentVal = '', row = null, isMain = false) {
        container.innerHTML = '';
        if (type === 'item') {
            const sel = document.createElement('select');
            container.appendChild(sel);
            new TomSelect(sel, {
                valueField: 'item_id', labelField: 'name', searchField: ['name'],
                load: (q, cb) => { fetch(`/modules/famebase/api/search_items.php?q=${q}`).then(r => r.json()).then(j => cb(j)); },
                onChange: (val) => {
                    if(isMain) this.currentNewVal = val;
                    if(row) row.querySelector('.actual-value').value = val;
                }
            });
        } else {
            const inp = document.createElement('input');
            inp.type = (type === 'date') ? 'date' : 'text';
            inp.className = "w-full p-4 bg-slate-100 rounded-2xl font-bold outline-none";
            inp.oninput = (e) => {
                if(isMain) this.currentNewVal = e.target.value;
                if(row) row.querySelector('.actual-value').value = e.target.value;
            };
            container.appendChild(inp);
        }
    },

    publishSingle: async function(btn) {
        const row = btn.closest('.stmt-row');
        const sid = row.dataset.sid;
        const val = row.querySelector('.actual-value').value;
        const pid = btn.closest('.prop-group-header').dataset.pid;

        this.log(`Publishing update for SID: ${sid}...`);
        
        const fd = new FormData();
        fd.append('action', 'update');
        fd.append('sid', sid);
        fd.append('value', val);

        const res = await fetch('/modules/famebase/api/entity/statement_crud.php', { method: 'POST', body: fd });
        const data = await res.json();

        if(data.success) {
            this.log("Update Success! Reloading...");
            setTimeout(() => location.reload(), 500);
        } else {
            this.log("Update Failed: " + data.message, true);
            btn.innerHTML = "Retry 🗿";
        }
    },

    publishNewStatement: async function(btn) {
        const val = this.currentNewVal;
        const qid = document.getElementById('editor-root').dataset.qid;
        
        this.log(`Attempting to create new statement for ${qid}...`);

        const fd = new FormData();
        fd.append('subject_qid', qid);
        fd.append('property_id', this.tempProp.id);
        fd.append('value', val);

        const res = await fetch('/modules/famebase/api/entity/statement_crud.php', { method: 'POST', body: fd });
        const data = await res.json();

        if(data.success) {
            this.log("Statement Created! ID: " + data.sid);
            setTimeout(() => location.reload(), 1000);
        } else {
            this.log("Creation Failed: " + data.message, true);
        }
    },

    toggleEdit: function(btn) {
        const row = btn.closest('.stmt-row');
        const type = btn.closest('.prop-group-header').dataset.type;
        const display = row.querySelector('.val-display');
        const edit = row.querySelector('.val-edit');
        const pub = row.querySelector('.publish-btn');

        if(edit.classList.contains('hidden')) {
            edit.classList.remove('hidden');
            display.classList.add('hidden');
            pub.classList.remove('hidden');
            btn.innerText = "Cancel";
            this.renderField(edit, type, 'edit', '', row);
        } else {
            location.reload();
        }
    }
};
document.addEventListener('DOMContentLoaded', () => EditorEngine.init());
</script>