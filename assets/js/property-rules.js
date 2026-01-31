/**
 * modules/famebase/assets/js/property-rules.js
 * Rule Fetcher & Client-side Validator
 */
const PropertyRules = {
    cache: {},

    // Fetch rules (allowed values, classes, schema)
    get: async function(pid) {
        if (this.cache[pid]) return this.cache[pid];

        try {
            const [rulesRes, schemaRes] = await Promise.all([
                fetch(`https://famedata.org/modules/famebase/api/meta/get_property_rules.php?property_id=${pid}`).then(r => r.json()),
                fetch(`https://famedata.org/modules/famebase/api/meta/get_property_schema.php?property_id=${pid}`).then(r => r.json())
            ]);

            const combined = {
                allowed_values: rulesRes.data?.allowed_values || [],
                allowed_classes: rulesRes.data?.allowed_classes || [],
                schema: schemaRes.schema || {}
            };

            this.cache[pid] = combined;
            return combined;
        } catch (err) {
            console.error("Meta Fetch Error:", err);
            return null;
        }
    },

    // Pre-check value before sending to API
    validate: async function(pid, type, value) {
        const fd = new FormData();
        fd.append('property_id', pid);
        fd.append('value_type', type);
        fd.append('value', value);

        const res = await fetch('https://famedata.org/modules/famebase/api/entity/validate_value.php', {
            method: 'POST',
            body: fd
        });
        return await res.json();
    }
};