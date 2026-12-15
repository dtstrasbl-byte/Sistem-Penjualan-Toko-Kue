/**
 * Idew Bakery - Interactive Scroll-Driven Hero Animation
 * Smooth 60 FPS Scrollytelling Canvas with Lerp Interpolation & Progressive Preloading
 */
(function () {
    const TOTAL_FRAMES = 300;
    const FRAME_URL = (i) => `animasi/ezgif-frame-${String(i).padStart(3, '0')}.jpg`;

    const container = document.getElementById('hero-scroll-container');
    const canvas = document.getElementById('hero-canvas');
    if (!container || !canvas) return;

    const ctx = canvas.getContext('2d', { alpha: false });
    const stage1 = document.getElementById('hero-stage-1');
    const stage2 = document.getElementById('hero-stage-2');
    const stage3 = document.getElementById('hero-stage-3');
    const progressBar = document.getElementById('hero-load-progress');
    const progressFill = document.getElementById('hero-progress-fill');
    const skipBtn = document.getElementById('hero-skip-btn');
    const targetSection = document.getElementById('produk-terlaris');

    // Frames storage and loaded tracking
    const images = new Array(TOTAL_FRAMES + 1);
    let loadedCount = 0;
    let lastDrawnFrame = -1;

    let targetProgress = 0;
    let currentProgress = 0;
    let isTicking = false;

    // Helper: Draw image with object-fit: cover behavior
    function drawImageCover(img) {
        if (!img || !img.complete || img.naturalWidth === 0) return;

        const cw = canvas.width;
        const ch = canvas.height;
        const iw = img.naturalWidth;
        const ih = img.naturalHeight;

        const hRatio = cw / iw;
        const vRatio = ch / ih;
        const ratio = Math.max(hRatio, vRatio);

        const nw = iw * ratio;
        const nh = ih * ratio;
        const nx = (cw - nw) / 2;
        const ny = (ch - nh) / 2;

        ctx.drawImage(img, 0, 0, iw, ih, nx, ny, nw, nh);
    }

    // Resize canvas respecting devicePixelRatio for high-DPI crispness
    function resizeCanvas() {
        const dpr = Math.min(window.devicePixelRatio || 1, 2);
        const w = window.innerWidth;
        const h = window.innerHeight;

        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);

        canvas.style.width = w + 'px';
        canvas.style.height = h + 'px';

        // Redraw current frame
        renderFrame(Math.min(TOTAL_FRAMES, Math.max(1, Math.round(currentProgress * (TOTAL_FRAMES - 1)) + 1)), true);
    }

    // Render specified frame, or fallback to the nearest available loaded frame
    function renderFrame(frameIdx, force = false) {
        if (!force && frameIdx === lastDrawnFrame) return;

        let img = images[frameIdx];

        // If target frame is not ready yet, find nearest loaded frame
        if (!img || !img.complete || img.naturalWidth === 0) {
            let nearest = null;
            let minDiff = Infinity;
            for (let i = 1; i <= TOTAL_FRAMES; i++) {
                if (images[i] && images[i].complete && images[i].naturalWidth > 0) {
                    const diff = Math.abs(i - frameIdx);
                    if (diff < minDiff) {
                        minDiff = diff;
                        nearest = images[i];
                    }
                }
            }
            img = nearest;
        }

        if (img && img.complete && img.naturalWidth > 0) {
            drawImageCover(img);
            lastDrawnFrame = frameIdx;
        }
    }

    // Preload an individual frame
    function loadFrame(idx, onComplete) {
        if (images[idx]) return;
        const img = new Image();
        img.onload = () => {
            images[idx] = img;
            loadedCount++;
            if (progressBar && progressFill) {
                const percent = Math.round((loadedCount / TOTAL_FRAMES) * 100);
                progressFill.style.width = percent + '%';
                if (loadedCount >= TOTAL_FRAMES) {
                    setTimeout(() => {
                        progressBar.style.opacity = '0';
                        setTimeout(() => progressBar.style.display = 'none', 400);
                    }, 500);
                }
            }
            if (onComplete) onComplete(img);
        };
        img.onerror = () => {
            // In case of network glitch, retry once
            images[idx] = null;
        };
        img.src = FRAME_URL(idx);
    }

    // Progressive loading pipeline:
    // 1. Instant: Load Frame 1 and draw immediately.
    // 2. Fast pass: Load every 5th frame so rapid scrolls have smooth keyframes ready.
    // 3. Complete pass: Load all remaining frames in batches.
    function startProgressiveLoading() {
        // Step 1: Frame 1 immediately
        loadFrame(1, (firstImg) => {
            drawImageCover(firstImg);
            lastDrawnFrame = 1;

            // Step 2: Keyframes (every 5th frame)
            const keyframes = [];
            for (let i = 5; i <= TOTAL_FRAMES; i += 5) {
                keyframes.push(i);
            }

            let keyIdx = 0;
            function loadNextKeyframeBatch() {
                const batch = keyframes.slice(keyIdx, keyIdx + 10);
                keyIdx += 10;
                batch.forEach(idx => loadFrame(idx));
                if (keyIdx < keyframes.length) {
                    setTimeout(loadNextKeyframeBatch, 30);
                } else {
                    // Step 3: Load all remaining frames
                    loadRemainingFrames();
                }
            }
            loadNextKeyframeBatch();
        });
    }

    function loadRemainingFrames() {
        const remaining = [];
        for (let i = 2; i <= TOTAL_FRAMES; i++) {
            if (!images[i]) remaining.push(i);
        }

        let remIdx = 0;
        function loadNextBatch() {
            const batch = remaining.slice(remIdx, remIdx + 8);
            remIdx += 8;
            batch.forEach(idx => loadFrame(idx));
            if (remIdx < remaining.length) {
                setTimeout(loadNextBatch, 35);
            }
        }
        loadNextBatch();
    }

    // Calculate scroll progress (0.0 to 1.0)
    function updateScrollProgress() {
        const rect = container.getBoundingClientRect();
        const scrollableDist = container.offsetHeight - window.innerHeight;
        if (scrollableDist <= 0) return;

        const rawProgress = -rect.top / scrollableDist;
        targetProgress = Math.min(Math.max(rawProgress, 0), 1);
    }

    // Update overlay stage opacities and transforms based on progress
    function updateOverlays(p) {
        // Stage 1: Initial welcome & search (0% -> 22%)
        if (stage1) {
            let opacity = 1;
            let translateY = 0;
            if (p > 0.05) {
                const f = (p - 0.05) / 0.17; // 0 to 1
                opacity = Math.max(0, 1 - f);
                translateY = -f * 35;
            }
            stage1.style.opacity = opacity.toFixed(3);
            stage1.style.transform = `translateY(${translateY.toFixed(1)}px)`;
            stage1.style.pointerEvents = opacity < 0.1 ? 'none' : 'auto';
        }

        // Stage 2: Store entering & fresh highlights (26% -> 66%)
        if (stage2) {
            let opacity = 0;
            let translateY = 20;
            if (p >= 0.25 && p <= 0.65) {
                if (p < 0.38) {
                    const f = (p - 0.25) / 0.13;
                    opacity = f;
                    translateY = (1 - f) * 20;
                } else if (p > 0.52) {
                    const f = (p - 0.52) / 0.13;
                    opacity = Math.max(0, 1 - f);
                    translateY = -f * 20;
                } else {
                    opacity = 1;
                    translateY = 0;
                }
            }
            stage2.style.opacity = opacity.toFixed(3);
            stage2.style.transform = `translateY(${translateY.toFixed(1)}px)`;
            stage2.style.pointerEvents = opacity < 0.1 ? 'none' : 'auto';
        }

        // Stage 3: Inside storefront counter & explore prompt (70% -> 100%)
        if (stage3) {
            let opacity = 0;
            let translateY = 20;
            if (p >= 0.70) {
                const f = Math.min(1, (p - 0.70) / 0.18);
                opacity = f;
                translateY = (1 - f) * 20;
            }
            stage3.style.opacity = opacity.toFixed(3);
            stage3.style.transform = `translateY(${translateY.toFixed(1)}px)`;
            stage3.style.pointerEvents = opacity < 0.1 ? 'none' : 'auto';
        }
    }

    // Main animation loop: Lerp smoothing (currentProgress -> targetProgress)
    function loop() {
        const diff = targetProgress - currentProgress;
        if (Math.abs(diff) > 0.0004) {
            currentProgress += diff * 0.14;
        } else {
            currentProgress = targetProgress;
        }

        // Map progress to frame number (1 to 300)
        const frameIdx = Math.min(TOTAL_FRAMES, Math.max(1, Math.round(currentProgress * (TOTAL_FRAMES - 1)) + 1));
        renderFrame(frameIdx);
        updateOverlays(currentProgress);

        requestAnimationFrame(loop);
    }

    // Scroll listener with requestAnimationFrame throttle
    window.addEventListener('scroll', () => {
        if (!isTicking) {
            window.requestAnimationFrame(() => {
                updateScrollProgress();
                isTicking = false;
            });
            isTicking = true;
        }
    }, { passive: true });

    window.addEventListener('resize', () => {
        resizeCanvas();
        updateScrollProgress();
    });

    // Skip button click handler
    if (skipBtn && targetSection) {
        skipBtn.addEventListener('click', (e) => {
            e.preventDefault();
            targetSection.scrollIntoView({ behavior: 'smooth' });
        });
    }

    // Auto-scroll to results if user submitted a search or filtered by category
    const urlParams = new URLSearchParams(window.location.search);
    if ((urlParams.has('cari') && urlParams.get('cari').trim() !== '') || urlParams.has('kategori')) {
        setTimeout(() => {
            if (targetSection) {
                targetSection.scrollIntoView({ behavior: 'smooth' });
            }
        }, 300);
    }

    // Initialize
    resizeCanvas();
    updateScrollProgress();
    currentProgress = targetProgress;
    updateOverlays(currentProgress);
    startProgressiveLoading();
    requestAnimationFrame(loop);
})();
