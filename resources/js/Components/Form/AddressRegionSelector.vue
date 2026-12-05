<script setup>
import { ref, onMounted, watch } from 'vue';
import axios from 'axios';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import { MapPin, Navigation, Compass, Mail, RefreshCw, SlidersHorizontal, AlertCircle, Building } from 'lucide-vue-next';

const provinceName = defineModel('provinceName', { type: String, default: '' });
const cityName = defineModel('cityName', { type: String, default: '' });
const districtName = defineModel('districtName', { type: String, default: '' });
const subdistrictId = defineModel('subdistrictId', { default: null });
const postalCode = defineModel('postalCode', { type: String, default: '' });

const props = defineProps({
    errors: {
        type: Object,
        default: () => ({})
    },
    disabled: {
        type: Boolean,
        default: false
    }
});

// State Mode: 'api' (dropdown bertingkat) atau 'manual' (input teks biasa)
const isManualMode = ref(false);

// State data dropdown
const provinces = ref([]);
const cities = ref([]);
const districts = ref([]);
const subdistricts = ref([]);

// Selected internal IDs untuk fetch bertingkat
const selectedProvinceId = ref(null);
const selectedCityId = ref(null);
const selectedDistrictId = ref(null);
const selectedSubdistrictId = ref(null);

// Loading indicators
const isLoadingProvinces = ref(false);
const isLoadingCities = ref(false);
const isLoadingDistricts = ref(false);
const isLoadingSubdistricts = ref(false);
const apiError = ref(null);

// Fetch Daftar Provinsi
const fetchProvinces = async () => {
    isLoadingProvinces.value = true;
    apiError.value = null;
    try {
        const res = await axios.get(route('admin.shipping.provinces'));
        if (res.data?.status === 'success' && Array.isArray(res.data?.data) && res.data.data.length > 0) {
            provinces.value = res.data.data.map(p => ({
                value: p.id,
                label: p.name
            }));

            // Jika ada initial provinceName dari data edit
            if (provinceName.value) {
                const match = provinces.value.find(p => p.label.toLowerCase() === provinceName.value.toLowerCase());
                if (match) {
                    selectedProvinceId.value = match.value;
                    await fetchCities(match.value, true);
                }
            }
        } else {
            // API token mungkin belum ada atau belum disetup
            if (!provinceName.value) {
                isManualMode.value = true;
            }
            apiError.value = 'Data wilayah API belum tersedia. Beralih ke input manual.';
        }
    } catch (err) {
        apiError.value = 'Gagal memuat wilayah dari API. Anda dapat menggunakan input manual.';
        if (!provinceName.value) {
            isManualMode.value = true;
        }
    } finally {
        isLoadingProvinces.value = false;
    }
};

// Fetch Daftar Kota berdasarkan Provinsi ID
const fetchCities = async (provId, isInit = false) => {
    if (!provId) {
        cities.value = [];
        return;
    }
    isLoadingCities.value = true;
    try {
        const res = await axios.get(route('admin.shipping.cities'), { params: { province_id: provId } });
        if (res.data?.status === 'success' && Array.isArray(res.data?.data)) {
            cities.value = res.data.data.map(c => ({
                value: c.id,
                label: c.name
            }));

            if (isInit && cityName.value) {
                const match = cities.value.find(c => c.label.toLowerCase() === cityName.value.toLowerCase());
                if (match) {
                    selectedCityId.value = match.value;
                    await fetchDistricts(match.value, true);
                }
            }
        }
    } catch (err) {
        console.error('Gagal fetch cities:', err);
    } finally {
        isLoadingCities.value = false;
    }
};

// Fetch Daftar Kecamatan berdasarkan Kota ID
const fetchDistricts = async (cityId, isInit = false) => {
    if (!cityId) {
        districts.value = [];
        return;
    }
    isLoadingDistricts.value = true;
    try {
        const res = await axios.get(route('admin.shipping.districts'), { params: { city_id: cityId } });
        if (res.data?.status === 'success' && Array.isArray(res.data?.data)) {
            districts.value = res.data.data.map(d => ({
                value: d.id,
                label: d.name
            }));

            if (isInit && districtName.value) {
                const match = districts.value.find(d => d.label.toLowerCase() === districtName.value.toLowerCase());
                if (match) {
                    selectedDistrictId.value = match.value;
                    await fetchSubdistricts(match.value, true);
                }
            }
        }
    } catch (err) {
        console.error('Gagal fetch districts:', err);
    } finally {
        isLoadingDistricts.value = false;
    }
};

