/**
 * Pip — QuestBoard's 60 FPS Draggable Interactive Companion (GitHub Pages edition)
 * Driven by requestAnimationFrame with spring-damper drag tilt, inertia,
 * ambient & burst particle canvas, automatic viewport clamping, and live stats hook.
 */
(function () {
    function initQuestCompanion() {
        const root = document.getElementById('qb-companion-root');
        if (!root || root.dataset.initialized === 'true') return;
        root.dataset.initialized = 'true';

        const actor = root.querySelector('[data-pip-actor]');
        const spriteWrap = root.querySelector('[data-pip-sprite-wrap]');
        const idleImg = root.querySelector('[data-pip-idle]');
        const cheerImg = root.querySelector('[data-pip-cheer]');
        const auraEl = root.querySelector('[data-pip-aura]');
        const canvas = root.querySelector('[data-pip-canvas]');
        const popover = root.querySelector('[data-pip-popover]');
        const speechEl = root.querySelector('[data-pip-speech]');
        const toastBubble = root.querySelector('[data-pip-toast]');
        const toastText = root.querySelector('[data-pip-toast-text]');
        const minBadge = root.querySelector('[data-pip-minimized]');
        const statLevelEl = root.querySelector('[data-pip-stat-level]');
        const statStreakEl = root.querySelector('[data-pip-stat-streak]');
        const statOpenEl = root.querySelector('[data-pip-stat-open]');

        if (!actor || !spriteWrap || !canvas) return;

        const ctx = canvas.getContext('2d');
        const DPR = Math.min(window.devicePixelRatio || 1, 2);
        const CANVAS_SIZE = 180;
        canvas.width = CANVAS_SIZE * DPR;
        canvas.height = CANVAS_SIZE * DPR;
        ctx.scale(DPR, DPR);

        const PIP_SIZE = 96;
        const MARGIN = 14;
        const STORAGE_KEY = 'questboard.pages.pip.state.v1';

        const tips = [
            'Welcome to QuestBoard Live Demo! Complete any task to earn XP, progress quests, and watch your ledger update.',
            'Drag me anywhere on screen — I glide at 60 FPS with spring physics and remember my perch!',
            'Try reopening a completed task and completing it again: the immutable XP ledger prevents duplicate XP!',
            'Switch Tasks to Kanban Board View to visually move quests from Pending to In Progress to Completed.',
            'High (+35 XP) and Urgent (+50 XP) tasks advance the Weekly Vanguard quest and Priority Crusher badge!',
            'Level thresholds follow XP(L) = 100 × (L − 1)²: Level 2 at 100 XP, Level 3 at 400 XP, Level 4 at 900 XP.',
        ];
        let tipIndex = 0;

        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null');
        } catch {
            saved = null;
        }

        const clampPos = (nx, ny) => {
            const maxX = Math.max(MARGIN, window.innerWidth - PIP_SIZE - MARGIN);
            const maxY = Math.max(MARGIN, window.innerHeight - PIP_SIZE - MARGIN);
            return {
                x: Math.min(maxX, Math.max(MARGIN, nx)),
                y: Math.min(maxY, Math.max(MARGIN, ny)),
            };
        };

        const defaultPos = () => clampPos(window.innerWidth - PIP_SIZE - 24, window.innerHeight - PIP_SIZE - 24);

        let pos = defaultPos();
        let isMinimized = false;

        if (saved && typeof saved.rx === 'number' && typeof saved.ry === 'number') {
            pos = clampPos(saved.rx * window.innerWidth, saved.ry * window.innerHeight);
            isMinimized = Boolean(saved.minimized);
        }

        const saveState = () => {
            try {
                localStorage.setItem(STORAGE_KEY, JSON.stringify({
                    rx: pos.x / Math.max(1, window.innerWidth),
                    ry: pos.y / Math.max(1, window.innerHeight),
                    minimized: isMinimized,
                }));
            } catch {
                // ignore
            }
        };

        let vx = 0;
        let vy = 0;
        let tilt = 0;
        let targetTilt = 0;
        let scaleX = 1;
        let scaleY = 1;
        let hopY = 0;
        let hopTimer = 0;
        let cheerTimer = 0;
        let isDragging = false;
        let dragMoved = false;
        let pointerId = null;
        let grabOffsetX = 0;
        let grabOffsetY = 0;
        let dragStartX = 0;
        let dragStartY = 0;
        let lastClientX = 0;
        let lastClientY = 0;
        let isHovering = false;
        let popoverOpen = false;
        let toastTimer = null;

        const particles = [];
        const spawnSparkle = (cx, cy, burst = false) => {
            const angle = burst ? Math.random() * Math.PI * 2 : -Math.PI / 2 + (Math.random() - 0.5) * 1.4;
            const speed = burst ? 45 + Math.random() * 110 : 12 + Math.random() * 22;
            const colors = ['#14b8a6', '#38bdf8', '#fbbf24', '#93c5fd', '#5eead4'];
            particles.push({
                x: cx + (Math.random() - 0.5) * (burst ? 18 : 42),
                y: cy + (Math.random() - 0.5) * (burst ? 18 : 26),
                vx: Math.cos(angle) * speed,
                vy: Math.sin(angle) * speed - (burst ? 25 : 8),
                life: 0,
                maxLife: burst ? 0.55 + Math.random() * 0.45 : 0.9 + Math.random() * 0.7,
                size: burst ? 2.8 + Math.random() * 3.4 : 1.6 + Math.random() * 2.2,
                color: colors[Math.floor(Math.random() * colors.length)],
                star: burst || Math.random() > 0.55,
                rot: Math.random() * Math.PI,
                vrot: (Math.random() - 0.5) * 6,
            });
            if (particles.length > 64) {
                particles.shift();
            }
        };

        const drawStar = (x, y, r, rot) => {
            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(rot);
            ctx.beginPath();
            for (let i = 0; i < 4; i++) {
                const a = (i * Math.PI) / 2;
                const aMid = a + Math.PI / 4;
                ctx.lineTo(Math.cos(a) * r, Math.sin(a) * r);
                ctx.lineTo(Math.cos(aMid) * (r * 0.32), Math.sin(aMid) * (r * 0.32));
            }
            ctx.closePath();
            ctx.fill();
            ctx.restore();
        };

        const showToast = (msg, duration = 4200) => {
            if (!toastBubble || !toastText || isMinimized) return;
            toastText.textContent = msg;
            const alignRight = pos.x + PIP_SIZE / 2 > window.innerWidth * 0.5;
            toastBubble.style.right = alignRight ? '0px' : 'auto';
            toastBubble.style.left = alignRight ? 'auto' : '0px';
            toastBubble.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-1');
            toastBubble.classList.add('opacity-100', 'translate-y-0');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toastBubble.classList.add('opacity-0', 'pointer-events-none', 'translate-y-1');
                toastBubble.classList.remove('opacity-100', 'translate-y-0');
            }, duration);
        };

        const triggerCheer = (message = null) => {
            cheerTimer = 2.1;
            hopTimer = 0.65;
            for (let i = 0; i < 20; i++) {
                spawnSparkle(CANVAS_SIZE / 2, CANVAS_SIZE / 2, true);
            }
            if (message) {
                if (speechEl) speechEl.textContent = message;
                showToast(message, 4600);
            }
        };

        const positionPopover = () => {
            if (!popover) return;
            const popW = 296;
            const popH = popover.offsetHeight || 295;
            const openLeft = pos.x + PIP_SIZE / 2 > window.innerWidth * 0.52;
            const openAbove = pos.y + PIP_SIZE / 2 > window.innerHeight * 0.45;

            let px = openLeft ? pos.x - popW - 12 : pos.x + PIP_SIZE + 12;
            let py = openAbove ? pos.y + PIP_SIZE - popH : pos.y;

            px = Math.min(window.innerWidth - popW - 12, Math.max(12, px));
            py = Math.min(window.innerHeight - popH - 12, Math.max(12, py));

            popover.style.transform = `translate3d(${Math.round(px)}px, ${Math.round(py)}px, 0)`;
        };

        const setPopoverOpen = (open) => {
            popoverOpen = open;
            if (!popover) return;
            if (open) {
                popover.classList.remove('hidden');
                positionPopover();
                requestAnimationFrame(() => {
                    popover.classList.remove('opacity-0', 'scale-95');
                    popover.classList.add('opacity-100', 'scale-100');
                    positionPopover();
                });
            } else {
                popover.classList.add('opacity-0', 'scale-95');
                popover.classList.remove('opacity-100', 'scale-100');
                setTimeout(() => {
                    if (!popoverOpen) popover.classList.add('hidden');
                }, 160);
            }
        };

        const applyMinimizedUi = () => {
            if (isMinimized) {
                setPopoverOpen(false);
                actor.classList.add('hidden');
                if (minBadge) {
                    minBadge.classList.remove('hidden');
                    minBadge.classList.add('inline-flex');
                }
            } else {
                actor.classList.remove('hidden');
                if (minBadge) {
                    minBadge.classList.add('hidden');
                    minBadge.classList.remove('inline-flex');
                }
            }
            saveState();
        };

        applyMinimizedUi();

        actor.addEventListener('pointerdown', (e) => {
            if (e.button !== 0 && e.pointerType === 'mouse') return;
            isDragging = true;
            dragMoved = false;
            pointerId = e.pointerId;
            actor.setPointerCapture(pointerId);
            grabOffsetX = e.clientX - pos.x;
            grabOffsetY = e.clientY - pos.y;
            dragStartX = e.clientX;
            dragStartY = e.clientY;
            lastClientX = e.clientX;
            lastClientY = e.clientY;
            vx = 0;
            vy = 0;
            actor.classList.add('cursor-grabbing');
            actor.classList.remove('cursor-grab');
            e.preventDefault();
        });

        actor.addEventListener('pointermove', (e) => {
            if (!isDragging || e.pointerId !== pointerId) return;
            const dxTotal = e.clientX - dragStartX;
            const dyTotal = e.clientY - dragStartY;
            if (!dragMoved && Math.hypot(dxTotal, dyTotal) > 6) {
                dragMoved = true;
                if (popoverOpen) setPopoverOpen(false);
            }

            const stepX = e.clientX - lastClientX;
            const stepY = e.clientY - lastClientY;
            lastClientX = e.clientX;
            lastClientY = e.clientY;

            vx = vx * 0.55 + stepX * 28;
            vy = vy * 0.55 + stepY * 28;
            targetTilt = Math.max(-24, Math.min(24, stepX * 1.65));

            const next = clampPos(e.clientX - grabOffsetX, e.clientY - grabOffsetY);
            pos.x = next.x;
            pos.y = next.y;

            if (Math.random() < 0.45) {
                spawnSparkle(CANVAS_SIZE / 2, CANVAS_SIZE / 2 + 10, false);
            }
        });

        const endDrag = (e) => {
            if (!isDragging || (pointerId !== null && e.pointerId !== pointerId)) return;
            isDragging = false;
            try {
                actor.releasePointerCapture(pointerId);
            } catch {
                // ignore
            }
            pointerId = null;
            targetTilt = 0;
            actor.classList.remove('cursor-grabbing');
            actor.classList.add('cursor-grab');

            if (!dragMoved) {
                setPopoverOpen(!popoverOpen);
                hopTimer = 0.4;
                for (let i = 0; i < 8; i++) {
                    spawnSparkle(CANVAS_SIZE / 2, CANVAS_SIZE / 2, true);
                }
            } else {
                vx = Math.max(-420, Math.min(420, vx * 0.35));
                vy = Math.max(-420, Math.min(420, vy * 0.35));
                saveState();
            }
        };

        actor.addEventListener('pointerup', endDrag);
        actor.addEventListener('pointercancel', endDrag);
        actor.addEventListener('dblclick', (e) => {
            e.preventDefault();
            triggerCheer('You’ve got this! Every task builds momentum! ✨');
        });

        actor.addEventListener('pointerenter', () => { isHovering = true; });
        actor.addEventListener('pointerleave', () => { isHovering = false; });

        document.addEventListener('pointerdown', (e) => {
            if (!popoverOpen) return;
            if (popover && !popover.contains(e.target) && !actor.contains(e.target)) {
                setPopoverOpen(false);
            }
        });

        root.querySelector('[data-pip-close]')?.addEventListener('click', () => setPopoverOpen(false));

        root.querySelector('[data-pip-next-tip]')?.addEventListener('click', () => {
            tipIndex = (tipIndex + 1) % tips.length;
            if (speechEl) speechEl.textContent = tips[tipIndex];
            hopTimer = 0.35;
            for (let i = 0; i < 6; i++) spawnSparkle(CANVAS_SIZE / 2, CANVAS_SIZE / 2, true);
        });

        root.querySelector('[data-pip-cheer-btn]')?.addEventListener('click', () => {
            const cheers = [
                'Hoot-ray! One focused task at a time! ✨',
                'Your XP ledger is cheering for you!',
                'Keep that lantern bright — you are leveling up!',
                'Small wins compound into big levels! 🌟',
            ];
            const line = cheers[Math.floor(Math.random() * cheers.length)];
            triggerCheer(line);
        });

        root.querySelector('[data-pip-reset]')?.addEventListener('click', () => {
            pos = defaultPos();
            vx = 0;
            vy = 0;
            saveState();
            positionPopover();
            hopTimer = 0.4;
        });

        root.querySelector('[data-pip-minimize-btn]')?.addEventListener('click', () => {
            isMinimized = true;
            applyMinimizedUi();
        });

        minBadge?.addEventListener('click', () => {
            isMinimized = false;
            pos = clampPos(pos.x, pos.y);
            applyMinimizedUi();
            triggerCheer('Pip is back on duty! Drag me anywhere ✨');
        });

        root.querySelectorAll('[data-pip-nav]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-pip-nav');
                if (target) {
                    window.location.hash = target;
                    setPopoverOpen(false);
                }
            });
        });

        window.addEventListener('resize', () => {
            pos = clampPos(pos.x, pos.y);
            if (popoverOpen) positionPopover();
        });

        // Public hooks for the QuestBoard demo engine
        window.pipCelebrate = (msg) => {
            triggerCheer(msg);
        };

        window.pipUpdateStats = ({ level, streak, openCount, xpRemaining }) => {
            if (statLevelEl) statLevelEl.textContent = String(level);
            if (statStreakEl) statStreakEl.textContent = `${streak}d`;
            if (statOpenEl) statOpenEl.textContent = String(openCount);
            tips[0] = openCount > 0
                ? `You're Level ${level} with ${xpRemaining} XP to Level ${level + 1}. Ready to conquer one of your ${openCount} open tasks?`
                : `All clear! Create a new task or check Active Quests to earn bonus XP toward Level ${level + 1}.`;
            if (speechEl && tipIndex === 0) {
                speechEl.textContent = tips[0];
            }
        };

        if (!isMinimized && !sessionStorage.getItem('questboard.pages.pip.welcomed')) {
            sessionStorage.setItem('questboard.pages.pip.welcomed', '1');
            setTimeout(() => {
                showToast("Hi! I'm Pip ✨ Drag me anywhere or complete a task to see me cheer!", 4800);
            }, 900);
        }

        let lastTime = performance.now();
        let elapsed = 0;
        let ambientAccum = 0;

        const tick = (now) => {
            const dt = Math.min(0.05, Math.max(0.001, (now - lastTime) / 1000));
            lastTime = now;
            elapsed += dt;

            if (!isMinimized) {
                if (!isDragging && (Math.abs(vx) > 2 || Math.abs(vy) > 2)) {
                    pos.x += vx * dt;
                    pos.y += vy * dt;

                    const minX = MARGIN;
                    const maxX = Math.max(MARGIN, window.innerWidth - PIP_SIZE - MARGIN);
                    const minY = MARGIN;
                    const maxY = Math.max(MARGIN, window.innerHeight - PIP_SIZE - MARGIN);

                    if (pos.x < minX) { pos.x = minX; vx = -vx * 0.45; }
                    if (pos.x > maxX) { pos.x = maxX; vx = -vx * 0.45; }
                    if (pos.y < minY) { pos.y = minY; vy = -vy * 0.45; }
                    if (pos.y > maxY) { pos.y = maxY; vy = -vy * 0.45; }

                    const damping = Math.exp(-7.5 * dt);
                    vx *= damping;
                    vy *= damping;
                    if (Math.abs(vx) <= 2 && Math.abs(vy) <= 2) {
                        vx = 0;
                        vy = 0;
                        saveState();
                    }
                }

                const tiltSpeed = isDragging ? 18 : 10;
                tilt += (targetTilt - tilt) * Math.min(1, tiltSpeed * dt);

                const bobY = isDragging ? 0 : Math.sin(elapsed * 2.5) * 5.5 + Math.sin(elapsed * 1.15) * 2.0;
                const idleTilt = isDragging ? 0 : Math.sin(elapsed * 1.7) * 2.6;

                if (hopTimer > 0) {
                    hopTimer = Math.max(0, hopTimer - dt);
                    const p = 1 - hopTimer / 0.65;
                    hopY = -Math.abs(Math.sin(p * Math.PI * 2)) * 22 * (1 - p * 0.35);
                } else {
                    hopY = 0;
                }

                const cheering = cheerTimer > 0;
                if (cheerTimer > 0) {
                    cheerTimer = Math.max(0, cheerTimer - dt);
                }
                if (idleImg && cheerImg) {
                    if (cheering) {
                        idleImg.classList.add('opacity-0', 'scale-90');
                        cheerImg.classList.remove('opacity-0', 'scale-90');
                    } else {
                        idleImg.classList.remove('opacity-0', 'scale-90');
                        cheerImg.classList.add('opacity-0', 'scale-90');
                    }
                }

                const breath = Math.sin(elapsed * 3.1) * 0.026;
                const hoverBoost = isDragging ? 1.09 : (isHovering ? 1.06 : 1.0);
                const hopSquash = hopTimer > 0 ? Math.sin((1 - hopTimer / 0.65) * Math.PI * 4) * 0.06 : 0;
                const targetSX = (1 + breath - hopSquash) * hoverBoost;
                const targetSY = (1 - breath + hopSquash) * hoverBoost;
                scaleX += (targetSX - scaleX) * Math.min(1, 14 * dt);
                scaleY += (targetSY - scaleY) * Math.min(1, 14 * dt);

                actor.style.transform = `translate3d(${pos.x.toFixed(2)}px, ${pos.y.toFixed(2)}px, 0)`;
                spriteWrap.style.transform = `translate3d(0, ${(bobY + hopY).toFixed(2)}px, 0) rotate(${(tilt + idleTilt).toFixed(2)}deg) scale(${scaleX.toFixed(4)}, ${scaleY.toFixed(4)})`;

                if (auraEl) {
                    const auraScale = 0.92 + Math.sin(elapsed * 2.8) * 0.1 + (cheering ? 0.22 : 0);
                    auraEl.style.transform = `scale(${auraScale.toFixed(3)})`;
                    auraEl.style.opacity = cheering ? '0.85' : '0.45';
                }

                ambientAccum += dt;
                if (ambientAccum >= (cheering ? 0.08 : 0.34)) {
                    ambientAccum = 0;
                    spawnSparkle(CANVAS_SIZE / 2 - 22, CANVAS_SIZE / 2 + 4, false);
                }

                ctx.clearRect(0, 0, CANVAS_SIZE, CANVAS_SIZE);
                for (let i = particles.length - 1; i >= 0; i--) {
                    const p = particles[i];
                    p.life += dt;
                    if (p.life >= p.maxLife) {
                        particles.splice(i, 1);
                        continue;
                    }
                    p.x += p.vx * dt;
                    p.y += p.vy * dt;
                    p.vx *= Math.exp(-2.2 * dt);
                    p.vy *= Math.exp(-1.4 * dt);
                    p.rot += p.vrot * dt;

                    const t = p.life / p.maxLife;
                    const alpha = t < 0.2 ? t / 0.2 : 1 - (t - 0.2) / 0.8;
                    ctx.globalAlpha = Math.max(0, Math.min(1, alpha));
                    ctx.fillStyle = p.color;
                    if (p.star) {
                        drawStar(p.x, p.y, p.size, p.rot);
                    } else {
                        ctx.beginPath();
                        ctx.arc(p.x, p.y, p.size * 0.65, 0, Math.PI * 2);
                        ctx.fill();
                    }
                }
                ctx.globalAlpha = 1;

                if (popoverOpen) {
                    positionPopover();
                }
            }

            requestAnimationFrame(tick);
        };

        requestAnimationFrame(tick);
    }

    window.initQuestCompanion = initQuestCompanion;
})();
