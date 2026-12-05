<script setup>
import { Head, usePage } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, computed } from 'vue';

const props = defineProps({
    status: {
        type: Number,
        default: 404
    }
});

const isDark = ref(false);
const canvasRef = ref(null);
let animationFrameId = null;

// Sinkronisasi tema awal
const initTheme = () => {
    const stored = localStorage.getItem('color-theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (stored === 'dark' || (!stored && prefersDark)) {
        isDark.value = true;
        document.documentElement.classList.add('dark');
    } else {
        isDark.value = false;
        document.documentElement.classList.remove('dark');
    }
};

const toggleTheme = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
        localStorage.setItem('color-theme', 'dark');
    } else {
        document.documentElement.classList.remove('dark');
        localStorage.setItem('color-theme', 'light');
    }
};

const goBack = () => {
    if (window.history.length > 1) {
        window.history.back();
    } else {
        window.location.href = route('client.dashboard');
    }
};

const reloadPage = () => {
    window.location.reload();
};

const title = computed(() => {
    return {
        401: 'Belum Terautentikasi',
        403: 'Akses Ditolak',
        404: 'Halaman Tidak Ditemukan',
        419: 'Sesi Kedaluwarsa',
        429: 'Terlalu Banyak Permintaan',
        500: 'Kesalahan Server',
        503: 'Pemeliharaan Sistem'
    }[props.status] || 'Terjadi Kesalahan';
});

const badge = computed(() => {
    return {
        401: 'Belum Login',
        403: 'Akses Ditolak',
        404: 'Portal Klien',
        419: 'Sesi Kedaluwarsa',
        429: 'Batas Tercapai',
        500: 'Internal Error',
        503: 'Maintenance'
    }[props.status] || 'Error';
});

const description = computed(() => {
    return {
        401: 'Anda belum terautentikasi atau sesi Anda tidak sah. Silakan masuk terlebih dahulu dengan akun portal klien untuk mengakses fitur ini.',
        403: 'Anda tidak memiliki izin akses untuk membuka modul atau dokumen ini. Silakan hubungi pengelola akun Anda jika memerlukan akses.',
        404: 'Halaman atau dokumen pesanan yang Anda cari di Portal Klien tidak ditemukan atau Anda belum memiliki izin akses.',
        419: 'Sesi login Anda telah berakhir atau token keamanan telah kedaluwarsa. Silakan lakukan login ulang untuk melanjutkan aktivitas Anda.',
        429: 'Anda telah mengirimkan terlalu banyak permintaan dalam waktu singkat (rate limit). Silakan tunggu sejenak sebelum mencoba kembali.',
        500: 'Terjadi kendala internal pada server sistem. Tim teknis kami telah menerima pemberitahuan otomatis untuk segera menindaklanjuti.',
        503: 'Portal Klien sedang menjalani pemeliharaan berkala untuk peningkatan performa. Layanan akan segera kembali aktif.'
    }[props.status] || 'Terjadi kesalahan sistem yang tidak diketahui.';
});

const pageUrl = computed(() => usePage().url);

