<script setup>
import { ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { 
    PenTool, 
    RotateCcw, 
    Check, 
    X, 
    Palette, 
    Minus,
    AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Goreskan Tanda Tangan Manual',
    },
    subtitle: {
        type: String,
        default: 'Gunakan mouse, stylus, atau layar sentuh untuk membubuhkan tanda tangan secara langsung.',
    },
    initialColor: {
        type: String,
        default: '#0f172a', // Hitam Slate
    }
});

const emit = defineEmits(['close', 'save']);

const canvasRef = ref(null);
const containerRef = ref(null);

const isDrawing = ref(false);
const hasDrawn = ref(false);
const currentColor = ref(props.initialColor);
const currentWidth = ref(3);

let ctx = null;
let lastX = 0;
let lastY = 0;

// Color presets
const colorPresets = [
    { label: 'Hitam', value: '#0f172a', bg: 'bg-slate-900' },
    { label: 'Biru Resmi', value: '#1e3a8a', bg: 'bg-blue-900' },
    { label: 'Biru Pulpen', value: '#2563eb', bg: 'bg-blue-600' },
];

// Stroke width presets
const strokePresets = [
    { label: 'Tipis', value: 2 },
    { label: 'Standar', value: 3 },
    { label: 'Tebal', value: 4.5 },
];

const initCanvas = () => {
    const canvas = canvasRef.value;
    const container = containerRef.value;
    if (!canvas || !container) return;

    const rect = container.getBoundingClientRect();
    const dpr = window.devicePixelRatio || 1;

    // Set display size
    const displayWidth = Math.floor(rect.width) || 540;
    const displayHeight = 220;

    canvas.style.width = `${displayWidth}px`;
    canvas.style.height = `${displayHeight}px`;

    // Set actual resolution
    canvas.width = displayWidth * dpr;
    canvas.height = displayHeight * dpr;

    ctx = canvas.getContext('2d');
    ctx.scale(dpr, dpr);
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = currentColor.value;
    ctx.lineWidth = currentWidth.value;

    hasDrawn.value = false;
};

const getCanvasCoordinates = (event) => {
    const canvas = canvasRef.value;
    if (!canvas) return { x: 0, y: 0 };
    const rect = canvas.getBoundingClientRect();
    return {
        x: event.clientX - rect.left,
        y: event.clientY - rect.top,
    };
};

const startDrawing = (event) => {
    event.preventDefault();
    isDrawing.value = true;
    const { x, y } = getCanvasCoordinates(event);
    lastX = x;
    lastY = y;

    if (canvasRef.value && event.pointerId !== undefined) {
        try {
            canvasRef.value.setPointerCapture(event.pointerId);
        } catch (e) {
            // Fallback gracefully
        }
    }

    // Draw single dot in case of a single tap/click
    if (ctx) {
        ctx.beginPath();
        ctx.arc(x, y, currentWidth.value / 2, 0, Math.PI * 2);
        ctx.fillStyle = currentColor.value;
        ctx.fill();
        ctx.beginPath();
        ctx.moveTo(x, y);
    }
};

const draw = (event) => {
    if (!isDrawing.value || !ctx) return;
    event.preventDefault();

    const { x, y } = getCanvasCoordinates(event);

    ctx.strokeStyle = currentColor.value;
    ctx.lineWidth = currentWidth.value;
    ctx.beginPath();
    ctx.moveTo(lastX, lastY);
    ctx.lineTo(x, y);
    ctx.stroke();

    lastX = x;
    lastY = y;
    hasDrawn.value = true;
};

const stopDrawing = (event) => {
    if (!isDrawing.value) return;
    isDrawing.value = false;
    if (ctx) ctx.closePath();

    if (canvasRef.value && event && event.pointerId !== undefined) {
        try {
            canvasRef.value.releasePointerCapture(event.pointerId);
        } catch (e) {
            // Fallback gracefully
        }
    }
};

const clearCanvas = () => {
    const canvas = canvasRef.value;
    if (!canvas || !ctx) return;
    const dpr = window.devicePixelRatio || 1;
    ctx.clearRect(0, 0, canvas.width / dpr, canvas.height / dpr);
    hasDrawn.value = false;
};

const setColor = (color) => {
    currentColor.value = color;
    if (ctx) ctx.strokeStyle = color;
};

const setStrokeWidth = (w) => {
    currentWidth.value = w;
    if (ctx) ctx.lineWidth = w;
};

const handleSave = () => {
    const canvas = canvasRef.value;
    if (!canvas || !hasDrawn.value) return;

    canvas.toBlob((blob) => {
        if (!blob) return;
        const dataUrl = canvas.toDataURL('image/png');
        emit('save', { blob, dataUrl });
        emit('close');
    }, 'image/png');
};

const handleClose = () => {
    emit('close');
};