// Fetch Daftar Kelurahan / Subdistrict berdasarkan Kecamatan ID
const fetchSubdistricts = async (distId, isInit = false) => {
    if (!distId) {
        subdistricts.value = [];
        return;
    }
    isLoadingSubdistricts.value = true;
    try {
        const res = await axios.get(route('admin.shipping.subdistricts'), { params: { district_id: distId } });
        if (res.data?.status === 'success' && Array.isArray(res.data?.data)) {
            subdistricts.value = res.data.data.map(s => ({
                value: s.id,
                label: s.name,
                postal_code: s.postal_code || ''
            }));

            if (isInit && subdistrictId.value) {
                const match = subdistricts.value.find(s => s.value == subdistrictId.value);
                if (match) {
                    selectedSubdistrictId.value = match.value;
                }
            }
        }
    } catch (err) {
        console.error('Gagal fetch subdistricts:', err);
    } finally {
        isLoadingSubdistricts.value = false;
    }
};

// Watchers saat pilihan user berubah
const onProvinceChange = (newVal) => {
    selectedCityId.value = null;
    selectedDistrictId.value = null;
    selectedSubdistrictId.value = null;
    cities.value = [];
    districts.value = [];
    subdistricts.value = [];

    const found = provinces.value.find(p => p.value === newVal);
    provinceName.value = found ? found.label : '';
    cityName.value = '';
    districtName.value = '';
    subdistrictId.value = null;

    if (newVal) {
        fetchCities(newVal);
    }
};

const onCityChange = (newVal) => {
    selectedDistrictId.value = null;
    selectedSubdistrictId.value = null;
    districts.value = [];
    subdistricts.value = [];

    const found = cities.value.find(c => c.value === newVal);
    cityName.value = found ? found.label : '';
    districtName.value = '';
    subdistrictId.value = null;

    if (newVal) {
        fetchDistricts(newVal);
    }
};

const onDistrictChange = (newVal) => {
    selectedSubdistrictId.value = null;
    subdistricts.value = [];

    const found = districts.value.find(d => d.value === newVal);
    districtName.value = found ? found.label : '';
    subdistrictId.value = null;

    if (newVal) {
        fetchSubdistricts(newVal);
    }
};

const onSubdistrictChange = (newVal) => {
    const found = subdistricts.value.find(s => s.value === newVal);
    if (found) {
        subdistrictId.value = found.value;
        if (found.postal_code && (!postalCode.value || postalCode.value.length < 5)) {
            postalCode.value = found.postal_code;
        }
    } else {
        subdistrictId.value = null;
    }
};

const toggleManualMode = () => {
    isManualMode.value = !isManualMode.value;
    if (!isManualMode.value && provinces.value.length === 0) {
        fetchProvinces();
    }
};

onMounted(() => {
    // Jika data awal sudah ada tapi subdistrictId kosong dan nama wilayah terisi manual, buka mode manual
    if (provinceName.value && !subdistrictId.value) {
        // Coba load provinces dulu untuk cek kecocokan
        fetchProvinces();
    } else {
        fetchProvinces();
    }
});
</script>

