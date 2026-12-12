(async () => {
    "use strict";

    const raiz = document.documentElement;

    let config = {
        activo: false,
        nieve: false,
        cantidad: 65,
        velocidad: "normal",
        logo: false,
        favicon: false
    };

    function actualizarFavicon(navidad) {
        document.querySelectorAll(
            'link[rel="icon"], link[rel="shortcut icon"]'
        ).forEach(icono => icono.remove());

        const icono = document.createElement("link");

        icono.rel = "icon";
        icono.type = "image/svg+xml";
        icono.href = navidad
            ? "/assets/img/navidad-copo.svg?v=12"
            : "/assets/img/logo.svg?v=12";

        document.head.appendChild(icono);
    }

    try {
        const respuesta = await fetch("/tema-config.php", {
            cache: "no-store",
            credentials: "same-origin"
        });

        if (!respuesta.ok) {
            throw new Error("Configuracion no disponible");
        }

        config = await respuesta.json();

    } catch (error) {
        console.warn("EvaluaEdu Personalizacion:", error.message);
    }

    raiz.classList.toggle(
        "navidad-logo-activo",
        config.activo === true && config.logo === true
    );

    actualizarFavicon(
        config.activo === true && config.favicon === true
    );

    if (!config.activo || !config.nieve) return;

    if (document.getElementById("navidad-nieve")) return;

    const canvas = document.createElement("canvas");

    canvas.id = "navidad-nieve";
    canvas.setAttribute("aria-hidden", "true");

    document.body.appendChild(canvas);

    const ctx = canvas.getContext("2d");

    if (!ctx) return;

    const reducido = matchMedia(
        "(prefers-reduced-motion: reduce)"
    );

    const cantidad = Math.max(
        10, Math.min(100, Number(config.cantidad) || 65)
    );

    const factor = config.velocidad === "suave" ? .5 :
        config.velocidad === "rapida" ? 1.8 : 1;

    let w, h, flakes = [], frame = 0, last = 0;

    const random = (a, b) => a + Math.random() * (b - a);

    function crearCopo(inicial) {
        return {
            x: random(0, w),
            y: inicial ? random(0, h) : -12,
            radius: random(1, 3.5),
            speed: random(20, 65) * factor,
            sway: random(6, 18),
            phase: random(0, Math.PI * 2),
            opacity: random(.35, .85)
        };
    }

    function resize() {
        w = window.innerWidth;
        h = window.innerHeight;

        const dpr = Math.min(devicePixelRatio || 1, 2);

        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const base = Math.min(
            120, Math.max(30, Math.round(w * h / 12000))
        );

        const total = Math.max(
            3, Math.round(base * cantidad / 65)
        );

        flakes = Array.from(
            { length: total },
            () => crearCopo(true)
        );
    }

    function draw(now) {
        const dt = Math.min(
            (now - (last || now)) / 1000, .05
        );

        last = now;

        ctx.clearRect(0, 0, w, h);

        flakes.forEach((f, i) => {
            f.y += f.speed * dt;

            f.x += Math.sin(
                now / 1300 + f.phase
            ) * f.sway * dt;

            if (f.y > h + 10) {
                f = flakes[i] = crearCopo(false);
            }

            if (f.x < -10) f.x = w + 10;
            if (f.x > w + 10) f.x = -10;

            ctx.beginPath();

            ctx.arc(
                f.x, f.y, f.radius, 0, Math.PI * 2
            );

            ctx.fillStyle =
                `rgba(255,255,255,${f.opacity})`;

            ctx.fill();

            ctx.strokeStyle =
                `rgba(102,143,189,${f.opacity * .34})`;

            ctx.lineWidth = .65;
            ctx.stroke();
        });

        frame = requestAnimationFrame(draw);
    }

    function sync() {
        cancelAnimationFrame(frame);

        last = 0;

        ctx.clearRect(0, 0, w, h);

        if (!reducido.matches && !document.hidden) {
            frame = requestAnimationFrame(draw);
        }
    }

    resize();
    sync();

    window.addEventListener("resize", resize);

    document.addEventListener(
        "visibilitychange", sync
    );

    reducido.addEventListener("change", sync);

})();