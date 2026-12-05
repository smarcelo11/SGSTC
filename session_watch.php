<script>
const INTERVALO_MS = 3000;
let pollingId = null;

// CAMBIO: bandera para evitar que el aviso se dispare varias veces
let sessionAvisada = false;

async function checkSession() {
    try {
        const res = await fetch('check_session.php', { cache: 'no-store' });
        const data = await res.json();

        if (!data.valid && !sessionAvisada) {
            // CAMBIO: marcar que ya se mostró el aviso
            sessionAvisada = true;

            // CAMBIO: detener el polling inmediatamente
            clearInterval(pollingId);

            alert('Tu sesión fue cerrada porque iniciaste sesión desde otro dispositivo.');

            setTimeout(() => {
                window.location.href = 'logout.php';
            }, 5000);
        }
    } catch (e) {
        console.warn('check_session falló:', e);
    }
}

pollingId = setInterval(checkSession, INTERVALO_MS);
</script>