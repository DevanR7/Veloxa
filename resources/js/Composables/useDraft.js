import { ref, onMounted, onUnmounted } from 'vue';

export function useDraft(draftKey, formObject) {
    const lastSaved = ref('');
    const hasDraftLoaded = ref(false);
    let intervalId = null;

    const saveDraft = () => {
        // Jangan simpan jika form masih benar-benar kosong
        if (formObject.products && formObject.products.length === 0 && !formObject.supplier_id && !formObject.client_id) return;
        
        const draft = {
            ...formObject.data(), // Ekstrak data murni dari form Inertia
            saved_at: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
        };
        
        localStorage.setItem(draftKey, JSON.stringify(draft));
        lastSaved.value = draft.saved_at;
    };

    const loadDraft = () => {
        const saved = localStorage.getItem(draftKey);
        if (saved) {
            try {
                const draft = JSON.parse(saved);
                
                // Kembalikan data draft ke dalam form object Inertia
                Object.keys(draft).forEach(key => {
                    if (key !== 'saved_at') formObject[key] = draft[key];
                });

                hasDraftLoaded.value = true;
                lastSaved.value = draft.saved_at;
            } catch (e) { console.error("Gagal meload draft", e); }
        }
    };

    const clearDraftAndReload = () => {
        if (intervalId) clearInterval(intervalId);
        localStorage.removeItem(draftKey);
        window.location.reload();
    };

    const clearDraft = () => {
        if (intervalId) clearInterval(intervalId);
        localStorage.removeItem(draftKey);
    };

    onMounted(() => {
        loadDraft();
        intervalId = setInterval(saveDraft, 3000); // Auto-save tiap 3 detik
    });

    onUnmounted(() => {
        if (intervalId) clearInterval(intervalId);
    });

    return { lastSaved, hasDraftLoaded, clearDraftAndReload, clearDraft };
}