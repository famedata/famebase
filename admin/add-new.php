<?php
/**
 * modules/famebase/admin/add-new.php
 * Modular "Create New Entity" View
 */
global $pdo;

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$initialName = $_GET['name'] ?? '';
?>

<div class="mb-10">
    <h1 class="text-4xl font-black text-slate-900 tracking-tight italic uppercase">Create Entity</h1>
    <p class="text-slate-500 text-sm font-medium mt-1">
        Populate the FameBase Knowledge Graph. Media can be linked via the Commons Registry after creation.
    </p>
</div>

<div id="errorBox" class="hidden mb-8 p-5 bg-red-50 text-red-700 rounded-[2rem] border-2 border-red-100 font-black text-xs uppercase italic flex items-center gap-3">
    <i class="fas fa-exclamation-circle text-lg"></i>
    <span id="errorMsg">Something went wrong.</span>
</div>

<form id="addItemForm" class="max-w-4xl space-y-8">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']); ?>">

    <div class="bg-white p-10 rounded-[3rem] border-2 border-slate-100 shadow-sm space-y-8">
        <div class="flex items-center gap-4 border-b border-slate-50 pb-6">
            <div class="w-12 h-12 rounded-2xl bg-slate-900 text-white flex items-center justify-center shadow-lg">
                <i class="fas fa-fingerprint"></i>
            </div>
            <div>
                <h3 class="text-sm font-black uppercase text-slate-900 italic">Entity Definition</h3>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">FameBase Repo</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="md:col-span-1">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 ml-2">Primary Language</label>
                <select name="lang_code" class="w-full bg-slate-50 border-2 border-transparent rounded-2xl p-4 text-xs font-black outline-none focus:bg-white focus:border-blue-500 transition-all shadow-inner">
                    <option value="en">English (Global)</option>
                    <option value="hi">Hindi (Local)</option>
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 ml-2">Label (Public Name)</label>
                <input type="text" id="name" name="name" required maxlength="255" value="<?= htmlspecialchars($initialName); ?>"
                       class="w-full bg-slate-50 border-2 border-transparent rounded-2xl p-4 text-xs font-black outline-none focus:bg-white focus:border-blue-500 transition-all shadow-inner" placeholder="e.g. Nicola Tesla">
            </div>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 ml-2">Brief Description</label>
            <textarea id="description" name="description" rows="3" maxlength="500"
                      class="w-full bg-slate-50 border-2 border-transparent rounded-2xl p-4 text-xs font-black outline-none focus:bg-white focus:border-blue-500 transition-all shadow-inner" 
                      placeholder="Summarize the importance or role of this entity..."></textarea>
        </div>

        <div>
            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 ml-2">Aliases (Comma Separated)</label>
            <input type="text" id="aliases" name="aliases" placeholder="J. Doe, Johnny Doe"
                   class="w-full bg-slate-50 border-2 border-transparent rounded-2xl p-4 text-xs font-black outline-none focus:bg-white focus:border-blue-500 transition-all shadow-inner">
        </div>
    </div>

    <button type="submit" id="submitBtn" 
            class="w-full py-6 bg-slate-900 text-white rounded-[2.5rem] font-black text-sm uppercase tracking-[0.2em] shadow-2xl hover:bg-blue-600 hover:scale-[1.01] active:scale-[0.98] transition-all">
        Finalize and Create
    </button>
</form>

<script>
    const addItemForm = document.getElementById('addItemForm');
    const submitBtn = document.getElementById('submitBtn');
    const errorBox = document.getElementById('errorBox');
    const errorMsg = document.getElementById('errorMsg');
    
    addItemForm.addEventListener('submit', function(e) {
        e.preventDefault();
        errorBox.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = 'EXECUTING DEPLOYMENT...';

        const formData = new FormData(addItemForm);

        // MODIFIED: Pointing to the new modular API path
        fetch('/modules/famebase/api/entity-create.php', {
            method: 'POST',
            body: formData,
        })
        .then(response => response.json().then(data => ({ status: response.status, body: data })))
        .then(result => {
            if (result.status === 200 && result.body.status === 'success') {
                window.location.href = result.body.redirect;
            } else {
                throw new Error(result.body.message || 'Validation Failed');
            }
        })
        .catch(error => {
            submitBtn.disabled = false;
            submitBtn.textContent = 'RETRY CREATION';
            errorMsg.textContent = error.message;
            errorBox.classList.remove('hidden');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    });
</script>