// Re-init canvas on modal open or window resize
watch(() => props.show, (newVal) => {
    if (newVal) {
        nextTick(() => {
            setTimeout(() => {
                initCanvas();
            }, 100);
        });
    }
});

const onResize = () => {
    if (props.show) {
        // Only re-init if not drawn yet to prevent accidental clearing
        if (!hasDrawn.value) {
            initCanvas();
        }
    }
};

onMounted(() => {
    window.addEventListener('resize', onResize);
});

onBeforeUnmount(() => {
    window.removeEventListener('resize', onResize);
});
</script>

<template>
    <BottomSheet 
        :show="show" 
        :header="title" 
        maxWidth="34rem" 
        @close="handleClose"
    >
        <div class="space-y-4">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                {{ subtitle }}
            </p>

            <!-- TOOLBAR KONTROL PEN & WARNA -->
            <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 bg-slate-50 dark:bg-slate-900/60 rounded-xl border border-slate-200 dark:border-slate-800">
                <!-- Pilihan Warna Tinta -->
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mr-1">Tinta:</span>
                    <button
                        v-for="color in colorPresets"
                        :key="color.value"
                        type="button"
                        @click="setColor(color.value)"
                        :title="color.label"
                        class="w-6 h-6 rounded-full border-2 transition-all flex items-center justify-center shrink-0"
                        :class="[
                            color.bg,
                            currentColor === color.value 
                                ? 'border-sky-500 scale-110 shadow-sm ring-2 ring-sky-300 dark:ring-sky-700' 
                                : 'border-white dark:border-slate-700 opacity-75 hover:opacity-100'
                        ]"
                    >
                        <Check v-if="currentColor === color.value" :size="12" class="text-white drop-shadow-xs" />
                    </button>
                </div>

                <!-- Pilihan Ketebalan Garis -->
                <div class="flex items-center gap-1">
                    <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 mr-1">Garis:</span>
                    <button
                        v-for="w in strokePresets"
                        :key="w.value"
                        type="button"
                        @click="setStrokeWidth(w.value)"
                        class="px-2 py-1 text-[11px] font-medium rounded-md transition-colors"
                        :class="currentWidth === w.value 
                            ? 'bg-sky-500 text-white font-bold' 
                            : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:bg-slate-100'"
                    >
                        {{ w.label }}
                    </button>
                </div>

                <!-- Tombol Bersihkan -->
                <button
                    type="button"
                    @click="clearCanvas"
                    class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:text-rose-700 bg-white dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 rounded-md transition-colors"
                    title="Hapus goresan dan mulai ulang"
                >
                    <RotateCcw :size="12" />
                    Bersihkan
                </button>
            </div>

            <!-- AREA CANVAS GOESAN TANDA TANGAN -->
            <div 
                ref="containerRef"
                class="relative w-full rounded-xl border-2 border-dashed border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 overflow-hidden shadow-inner select-none cursor-crosshair"
                style="touch-action: none; min-height: 220px;"
            >
                <!-- Watermark / Garis Panduan Dasar (Hanya visual latar, tidak terekspor ke PNG) -->
                <div class="absolute inset-0 pointer-events-none flex flex-col justify-end p-6 select-none opacity-40">
                    <div class="border-b border-dashed border-slate-400 dark:border-slate-600 flex items-center justify-between pb-1">
                        <span class="text-xs font-mono font-bold text-slate-400 dark:text-slate-500">x _________________________</span>
                        <span class="text-[10px] uppercase tracking-wider text-slate-400 dark:text-slate-500 font-medium">Garis Dasar Tanda Tangan</span>
                    </div>
                </div>

                <!-- Canvas HTML5 Elemen -->
                <canvas
                    ref="canvasRef"
                    class="block relative z-10 w-full"
                    style="touch-action: none;"
                    @pointerdown="startDrawing"
                    @pointermove="draw"
                    @pointerup="stopDrawing"
                    @pointercancel="stopDrawing"
                    @pointerleave="stopDrawing"
                ></canvas>
            </div>

            <!-- Petunjuk Penggunaan -->
            <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 px-1">
                <span class="flex items-center gap-1">
                    <PenTool :size="12" /> Goreskan tanda tangan di atas garis panduan
                </span>
                <span v-if="hasDrawn" class="text-emerald-600 dark:text-emerald-400 font-medium">
                    ✓ Tanda tangan tergores
                </span>
                <span v-else class="italic text-slate-400">
                    Canvas masih kosong
                </span>
            </div>
        </div>

        <template #footer>
            <div class="flex items-center justify-end gap-2 pt-2">
                <SecondaryButton 
                    label="Batal" 
                    @click="handleClose" 
                    class="!text-xs" 
                />
                <PrimaryButton 
                    label="Simpan & Gunakan TTD" 
                    :icon="Check" 
                    :disabled="!hasDrawn" 
                    @click="handleSave" 
                    class="!text-xs" 
                />
            </div>
        </template>
    </BottomSheet>
</template>