<template>
    <div class="space-y-4">
        <!-- Header & Switch Mode -->
        <div class="flex items-center justify-between pb-1 border-b border-gray-150 dark:border-gray-800">
            <div class="flex items-center gap-2">
                <MapPin :size="16" class="text-primary-600 dark:text-primary-400" />
                <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                    Wilayah & Lokasi Pengiriman
                </span>
                <span v-if="subdistrictId" class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                    ID: {{ subdistrictId }}
                </span>
            </div>

            <button 
                type="button" 
                @click="toggleManualMode" 
                class="inline-flex items-center gap-1.5 text-xs text-gray-500 hover:text-primary-600 dark:text-gray-400 dark:hover:text-primary-400 transition-colors cursor-pointer py-0.5 px-2 rounded-md hover:bg-gray-100 dark:hover:bg-gray-800"
            >
                <SlidersHorizontal :size="13" />
                <span>{{ isManualMode ? 'Gunakan Dropdown API' : 'Input Teks Manual' }}</span>
            </button>
        </div>

        <!-- Alert info jika API belum terhubung / manual mode -->
        <div v-if="apiError && !isManualMode" class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 flex items-center justify-between text-xs text-amber-800 dark:text-amber-300">
            <div class="flex items-center gap-2">
                <AlertCircle :size="14" class="shrink-0 text-amber-600" />
                <span>{{ apiError }}</span>
            </div>
            <button type="button" @click="fetchProvinces" class="underline font-medium hover:text-amber-900 ml-2 shrink-0">
                Coba Lagi
            </button>
        </div>

        <!-- MODE DROPDOWN API (KIRIMINAJA CASCADING) -->
        <div v-if="!isManualMode" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Provinsi -->
            <SelectInput 
                label="Provinsi" 
                :options="provinces"
                v-model="selectedProvinceId"
                :placeholder="isLoadingProvinces ? 'Memuat daftar provinsi...' : 'Pilih Provinsi...'"
                :disabled="disabled || isLoadingProvinces"
                :errorMessage="errors.province_name"
                @update:modelValue="onProvinceChange"
            />

            <!-- Kota / Kabupaten -->
            <SelectInput 
                label="Kota / Kabupaten" 
                :options="cities"
                v-model="selectedCityId"
                :placeholder="isLoadingCities ? 'Memuat daftar kota...' : (selectedProvinceId ? 'Pilih Kota / Kabupaten...' : 'Pilih provinsi terlebih dahulu')"
                :disabled="disabled || !selectedProvinceId || isLoadingCities"
                :errorMessage="errors.city_name"
                @update:modelValue="onCityChange"
            />

            <!-- Kecamatan -->
            <SelectInput 
                label="Kecamatan" 
                :options="districts"
                v-model="selectedDistrictId"
                :placeholder="isLoadingDistricts ? 'Memuat daftar kecamatan...' : (selectedCityId ? 'Pilih Kecamatan...' : 'Pilih kota terlebih dahulu')"
                :disabled="disabled || !selectedCityId || isLoadingDistricts"
                :errorMessage="errors.district_name"
                @update:modelValue="onDistrictChange"
            />

            <!-- Kelurahan / Desa (Subdistrict ID untuk KiriminAja) -->
            <SelectInput 
                label="Kelurahan / Desa (ID Wilayah Ekspedisi)" 
                :options="subdistricts"
                v-model="selectedSubdistrictId"
                :placeholder="isLoadingSubdistricts ? 'Memuat daftar kelurahan...' : (selectedDistrictId ? 'Pilih Kelurahan / Desa...' : 'Pilih kecamatan terlebih dahulu')"
                :disabled="disabled || !selectedDistrictId || isLoadingSubdistricts"
                :errorMessage="errors.subdistrict_id"
                helpText="ID wilayah ini digunakan untuk kalkulasi ongkir & penjemputan paket kurir."
                @update:modelValue="onSubdistrictChange"
            />

            <!-- Kode Pos -->
            <div class="md:col-span-2">
                <TextInput 
                    label="Kode Pos" 
                    v-model="postalCode" 
                    :leftIcon="Mail"
                    placeholder="Contoh: 60293" 
                    :errorMessage="errors.postal_code"
                    :disabled="disabled"
                />
            </div>
        </div>

        <!-- MODE INPUT TEKS MANUAL -->
        <div v-else class="space-y-4">
            <div class="p-3 rounded-lg bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 text-xs text-sky-800 dark:text-sky-300 flex items-start gap-2">
                <AlertCircle :size="15" class="shrink-0 text-sky-600 mt-0.5" />
                <span>
                    Anda sedang menggunakan <strong>Mode Input Manual</strong>. Anda dapat mengetik nama wilayah secara bebas. Jika ingin menggunakan cek ongkir otomatis KiriminAja di kemudian hari, pastikan ID Wilayah terhubung atau beralih ke Mode Dropdown API.
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <TextInput 
                    label="Provinsi" 
                    v-model="provinceName" 
                    :leftIcon="Compass"
                    placeholder="Contoh: Jawa Timur" 
                    :errorMessage="errors.province_name"
                    :disabled="disabled"
                />

                <TextInput 
                    label="Kota / Kabupaten" 
                    v-model="cityName" 
                    :leftIcon="Building"
                    placeholder="Contoh: Kota Surabaya" 
                    :errorMessage="errors.city_name"
                    :disabled="disabled"
                />

                <TextInput 
                    label="Kecamatan" 
                    v-model="districtName" 
                    :leftIcon="Navigation"
                    placeholder="Contoh: Wonokromo" 
                    :errorMessage="errors.district_name"
                    :disabled="disabled"
                />

                <TextInput 
                    label="Kode Pos" 
                    v-model="postalCode" 
                    :leftIcon="Mail"
                    placeholder="Contoh: 60241" 
                    :errorMessage="errors.postal_code"
                    :disabled="disabled"
                />

                <div class="md:col-span-2">
                    <TextInput 
                        label="Subdistrict ID (Opsional / Manual)" 
                        v-model="subdistrictId" 
                        type="number"
                        placeholder="ID kelurahan dari KiriminAja jika diketahui" 
                        :errorMessage="errors.subdistrict_id"
                        :disabled="disabled"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
