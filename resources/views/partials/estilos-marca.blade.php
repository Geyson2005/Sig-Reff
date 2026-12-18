<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
@vite('resources/css/panel.css')
<style>
    body { font-family: 'Inter', sans-serif; background-color: #F6F7F2; color: #142A1E; -webkit-font-smoothing: antialiased; }
    h1, h2, h3, h4, .font-display { font-family: 'Manrope', sans-serif; }

    /* Campos de formulario */
    .brand-input {
        width: 100%; border: 1px solid #DDE3DE; background: #fff; border-radius: 10px;
        padding: 0.65rem 0.9rem; font-size: 0.925rem; color: #142A1E;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .brand-input::placeholder { color: #9AA8A0; }
    .brand-input:focus { outline: none; border-color: #0B5D34; box-shadow: 0 0 0 3px rgba(11, 93, 52, 0.12); }
    .brand-input.is-invalid { border-color: #B42318; }

    /* Botones */
    .btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
        font-size: 0.875rem; font-weight: 600; line-height: 1.25rem; border-radius: 10px;
        padding: 0.6rem 1.1rem; cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease, transform .1s ease;
    }
    .btn:active { transform: scale(0.98); }
    .btn-primary { background: #0B5D34; color: #fff; }
    .btn-primary:hover { background: #073B22; }
    .btn-secondary { background: #fff; color: #142A1E; border: 1px solid #DDE3DE; }
    .btn-secondary:hover { border-color: #0B5D34; color: #0B5D34; }
    .btn-danger-ghost { color: #B42318; }
    .btn-danger-ghost:hover { background: #FEF3F2; }

    /* Navegación lateral */
    .nav-link {
        display: flex; align-items: center; gap: 0.65rem; padding: 0.6rem 0.85rem; border-radius: 8px;
        font-size: 0.875rem; font-weight: 500; color: rgba(246, 247, 242, 0.75);
        transition: background-color .15s ease, color .15s ease;
    }
    .nav-link:hover { background: rgba(255, 255, 255, 0.08); color: #fff; }
    .nav-link.active { background: rgba(139, 197, 63, 0.16); color: #C7E896; }
    .nav-link.disabled { opacity: 0.4; cursor: default; pointer-events: none; }

    /* Contenedores y tablas */
    .card-panel { background: #fff; border: 1px solid #E7EBE6; border-radius: 14px; }
    .data-table { width: 100%; font-size: 0.875rem; border-collapse: collapse; }
    .data-table thead th {
        padding: 0.7rem 1rem; font-size: 0.7rem; font-weight: 600; text-transform: uppercase;
        letter-spacing: 0.04em; color: #5B6B62; background: #F6F7F2; white-space: nowrap;
        text-align: left;
    }
    .data-table tbody td { padding: 0.8rem 1rem; border-top: 1px solid #EEF1EC; vertical-align: middle; }
    .data-table tbody tr:hover { background: #FAFBF8; }
</style>
