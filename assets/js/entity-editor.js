/**
 * modules/famebase/assets/js/entity-editor.js
 * The "Central Nervous System" of the UI.
 * Simplified for: Statements only (No Qualifiers/Refs)
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // 1. MAIN CLICK ORCHESTRATOR
    document.body.addEventListener('click', function(e) {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        const sid    = btn.dataset.sid; // Statement ID
        const pid    = btn.dataset.pid; // Property ID

        switch(action) {
            
            // --- Statement Actions ---
            case 'add-statement':
                // Naya statement add karne ke liye modal open karega (Property search se start)
                StatementModal.openNew();
                break;
            
            case 'edit-statement':
                // Purane statement ko edit karne ke liye
                StatementModal.open(sid, pid, 'edit');
                break;

            case 'add-value': 
                // Agar kisi existing property category mein naya value dalna ho
                StatementModal.open(null, pid, 'add_value');
                break;

            case 'delete-statement':
                EntityEditor.handleDelete('statement', sid);
                break;

            // Note: Qualifier aur Reference ke cases yahan se hata diye gaye hain
            // taaki UI logic clean rahe.
        }
    });
});

/**
 * EntityEditor Global Utilities
 */
const EntityEditor = {

    /**
     * Common Delete Handler
     */
    handleDelete: async function(type, id) {
        const messages = {
            statement: "Withdraw this claim? This action cannot be undone."
        };

        if (!confirm(messages[type])) return;

        // API Endpoint (Make sure this exists on your server)
        const endpoint = `https://famedata.org/modules/famebase/api/entity/${type}_delete.php`;
        const fd = new FormData();
        
        if (type === 'statement') fd.append('sid', id);

        try {
            const res = await fetch(endpoint, { method: 'POST', body: fd });
            const data = await res.json();
            
            if (data.success) {
                location.reload(); 
            } else {
                alert("Error: " + (data.message || "Failed to delete node."));
            }
        } catch (err) {
            console.error("Delete Error:", err);
            alert("Network error. Could not reach graph engine.");
        }
    },

    /**
     * Real-time search for items (Global Utility for TomSelect)
     */
    searchItems: async function(query, classes = '') {
        const res = await fetch(`https://famedata.org/modules/famebase/api/search_items.php?q=${query}&classes=${classes}`);
        return await res.json();
    }
};