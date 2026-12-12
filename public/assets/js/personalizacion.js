(() => {
    "use strict";

    const form = document.getElementById("form-personalizacion");
    if (!form) return;

    const campo = id => document.getElementById(id);

    const canvas = campo("preview-nieve");
    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    const movimientoReducido = matchMedia("(prefers-reduced-motion: reduce)");

    let ancho = 0;
    let alto = 0;
    let particulas = [];
    let ultimo = 0;
    let frame = 0;

    function ajustes() {
        return {
            activo: campo("navidad_activa").checked,
            nieve: campo("nieve_activa").checked,
            cantidad: Number(campo("cantidad_nieve").value),
            velocidad: campo("velocidad_nieve").value,
            copo: campo("copo_logo").checked
        };
    }

    function crearParticula() {
        return {
            x: Math.random() * ancho,
            y: Math.random() * alto,
            radio: 1 + Math.random() * 2.5,
            velocidad: 15 + Math.random() * 50,
            opacidad: .3 + Math.random() * .6
        };
    }

    function redimensionar() {
        ancho = canvas.clientWidth;
        alto = canvas.clientHeight;

        const dpr = Math.min(devicePixelRatio || 1, 2);

        canvas.width = Math.round(ancho * dpr);
        canvas.height = Math.round(alto * dpr);

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        particulas = Array.from(
            { length: 100 },
            crearParticula
        );
    }

    function dibujar(tiempo) {
        const config = ajustes();
        const dt = Math.min((tiempo - (ultimo || tiempo)) / 1000, .05);

        ultimo = tiempo;

        ctx.clearRect(0, 0, ancho, alto);

        if (config.activo && config.nieve && !movimientoReducido.matches) {

            const factor = config.velocidad === "suave" ? .5 :
                config.velocidad === "rapida" ? 1.8 : 1;

            particulas.slice(0, config.cantidad).forEach(p => {

                p.y += p.velocidad * factor * dt;
                p.x += Math.sin(tiempo / 900 + p.radio) * 8 * dt;

                if (p.y > alto + 5) {
                    p.y = -5;
                    p.x = Math.random() * ancho;
                }

                ctx.beginPath();
                ctx.arc(p.x, p.y, p.radio, 0, Math.PI * 2);
                ctx.fillStyle = `rgba(255,255,255,${p.opacidad})`;
                ctx.fill();
            });
        }

        frame = requestAnimationFrame(dibujar);
    }

    function actualizar() {
        const config = ajustes();

        campo("cantidad-valor").textContent = config.cantidad + "%";

        campo("preview-copo").style.display =
            config.activo && config.copo ? "" : "none";
    }

    form.addEventListener("input", actualizar);
    form.addEventListener("change", actualizar);

    campo("restaurar-diseno").addEventListener("click", () => {
        campo("navidad_activa").checked = false;
        campo("nieve_activa").checked = false;
        campo("copo_logo").checked = false;
        campo("copo_favicon").checked = false;
        campo("cantidad_nieve").value = 65;
        campo("velocidad_nieve").value = "normal";
        campo("fecha_fin").value = "";

        actualizar();
    });

    function sincronizar() {
        cancelAnimationFrame(frame);
        ultimo = 0;

        if (!document.hidden) {
            frame = requestAnimationFrame(dibujar);
        }
    }

    window.addEventListener("resize", redimensionar);
    document.addEventListener("visibilitychange", sincronizar);

    redimensionar();
    actualizar();
    sincronizar();
})();