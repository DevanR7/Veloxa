<script setup>
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Checkbox from 'primevue/checkbox';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    totalVisibleWidthPct: {
        type: Number,
        required: true,
    },
});
</script>

<template>
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-3.5 bg-gray-50 dark:bg-gray-850 rounded-lg border border-gray-200 dark:border-gray-700">
            <div>
                <h4 class="text-xs font-bold text-gray-900 dark:text-white">Pengaturan Kolom Tabel Fisik</h4>
                <p class="text-xs text-gray-500 mt-0.5">
                    Aktifkan kolom yang diperlukan, sesuaikan nama judul kolom, dan atur persentase lebarnya.
                </p>
            </div>
            <div class="flex items-center gap-2 text-xs font-bold">
                <span class="text-gray-500">Total Lebar Kolom:</span>
                <span 
                    :class="[
                        Math.abs(totalVisibleWidthPct - 100) < 0.1 
                            ? 'text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-800' 
                            : 'text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800',
                        'px-2.5 py-1 rounded-md'
                    ]"
                >
                    {{ totalVisibleWidthPct }}%
                </span>
            </div>
        </div>

        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
            <table class="w-full text-left text-xs divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-100/75 dark:bg-gray-800 font-bold text-gray-700 dark:text-gray-300">
                    <tr>
                        <th class="px-3.5 py-2.5 w-14 text-center">Aktif</th>
                        <th class="px-3.5 py-2.5 w-32">Field Asli</th>
                        <th class="px-3.5 py-2.5">Label Header Kolom Cetak</th>
                        <th class="px-3.5 py-2.5 w-32">Lebar (%)</th>
                        <th class="px-3.5 py-2.5 w-40">Perataan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                    <tr 
                        v-for="(col, idx) in form.columns_config" 
                        :key="col.key"
                        :class="col.visible === false ? 'opacity-50 bg-gray-50/50 dark:bg-gray-850/50' : ''"
                    >
                        <td class="px-3.5 py-2 text-center">
                            <Checkbox 
                                v-model="col.visible" 
                                :binary="true" 
                            />
                        </td>
                        <td class="px-3.5 py-2 font-mono text-[11px] text-gray-500">
                            {{ col.key }}
                        </td>
                        <td class="px-3.5 py-2">
                            <TextInput 
                                v-model="col.label"
                                :disabled="col.visible === false"
                                class="!w-full"
                            />
                        </td>
                        <td class="px-3.5 py-2">
                            <div class="flex items-center gap-1">
                                <TextInput 
                                    type="number" 
                                    min="1" 
                                    max="90" 
                                    step="0.5"
                                    v-model.number="col.width_pct"
                                    :disabled="col.visible === false"
                                    class="!w-24 font-mono"
                                />
                                <span class="text-gray-400 font-medium text-xs">%</span>
                            </div>
                        </td>
                        <td class="px-3.5 py-2">
                            <SelectInput 
                                v-model="col.align"
                                :options="[
                                    { label: 'Kiri (Left)', value: 'left' },
                                    { label: 'Tengah (Center)', value: 'center' },
                                    { label: 'Kanan (Right)', value: 'right' }
                                ]"
                                :filter="false"
                                :showClear="false"
                                :disabled="col.visible === false"
                                class="!w-36"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
