<div class="mb-10">
    <h1 class="text-4xl font-black text-slate-900 tracking-tight uppercase italic">Create Property</h1>
    <p class="text-slate-500 text-sm font-medium mt-1">Define new data fields for the FameBase Repo.</p>
</div>

<div id="statusBox" class="hidden mb-8 p-5 rounded-[2rem] border-2 font-black text-xs uppercase italic flex items-center gap-3">
    <span id="statusMsg"></span>
</div>

<form id="addPropertyForm" class="max-w-4xl space-y-8 bg-white p-10 rounded-[3rem] border border-slate-100 shadow-sm">
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="space-y-2">
            <label class="block text-[10px] font-black uppercase text-slate-400 ml-4">Property Name (Label)</label>
            <input type="text" name="name" required placeholder="e.g., Date of Birth" 
                   class="w-full px-6 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none font-bold text-slate-700">
        </div>

        <div class="space-y-2">
            <label class="block text-[10px] font-black uppercase text-slate-400 ml-4">Data Value Type</label>
            <select name="type" required class="w-full px-6 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none font-bold text-slate-700 appearance-none">
                <option value="string">String (Text)</option>
                <option value="int">Integer (Number)</option>
                <option value="date">Date</option>
                <option value="item">Item (Link to another QID)</option>
                <option value="url">URL (External Link)</option>
                <option value="media">Media (File ID)</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="space-y-2">
            <label class="block text-[10px] font-black uppercase text-slate-400 ml-4">Property ID (PID)</label>
            <input type="text" name="pid" placeholder="e.g., P50 (Leave blank for auto)" 
                   class="w-full px-6 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none font-bold text-slate-700">
        </div>

        <div class="space-y-2">
            <label class="block text-[10px] font-black uppercase text-slate-400 ml-4">Schema.org Mapping</label>
            <input type="text" name="schema_map" placeholder="e.g., birthDate, founder" 
                   class="w-full px-6 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none font-bold text-slate-700">
        </div>
    </div>

    <div class="space-y-2">
        <label class="block text-[10px] font-black uppercase text-slate-400 ml-4">Description / Usage Instruction</label>
        <textarea name="description" rows="3" placeholder="Describe how this property should be used..." 
                  class="w-full px-6 py-4 bg-slate-50 border-none rounded-2xl focus:ring-2 focus:ring-blue-500 outline-none font-bold text-slate-700"></textarea>
    </div>

    <button type="submit" id="submitBtn" class="w-full py-6 bg-slate-900 text-white rounded-[2.5rem] font-black text-sm uppercase tracking-[0.2em] shadow-2xl hover:bg-blue-600 transition-all">
        Deploy Property to Schema
    </button>
</form>

<script>
document.getElementById('addPropertyForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const btn = document.getElementById('submitBtn');
    const box = document.getElementById('statusBox');
    const msg = document.getElementById('statusMsg');

    btn.disabled = true;
    btn.textContent = 'DEPLOYING...';

    fetch('/modules/famebase/api/property-create.php', {
        method: 'POST',
        body: new FormData(this)
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            // Redirect to the new property view
            window.location.href = `/property/${data.pid}`;
        } else {
            box.className = 'mb-8 p-5 rounded-[2rem] border-2 font-black text-xs uppercase italic flex items-center gap-3 bg-red-50 text-red-600 border-red-100';
            msg.textContent = data.message || 'Deployment failed.';
            box.classList.remove('hidden');
            btn.disabled = false;
            btn.textContent = 'RETRY DEPLOYMENT';
        }
    })
    .catch(err => {
        console.error('Error:', err);
        btn.disabled = false;
        btn.textContent = 'SYSTEM ERROR - RETRY';
    });
});
</script>