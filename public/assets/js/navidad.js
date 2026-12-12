(() => {
    "use strict";

    if (!document.body || document.getElementById("navidad-nieve")) return;

    const canvas = document.createElement("canvas");
    canvas.id = "navidad-nieve";
    canvas.setAttribute("aria-hidden", "true");
    document.body.appendChild(canvas);

    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    const reduced = matchMedia("(prefers-reduced-motion: reduce)");

    let w, h, flakes = [], frame = 0, last = 0;

    const random = (a, b) => a + Math.random() * (b - a);

    function createFlake(initial) {
        return {
            x: random(0, w),
            y: initial ? random(0, h) : -12,
            radius: random(1, 3.5),
            speed: random(20, 65),
            sway: random(6, 18),
            phase: random(0, Math.PI * 2),
            opacity: random(0.35, 0.85)
        };
    }

    function resize() {
        w = window.innerWidth;
        h = window.innerHeight;

        const dpr = Math.min(devicePixelRatio || 1, 2);

        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const count = Math.min(120, Math.max(30, Math.round(w * h / 12000)));

        flakes = Array.from(
            { length: count },
            () => createFlake(true)
        );
    }

    function draw(now) {
        const dt = Math.min((now - (last || now)) / 1000, 0.05);
        last = now;

        ctx.clearRect(0, 0, w, h);

        flakes.forEach((f, i) => {
            f.y += f.speed * dt;
            f.x += Math.sin(now / 1300 + f.phase) * f.sway * dt;

            if (f.y > h + 10) {
                f = flakes[i] = createFlake(false);
            }

            if (f.x < -10) f.x = w + 10;
            if (f.x > w + 10) f.x = -10;

            ctx.beginPath();
            ctx.arc(f.x, f.y, f.radius, 0, Math.PI * 2);

            ctx.fillStyle = `rgba(255,255,255,${f.opacity})`;
            ctx.fill();

            ctx.strokeStyle = `rgba(102,143,189,${f.opacity * 0.34})`;
            ctx.lineWidth = 0.65;
            ctx.stroke();
        });

        frame = requestAnimationFrame(draw);
    }

    function sync() {
        cancelAnimationFrame(frame);
        last = 0;
        ctx.clearRect(0, 0, w, h);

        if (!reduced.matches && !document.hidden) {
            frame = requestAnimationFrame(draw);
        }
    }

    resize();
    sync();

    window.addEventListener("resize", resize);
    document.addEventListener("visibilitychange", sync);
    reduced.addEventListener("change", sync);
})();