// --- PIXELATED DESERT T-REX ENGINE ---
onMounted(() => {
    initTheme();

    const canvas = canvasRef.value;
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    let width = canvas.width = window.innerWidth;
    let height = canvas.height = window.innerHeight;

    const handleResize = () => {
        if (!canvas) return;
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
        initGround();
    };
    window.addEventListener('resize', handleResize);

    const P = 2; // Pixel Scale

    const getThemeColors = () => {
        const dark = document.documentElement.classList.contains('dark');
        return {
            sprite: dark ? 'rgba(148, 163, 184, 0.42)' : 'rgba(71, 85, 105, 0.45)',
            ground: dark ? 'rgba(71, 85, 105, 0.35)' : 'rgba(148, 163, 184, 0.65)',
            cloud: dark ? 'rgba(51, 65, 85, 0.28)' : 'rgba(203, 213, 225, 0.75)',
            star: dark ? 'rgba(148, 163, 184, 0.3)' : 'transparent'
        };
    };

    const DINO_BODY = [
        "           XXXXXXXX ",
        "          XXXX XXXXX",
        "          XXXXXXXXXX",
        "          XXXXXXXXXX",
        "          XXXXX     ",
        "          XXXXXXXX  ",
        "X        XXXXX      ",
        "XX      XXXXXXXX    ",
        "XXX    XXXXXXXXXX   ",
        "XXXX  XXXXXXXXXXXX  ",
        "XXXXXXXXXXXXXXXXXX  ",
        " XXXXXXXXXXXXXXXXX  ",
        "  XXXXXXXXXXXXXXXX  ",
        "   XXXXXXXXXXXXXX   ",
        "    XXXXXXXXXXXX    ",
        "     XXXXXXXXXX     ",
        "      XXXXXXXX      "
    ];

    const DINO_LEGS_1 = [
        "      XXXX  XXX     ",
        "      XXXX   XX     ",
        "      XX            "
    ];

    const DINO_LEGS_2 = [
        "      XXXX  XXXX    ",
        "       XX   XXXX    ",
        "             XX     "
    ];

    const DINO_LEGS_JUMP = [
        "      XXXX  XXXX    ",
        "      XX     XX     ",
        "                    "
    ];

    const CACTUS_SMALL = [
        "   XX   ",
        "   XX   ",
        " X XX   ",
        " X XX X ",
        " X XX X ",
        " XXXXXX ",
        "   XX   ",
        "   XX   ",
        "   XX   ",
        "   XX   ",
        "   XX   "
    ];

    const CACTUS_LARGE = [
        "   XX     XX   ",
        "   XX     XX   ",
        " X XX   X XX X ",
        " X XX X X XX X ",
        " XXXXXX XXXXXX ",
        "   XX     XX   ",
        "   XX     XX   ",
        "   XX     XX   ",
        "   XX     XX   "
    ];

    const CLOUD = [
        "       XXXXXX       ",
        "   XXXXXXXXXXXXXX   ",
        " XXXXXXXXXXXXXXXXXX ",
        "XXXXXXXXXXXXXXXXXXXX"
    ];

    function drawMatrix(matrix, x, y, color) {
        ctx.fillStyle = color;
        for (let r = 0; r < matrix.length; r++) {
            const row = matrix[r];
            for (let c = 0; c < row.length; c++) {
                if (row[c] === 'X') {
                    ctx.fillRect(Math.round(x + c * P), Math.round(y + r * P), P, P);
                }
            }
        }
    }

    const SPEED = 230;
    const GRAVITY = 950;
    const JUMP_VELOCITY = -420;

    let groundY = height - 55;
    const dinoHeight = 20 * P;

    const dino = {
        x: 60,
        y: groundY - dinoHeight,
        vy: 0,
        isGrounded: true,
        frame: 0,
        legTimer: 0,
        jump: function() {
            if (this.isGrounded) {
                this.vy = JUMP_VELOCITY;
                this.isGrounded = false;
            }
        },
        update: function(dt) {
            if (!this.isGrounded) {
                this.vy += GRAVITY * dt;
                this.y += this.vy * dt;

                if (this.y >= groundY - dinoHeight) {
                    this.y = groundY - dinoHeight;
                    this.vy = 0;
                    this.isGrounded = true;
                }
            }

            if (this.isGrounded) {
                this.legTimer += dt;
                if (this.legTimer >= 0.12) {
                    this.legTimer = 0;
                    this.frame = (this.frame + 1) % 2;
                }
            }
        },
        draw: function(color) {
            const drawX = Math.round(this.x);
            const drawY = Math.round(this.y);
            drawMatrix(DINO_BODY, drawX, drawY, color);
            const legsY = drawY + DINO_BODY.length * P;
            if (!this.isGrounded) {
                drawMatrix(DINO_LEGS_JUMP, drawX, legsY, color);
            } else if (this.frame === 0) {
                drawMatrix(DINO_LEGS_1, drawX, legsY, color);
            } else {
                drawMatrix(DINO_LEGS_2, drawX, legsY, color);
            }
        }
    };

    let groundDots = [];
    function initGround() {
        groundY = height - 55;
        groundDots = [];
        for (let x = 0; x < width + 100; x += 22) {
            if (Math.random() > 0.35) {
                groundDots.push({
                    x: x,
                    y: groundY + (Math.random() > 0.5 ? 4 : 8),
                    w: Math.random() > 0.5 ? 4 : 8
                });
            }
        }
    }
    initGround();

    let cacti = [
        { x: width + 300, matrix: CACTUS_SMALL },
        { x: width + 850, matrix: CACTUS_LARGE }
    ];

    let clouds = [
        { x: width * 0.15, y: height * 0.22, speed: 12 },
        { x: width * 0.55, y: height * 0.16, speed: 16 },
        { x: width * 0.85, y: height * 0.26, speed: 14 }
    ];

    const stars = Array.from({ length: 25 }, () => ({
        x: Math.random() * width,
        y: Math.random() * (height * 0.7),
        twinkle: Math.random() * 6
    }));

    const handleKeydown = (e) => {
        if (e.code === 'Space' || e.code === 'ArrowUp') {
            dino.jump();
        }
    };
    const handlePointerDown = (e) => {
        if (!e.target.closest('a, button, input')) {
            dino.jump();
        }
    };

    window.addEventListener('keydown', handleKeydown);
    window.addEventListener('pointerdown', handlePointerDown);

    let lastTime = performance.now();
    function loop(now) {
        const dt = Math.min((now - lastTime) / 1000, 0.05);
        lastTime = now;

        ctx.clearRect(0, 0, width, height);
        const colors = getThemeColors();

        if (colors.star !== 'transparent') {
            stars.forEach(s => {
                s.twinkle += dt * 1.8;
                const alpha = 0.15 + Math.sin(s.twinkle) * 0.12;
                ctx.fillStyle = `rgba(148, 163, 184, ${alpha})`;
                ctx.fillRect(Math.round(s.x), Math.round(s.y), P, P);
            });
        }

        clouds.forEach(c => {
            c.x -= c.speed * dt;
            if (c.x < -100) c.x = width + 60;
            drawMatrix(CLOUD, Math.round(c.x), Math.round(c.y), colors.cloud);
        });

        ctx.fillStyle = colors.ground;
        ctx.fillRect(0, groundY, width, 2);

        groundDots.forEach(d => {
            d.x -= SPEED * dt;
            if (d.x < -20) d.x = width + Math.random() * 40;
            ctx.fillRect(Math.round(d.x), Math.round(d.y), d.w, P);
        });

        cacti.forEach(c => {
            c.x -= SPEED * dt;
            const cactusH = c.matrix.length * P;
            drawMatrix(c.matrix, Math.round(c.x), groundY - cactusH, colors.sprite);

            const dist = c.x - dino.x;
            if (dist > 75 && dist < 105 && dino.isGrounded) {
                dino.jump();
            }
        });

        cacti = cacti.filter(c => c.x > -80);
        const rightmostCactus = cacti.reduce((max, c) => Math.max(max, c.x), 0);
        if (rightmostCactus < width - 400) {
            cacti.push({
                x: width + Math.random() * 300 + 200,
                matrix: Math.random() > 0.4 ? CACTUS_LARGE : CACTUS_SMALL
            });
        }

        dino.update(dt);
        dino.draw(colors.sprite);

        animationFrameId = requestAnimationFrame(loop);
    }

    animationFrameId = requestAnimationFrame(loop);

    onUnmounted(() => {
        if (animationFrameId) cancelAnimationFrame(animationFrameId);
        window.removeEventListener('resize', handleResize);
        window.removeEventListener('keydown', handleKeydown);
        window.removeEventListener('pointerdown', handlePointerDown);
    });
});
</script>

