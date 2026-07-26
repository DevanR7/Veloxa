import { ref, onMounted, onUnmounted, watch } from 'vue';

export function useDraft(draftKey, formObject, options = { autoLoad: true }) {
    const lastSaved = ref('');
    const hasDraftLoaded = ref(false);
    let intervalId = null;

    const saveDraft = () => {
        // Jangan simpan saat form sedang proses submit
        if (formObject.processing) return;
        
        const data = formObject.data();
        
        // Cek jika data masih sepenuhnya kosong (opsional)
        let hasValue = false;
        const cleanData = {};
        for (const key in data) {
            // Abaikan file/blob karena tidak bisa di-stringify dengan baik ke localStorage
            if (data[key] instanceof File || data[key] instanceof Blob) {
                continue;
            }
            if (data[key] !== null && data[key] !== '' && data[key] !== undefined) {
                hasValue = true;
            }
            cleanData[key] = data[key];
        }

        // Jangan simpan jika tidak ada data sama sekali
        if (!hasValue) return;

        const draft = {
            ...cleanData,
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
                    if (key !== 'saved_at' && formObject[key] !== undefined) {
                        formObject[key] = draft[key];
                    }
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
        hasDraftLoaded.value = false;
        lastSaved.value = '';
    };

    onMounted(() => {
        if (options.autoLoad === true) {
            loadDraft();
        }
        if (options.autoSave === true) {
            intervalId = setInterval(saveDraft, 3000);
        }
    });

    onUnmounted(() => {
        if (intervalId) clearInterval(intervalId);
    });

    return { lastSaved, hasDraftLoaded, clearDraftAndReload, clearDraft };
}