<template>
    <Head :title="`${title} - Trois Dinamika Sentosa`" />

    <div class="error-page-wrapper">
        <!-- Background Grid -->
        <div class="bg-grid"></div>

        <!-- Theme Toggle Button -->
        <button 
            type="button" 
            class="theme-toggle" 
            @click="toggleTheme" 
            :aria-label="isDark ? 'Ganti ke Mode Terang' : 'Ganti ke Mode Gelap'"
            title="Ganti Mode Tampilan (Light / Dark)"
        >
            <svg v-if="isDark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="4"/>
                <path d="M12 2v2"/>
                <path d="M12 20v2"/>
                <path d="m4.93 4.93 1.41 1.41"/>
                <path d="m17.66 17.66 1.41 1.41"/>
                <path d="M2 12h2"/>
                <path d="M20 12h2"/>
                <path d="m6.34 17.66-1.41 1.41"/>
                <path d="m19.07 4.93-1.41 1.41"/>
            </svg>
            <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
            </svg>
        </button>

        <!-- Canvas Animasi Pixelated Desert T-Rex -->
        <canvas ref="canvasRef" class="dino-canvas"></canvas>

        <!-- Error Card -->
        <div class="error-card">
            <!-- Brand Header -->
            <div class="brand-header">
                <img src="/images/TDS-Logo-White.svg" alt="TDS Logo" class="brand-logo" />
                <span class="brand-text">Trois Dinamika Sentosa</span>
            </div>

            <!-- Icon Box -->
            <div :class="['icon-box', `status-${status}`]">
                <!-- 401: Lock -->
                <svg v-if="status === 401" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="11" x="3" y="11" rx="2" ry="2"/>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                </svg>
                <!-- 403: Shield -->
                <svg v-else-if="status === 403" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>
                    <path d="M12 8v4"/>
                    <path d="M12 16h.01"/>
                </svg>
                <!-- 404: File Search -->
                <svg v-else-if="status === 404" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2v4a2 2 0 0 0 2 2h4"/>
                    <path d="M4 22h14a2 2 0 0 0 2-2V7.5L14.5 2H6a2 2 0 0 0-2 2v3"/>
                    <circle cx="8" cy="15" r="4"/>
                    <path d="m11 18 3 3"/>
                </svg>
                <!-- 419: Clock / History -->
                <svg v-else-if="status === 419" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <polyline points="12 6 12 12 16 14"/>
                </svg>
                <!-- 429: Hourglass -->
                <svg v-else-if="status === 429" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 22h14"/>
                    <path d="M5 2h14"/>
                    <path d="M17 22v-4.172a2 2 0 0 0-.586-1.414L12 12l-4.414 4.414A2 2 0 0 0 7 17.828V22"/>
                    <path d="M7 2v4.172a2 2 0 0 0 .586 1.414L12 12l4.414-4.414A2 2 0 0 0 17 6.172V2"/>
                </svg>
                <!-- 503: Wrench -->
                <svg v-else-if="status === 503" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                </svg>
                <!-- 500 / Default: Server -->
                <svg v-else xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 10H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 14H4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2h-2"/>
                    <path d="M6 6h.01"/>
                    <path d="M6 18h.01"/>
                    <path d="m14 10-4 4"/>
                    <path d="m10 10 4 4"/>
                </svg>
            </div>

            <!-- Code & Badge -->
            <div class="code-badge">Status {{ status }} &middot; {{ badge }}</div>

            <!-- Title & Message -->
            <h1 class="error-title">{{ title }}</h1>
            <p class="error-desc">{{ description }}</p>

            <!-- URL hint box -->
            <div v-if="pageUrl" class="url-hint-box">
                <span class="url-hint-label">URL yang dicoba:</span>
                <span class="url-hint-value">{{ pageUrl }}</span>
            </div>

            <!-- Progress bar khusus 503 -->
            <div v-if="status === 503" class="progress-track mb-6 w-full">
                <div class="progress-bar"></div>
            </div>

            <!-- Action Buttons -->
            <div class="btn-group">
                <button type="button" @click="goBack" class="btn btn-secondary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>
                    </svg>
                    <span>Kembali</span>
                </button>

                <!-- Tombol Dinamis Sesuai Kasus Status -->
                <a v-if="status === 419 || status === 401" :href="route('client.login')" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                        <polyline points="10 17 15 12 10 7"/>
                        <line x1="15" x2="3" y1="12" y2="12"/>
                    </svg>
                    <span>Masuk ke Akun</span>
                </a>

                <button v-else-if="status === 500 || status === 503 || status === 429" type="button" @click="reloadPage" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12a9 9 0 1 1-9-9c2.52 0 4.93 1 6.74 2.74L21 8"/>
                        <path d="M21 3v5h-5"/>
                    </svg>
                    <span>Muat Ulang Halaman</span>
                </button>

                <a v-else :href="route('client.dashboard')" class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>Portal Klien</span>
                </a>
            </div>

            <!-- Footer -->
            <div class="error-footer">
                Trois Dinamika Sentosa &middot; Hak Cipta &copy; {{ new Date().getFullYear() }}
            </div>
        </div>
    </div>
</template>

<style scoped>
.error-page-wrapper {
    position: relative;
    min-height: 100vh;
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    overflow: hidden;
    background-color: var(--bg-body, #f8fafc);
    color: var(--text-body, #0f172a);
    font-family: 'Figtree', sans-serif;
    transition: background-color 0.25s ease, color 0.25s ease;
}

:deep(.dark) .error-page-wrapper,
:global(html.dark) .error-page-wrapper {
    background-color: #030712;
    color: #f3f4f6;
}

/* Background Grid */
.bg-grid {
    position: fixed;
    inset: 0;
    background-image: 
        linear-gradient(rgba(0, 0, 0, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(0, 0, 0, 0.04) 1px, transparent 1px);
    background-size: 40px 40px;
    pointer-events: none;
    z-index: 0;
}

:global(html.dark) .bg-grid {
    background-image: 
        linear-gradient(rgba(255, 255, 255, 0.02) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.02) 1px, transparent 1px);
}

/* Canvas Dino */
.dino-canvas {
    position: fixed;
    inset: 0;
    width: 100%;
    height: 100%;
    z-index: 1;
    pointer-events: none;
    image-rendering: pixelated;
}

/* Theme Toggle */
.theme-toggle {
    position: fixed;
    top: 1.25rem;
    right: 1.25rem;
    z-index: 50;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.625rem;
    background-color: rgba(255, 255, 255, 0.9);
    border: 1px solid #cbd5e1;
    color: #475569;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    backdrop-filter: blur(8px);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

:global(html.dark) .theme-toggle {
    background-color: rgba(15, 23, 42, 0.85);
    border-color: #334155;
    color: #94a3b8;
}

.theme-toggle:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
}

.theme-toggle svg {
    width: 1.125rem;
    height: 1.125rem;
    stroke-width: 2;
}

/* Error Card */
.error-card {
    position: relative;
    z-index: 10;
    width: 100%;
    max-width: 28rem;
    background-color: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(12px);
    border: 1px solid #e2e8f0;
    border-radius: 1rem;
    padding: 2.25rem 2rem;
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    transition: background-color 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
}

:global(html.dark) .error-card {
    background-color: rgba(15, 23, 42, 0.92);
    border-color: #1e293b;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(255, 255, 255, 0.04) inset;
}

/* Brand Header */
.brand-header {
    display: flex;
    align-items: center;
    gap: 0.625rem;
    margin-bottom: 2rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid #e2e8f0;
    width: 100%;
    justify-content: center;
}

:global(html.dark) .brand-header {
    border-color: #1e293b;
}

.brand-logo {
    width: 1.75rem;
    height: 1.75rem;
    object-fit: contain;
    filter: invert(0.85) brightness(0.15);
}

:global(html.dark) .brand-logo {
    filter: none;
}

.brand-text {
    font-size: 0.8125rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #0f172a;
}

:global(html.dark) .brand-text {
    color: #e2e8f0;
}

/* Icon Box */
.icon-box {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 3.5rem;
    height: 3.5rem;
    border-radius: 0.75rem;
    margin-bottom: 1.25rem;
    border: 1px solid transparent;
}

.icon-box svg {
    width: 1.75rem;
    height: 1.75rem;
    stroke-width: 2;
}

/* Status Colors - Light */
.status-401, .status-403 { background: #fef3c7; color: #d97706; border-color: #fde68a; }
.status-404 { background: #eff6ff; color: #2563eb; border-color: #bfdbfe; }
.status-419 { background: #f0f9ff; color: #0284c7; border-color: #bae6fd; }
.status-429 { background: #fff7ed; color: #ea580c; border-color: #fed7aa; }
.status-500 { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
.status-503 { background: #faf5ff; color: #9333ea; border-color: #e9d5ff; }

/* Status Colors - Dark */
:global(html.dark) .status-401, :global(html.dark) .status-403 { background: rgba(245, 158, 11, 0.1); color: #fbbf24; border-color: rgba(245, 158, 11, 0.25); }
:global(html.dark) .status-404 { background: rgba(59, 130, 246, 0.1); color: #60a5fa; border-color: rgba(59, 130, 246, 0.25); }
:global(html.dark) .status-419 { background: rgba(14, 165, 233, 0.1); color: #38bdf8; border-color: rgba(14, 165, 233, 0.25); }
:global(html.dark) .status-429 { background: rgba(249, 115, 22, 0.1); color: #fb923c; border-color: rgba(249, 115, 22, 0.25); }
:global(html.dark) .status-500 { background: rgba(239, 68, 68, 0.1); color: #f87171; border-color: rgba(239, 68, 68, 0.25); }
:global(html.dark) .status-503 { background: rgba(168, 85, 247, 0.1); color: #c084fc; border-color: rgba(168, 85, 247, 0.25); }

/* Typography */
.code-badge {
    font-size: 0.75rem;
    font-weight: 600;
    font-family: ui-monospace, monospace;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: #64748b;
    margin-bottom: 0.5rem;
}

.error-title {
    font-size: 1.25rem;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 0.5rem;
    line-height: 1.4;
}

:global(html.dark) .error-title {
    color: #ffffff;
}

.error-desc {
    font-size: 0.875rem;
    color: #475569;
    line-height: 1.6;
    margin-bottom: 1.25rem;
    max-width: 22rem;
}

:global(html.dark) .error-desc {
    color: #94a3b8;
}

/* URL Hint Box */
.url-hint-box {
    width: 100%;
    background-color: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 0.5rem;
    padding: 0.625rem 0.875rem;
    margin-bottom: 1.5rem;
    text-align: left;
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

:global(html.dark) .url-hint-box {
    background-color: rgba(2, 6, 23, 0.6);
    border-color: #1e293b;
}

.url-hint-label {
    font-size: 0.6875rem;
    color: #64748b;
    font-family: ui-monospace, monospace;
}

.url-hint-value {
    font-size: 0.8125rem;
    color: #334155;
    font-family: ui-monospace, monospace;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

:global(html.dark) .url-hint-value {
    color: #cbd5e1;
}

/* Progress bar */
.progress-track {
    width: 100%;
    height: 4px;
    background: #e2e8f0;
    border-radius: 9999px;
    overflow: hidden;
}

:global(html.dark) .progress-track {
    background: #1e293b;
}

.progress-bar {
    height: 100%;
    background: #9333ea;
    border-radius: 9999px;
    width: 50%;
    animation: progressPulse 2.2s ease-in-out infinite;
}

@keyframes progressPulse {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(200%); }
}

/* Buttons */
.btn-group {
    display: flex;
    gap: 0.625rem;
    width: 100%;
    justify-content: center;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    padding: 0.625rem 1.125rem;
    font-size: 0.875rem;
    font-weight: 600;
    border-radius: 0.5rem;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
    border: 1px solid transparent;
}

.btn svg {
    width: 1rem;
    height: 1rem;
    flex-shrink: 0;
}

.btn-secondary {
    background-color: #f1f5f9;
    color: #334155;
    border-color: #cbd5e1;
}

:global(html.dark) .btn-secondary {
    background-color: #1e293b;
    color: #cbd5e1;
    border-color: #334155;
}

.btn-secondary:hover {
    background-color: #e2e8f0;
    color: #0f172a;
    transform: translateY(-1px);
}

:global(html.dark) .btn-secondary:hover {
    background-color: #334155;
    color: #ffffff;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1d4ed8);
    color: #ffffff;
    box-shadow: 0 2px 4px rgba(37, 99, 235, 0.2);
}

.btn-primary:hover {
    background: linear-gradient(135deg, #1d4ed8, #1e40af);
    transform: translateY(-1px);
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.35);
}

/* Footer */
.error-footer {
    margin-top: 2rem;
    font-size: 0.75rem;
    color: #64748b;
    border-top: 1px solid #e2e8f0;
    padding-top: 1.25rem;
    width: 100%;
}

:global(html.dark) .error-footer {
    border-color: #1e293b;
}

@media (max-width: 480px) {
    .btn-group {
        flex-direction: column;
    }
    .btn {
        width: 100%;
    }
}
</style>
