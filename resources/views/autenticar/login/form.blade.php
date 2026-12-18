<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="{{ asset('/images/favicon.ico') }}">
    <title>SPE - Iniciar Sesión | Gobernación del Estado Zulia</title>
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            height: 100%;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            background: #0f172a;
            position: relative;
            overflow-x: hidden;
        }

        /* ================= CARRUSEL DE FONDO ================= */
        .bg-carousel {
            position: fixed;
            inset: 0;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
            background: #1e3a5f;
        }

        .bg-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            opacity: 0;
            transform: scale(1.05);
            transition: opacity 1.1s ease-in-out, transform 6.5s ease-out;
            will-change: opacity, transform;
        }

        .bg-slide.active {
            opacity: 1;
            transform: scale(1);
        }

        .bg-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                135deg,
                rgba(15, 23, 42, 0.36) 0%,
                rgba(30, 58, 138, 0.22) 50%,
                rgba(15, 23, 42, 0.38) 100%
            );
        }

        .carousel-dots {
            position: fixed;
            bottom: 18px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 15;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.35);
            backdrop-filter: blur(4px);
        }

        .carousel-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            border: none;
            padding: 0;
            background: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: width 0.25s ease, background 0.25s ease;
        }

        .carousel-dot:hover {
            background: rgba(255, 255, 255, 0.85);
        }

        .carousel-dot.active {
            width: 24px;
            background: #ffffff;
        }

        /* ================= TOP NAVBAR ================= */
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2eaf4;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            position: relative;
            z-index: 30;
        }

        .topbar-brand {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1 1 320px;
        }

        .topbar-logo {
            height: 114px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
            margin: -18px -12px;
        }

        .topbar-titles {
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .topbar-title {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
            line-height: 1.25;
            white-space: nowrap;
        }

        .topbar-subtitle {
            font-size: 12.5px;
            color: #64748b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .db-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            width: fit-content;
            margin-top: 2px;
        }

        .db-badge.live {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #d1fae5;
        }

        .db-badge.offline {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fee2e2;
        }

        .db-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #34d399;
            box-shadow: 0 0 0 2px rgba(52, 211, 153, 0.25);
        }

        .db-badge.offline .db-dot {
            background: #ef4444;
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.25);
        }

        /* ================= NAVBAR ACTIONS ================= */
        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .nav-dropdown {
            position: relative;
        }

        .nav-btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            height: 36px;
            padding: 0 13px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 500;
            color: #1e293b;
            background: #ffffff;
            border: 1px solid #dbe4f0;
            cursor: pointer;
            transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
            white-space: nowrap;
            font-family: inherit;
        }

        .nav-btn:hover {
            background: #f8fafc;
            border-color: #bfd0e6;
        }

        .nav-btn.primary-soft {
            background: #eff6ff;
            border-color: #bfdbfe;
            color: #1d4ed8;
            font-weight: 600;
        }

        .nav-btn.primary-soft:hover {
            background: #dbeafe;
            border-color: #93c5fd;
        }

        .nav-btn svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        .nav-btn .chevron {
            width: 13px;
            height: 13px;
            opacity: 0.7;
            margin-left: 1px;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            min-width: 245px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.05);
            padding: 6px;
            z-index: 50;
        }

        .nav-dropdown.open .dropdown-menu {
            display: block;
        }

        .dropdown-header {
            padding: 6px 10px 5px;
            font-size: 10.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            width: 100%;
            text-align: left;
            padding: 8px 10px;
            border-radius: 7px;
            border: none;
            background: transparent;
            color: #1e293b;
            font-size: 12.5px;
            font-family: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.12s ease, color 0.12s ease;
        }

        .dropdown-item:hover {
            background: #eff6ff;
            color: #1d4ed8;
        }

        .dropdown-item.active {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 600;
        }

        .dropdown-item small {
            font-size: 11px;
            color: #64748b;
        }

        /* ================= MAIN CONTENT ================= */
        .main-stage {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 24px 56px;
            position: relative;
            z-index: 10;
        }

        .login-layout {
            width: 100%;
            max-width: 1060px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 56px;
        }

        /* ================= NOTICE CARD (LEFT) ================= */
        .notice-card {
            flex: 1 1 510px;
            max-width: 530px;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 14px 36px rgba(15, 23, 42, 0.08), 0 2px 6px rgba(15, 23, 42, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.85);
            overflow: hidden;
        }

        .notice-header {
            background: #f4f7fc;
            border-bottom: 1px solid #e6edf7;
            padding: 13px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .notice-header-left {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: #0f172a;
            text-transform: uppercase;
        }

        .notice-header-left svg {
            width: 16px;
            height: 16px;
            color: #334155;
        }

        .notice-header-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .notice-pill {
            background: #e0ebff;
            color: #1d4ed8;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.03em;
            padding: 4px 10px;
            border-radius: 999px;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .notice-pill.inactive {
            background: #f1f5f9;
            color: #64748b;
        }

        .icon-edit-btn {
            width: 26px;
            height: 26px;
            border-radius: 6px;
            border: none;
            background: transparent;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }

        .icon-edit-btn:hover {
            background: #e2eaf6;
            color: #1d4ed8;
        }

        .notice-body {
            padding: 24px 24px 20px;
        }

        .notice-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
            line-height: 1.4;
        }

        .notice-text {
            font-size: 13.5px;
            line-height: 1.68;
            color: #334155;
            margin-bottom: 16px;
            white-space: pre-line;
            text-align: justify;
        }

        .notice-signature {
            font-size: 13px;
            color: #475569;
            margin-bottom: 22px;
        }

        .notice-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .notice-updated {
            background: #f1f5f9;
            color: #64748b;
            font-size: 11.5px;
            font-weight: 500;
            padding: 5px 11px;
            border-radius: 6px;
        }

        .notice-manual-link {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12.5px;
            font-weight: 600;
            color: #2563eb;
            text-decoration: none;
            cursor: pointer;
            background: transparent;
            border: none;
            font-family: inherit;
        }

        .notice-manual-link:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        /* ================= LOGIN CARD (RIGHT) ================= */
        .login-card {
            flex: 0 0 385px;
            width: 100%;
            max-width: 395px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 18px 42px rgba(15, 23, 42, 0.11), 0 3px 10px rgba(15, 23, 42, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.9);
            padding: 30px 32px 24px;
        }

        .login-brand {
            text-align: center;
            margin-bottom: 20px;
        }

        .login-crest {
            height: 99px;
            width: auto;
            object-fit: contain;
            margin: 0 auto 14px;
            display: block;
        }

        .login-org {
            font-size: 15px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: 0.02em;
            line-height: 1.3;
        }

        .login-heading {
            font-size: 13.5px;
            font-weight: 600;
            color: #334155;
            margin-top: 3px;
        }

        .login-desc {
            font-size: 12px;
            color: #64748b;
            line-height: 1.48;
            margin-top: 9px;
        }

        .alert-box {
            display: none;
            padding: 10px 12px;
            border-radius: 9px;
            font-size: 12.5px;
            line-height: 1.45;
            margin-bottom: 14px;
        }

        .alert-box.show {
            display: block;
        }

        .alert-box.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .alert-box.success {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
        }

        .alert-box.info {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1e40af;
        }

        .form-group {
            margin-bottom: 14px;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 6px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon {
            position: absolute;
            left: 13px;
            color: #94a3b8;
            display: inline-flex;
            pointer-events: none;
        }

        .input-icon svg {
            width: 16px;
            height: 16px;
        }

        .form-control {
            width: 100%;
            height: 43px;
            padding: 0 38px 0 39px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 13.5px;
            color: #0f172a;
            background: #ffffff;
            font-family: inherit;
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .form-control:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
        }

        .form-control.no-left-icon {
            padding-left: 13px;
        }

        textarea.form-control {
            height: auto;
            min-height: 92px;
            padding: 10px 13px;
            resize: vertical;
            line-height: 1.5;
        }

        .toggle-pass-btn {
            position: absolute;
            right: 10px;
            border: none;
            background: transparent;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
        }

        .toggle-pass-btn:hover {
            color: #475569;
        }

        .toggle-pass-btn svg {
            width: 17px;
            height: 17px;
        }

        .login-links {
            margin: 2px 0 16px;
        }

        .forgot-link {
            font-size: 12px;
            font-weight: 500;
            color: #2563eb;
            text-decoration: none;
            cursor: pointer;
            background: transparent;
            border: none;
            font-family: inherit;
            padding: 0;
        }

        .forgot-link:hover {
            color: #1d4ed8;
            text-decoration: underline;
        }

        .btn-submit {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
            transition: transform 0.1s ease, box-shadow 0.15s ease, filter 0.15s ease;
        }

        .btn-submit:hover:not(:disabled) {
            filter: brightness(1.04);
            box-shadow: 0 6px 16px rgba(37, 99, 235, 0.34);
        }

        .btn-submit:active:not(:disabled) {
            transform: translateY(1px);
        }

        .btn-submit:disabled {
            opacity: 0.72;
            cursor: not-allowed;
        }

        .btn-submit svg {
            width: 16px;
            height: 16px;
        }

        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.35);
            border-top-color: #ffffff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .login-footer {
            margin-top: 22px;
            padding-top: 14px;
            border-top: 1px solid #f1f5f9;
            text-align: center;
            font-size: 11px;
            color: #64748b;
            line-height: 1.5;
        }

        /* ================= MODALS ================= */
        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(2px);
            z-index: 100;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-backdrop.open {
            display: flex;
        }

        .modal-dialog {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 24px 48px rgba(15, 23, 42, 0.22);
            overflow: hidden;
            animation: modalIn 0.16s ease-out;
        }

        @keyframes modalIn {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header {
            background: #f4f7fc;
            border-bottom: 1px solid #e6edf7;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #0f172a;
        }

        .modal-close {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 18px;
            line-height: 1;
            cursor: pointer;
        }

        .modal-close:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .modal-body {
            padding: 20px;
            max-height: 75vh;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 14px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-secondary {
            height: 38px;
            padding: 0 16px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
        }

        .btn-primary-sm {
            height: 38px;
            padding: 0 18px;
            border-radius: 8px;
            border: none;
            background: #2563eb;
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-primary-sm:hover:not(:disabled) {
            background: #1d4ed8;
        }

        .btn-primary-sm:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .divider-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            margin: 14px 0 10px;
            padding-top: 12px;
            border-top: 1px dashed #e2e8f0;
        }

        .checkbox-inline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: #334155;
            cursor: pointer;
            margin-bottom: 4px;
        }

        /* ================= RESPONSIVE ================= */
        @media (max-width: 980px) {
            .login-layout {
                flex-direction: column-reverse;
                gap: 28px;
            }
            .notice-card, .login-card {
                max-width: 460px;
                flex: none;
                width: 100%;
            }
            .topbar {
                padding: 12px 16px;
            }
            .topbar-title {
                white-space: normal;
                font-size: 15.5px;
            }
        }

        @media (max-width: 520px) {
            .login-card {
                padding: 24px 20px 20px;
            }
            .form-row-2 {
                grid-template-columns: 1fr;
            }
            .topbar-subtitle {
                max-width: 240px;
            }
        }
    </style>
</head>
<body>

    <!-- ================= CARRUSEL DE IMÁGENES DE FONDO ================= -->
    <?php
        $bgImagenes = array(
            'imagen_2.jpg',
            'imagen_3.jpg',
            'imagen_4.jpg',
            'imagen_5.jpg',
            'imagen_6.jpg',
            'imagen_7.jpg'
        );
    ?>
    <div class="bg-carousel" id="bgCarousel" aria-hidden="true">
        @foreach($bgImagenes as $idx => $img)
            <div class="bg-slide {{ $idx === 0 ? 'active' : '' }}" style="background-image:url('{{ asset('images/backgrounds/' . $img) }}');"></div>
        @endforeach
        <div class="bg-overlay"></div>
    </div>
    <div class="carousel-dots" id="carouselDots" aria-label="Selector de fondo">
        @foreach($bgImagenes as $idx => $img)
            <button type="button" class="carousel-dot {{ $idx === 0 ? 'active' : '' }}" data-slide-index="{{ $idx }}" title="Imagen {{ $idx + 1 }}"></button>
        @endforeach
    </div>

    <!-- ================= BARRA SUPERIOR ================= -->
    <header class="topbar">
        <div class="topbar-brand">
            <img src="{{ asset('images/cintillo_sistema_derecha.png') }}" alt="Gobernación Bolivariana del Zulia" class="topbar-logo">
            <div class="topbar-titles">
                <div class="topbar-title">Sistema de Seguimiento y POA - Presupuesto de la Gobernación del Estado Zulia</div>
                <div class="topbar-subtitle">Gobierno Digital del Estado Zulia &bull; Plataforma de Gestión Transparente y Eficiente</div>
                <div class="db-badge {{ $bdActiva ? 'live' : 'offline' }}">
                    <span class="db-dot"></span>
                    <span>{{ $bdActiva ? 'Base de Datos en vivo' : 'Sin conexión a Base de Datos' }}</span>
                </div>
            </div>
        </div>

        <nav class="topbar-actions" aria-label="Menú informativo">
            @if(!empty($manuales))
            <!-- Descargar Manuales -->
            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="nav-btn primary-soft" data-dropdown-toggle>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span>Manuales</span>
                    <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="dropdown-menu">
                    <div class="dropdown-header">Manuales</div>
                    @foreach($manuales as $doc)
                        <a href="{{ $doc['url'] }}" target="_blank" class="dropdown-item" title="{{ $doc['descripcion'] }}">
                            <span>{{ $doc['nombre'] }}</span>
                            <small>{{ $doc['ext'] }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($instructivos))
            <!-- Descargar Instructivos -->
            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="nav-btn primary-soft" data-dropdown-toggle>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span>Descargar Instructivos</span>
                    <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="dropdown-menu">
                    <div class="dropdown-header">Instructivos</div>
                    @foreach($instructivos as $doc)
                        <a href="{{ $doc['url'] }}" target="_blank" class="dropdown-item" title="{{ $doc['descripcion'] }}">
                            <span>{{ $doc['nombre'] }}</span>
                            <small>{{ $doc['ext'] }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            @if(!empty($normativas))
            <!-- Normativas -->
            <div class="nav-dropdown" data-dropdown>
                <button type="button" class="nav-btn" data-dropdown-toggle>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v18"/><path d="M5 7h14"/><path d="M3 16l3-9 3 9a3 3 0 0 1-6 0z"/><path d="M15 16l3-9 3 9a3 3 0 0 1-6 0z"/></svg>
                    <span>Normativas</span>
                    <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="dropdown-menu">
                    <div class="dropdown-header">Marco Legal y Normativo</div>
                    @foreach($normativas as $doc)
                        <a href="{{ $doc['url'] }}" target="_blank" class="dropdown-item" title="{{ $doc['descripcion'] }}">
                            <span>{{ $doc['nombre'] }}</span>
                            <small>{{ $doc['ext'] }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Ejercicio Fiscal (oculto) -->
            <div class="nav-dropdown" data-dropdown style="display:none;">
                <button type="button" class="nav-btn" data-dropdown-toggle>
                    <span id="lblEjercicio">Ejercicio {{ $ejercicioActual }}</span>
                    <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="dropdown-menu" id="menuEjercicios">
                    <div class="dropdown-header">Ejercicio Fiscal</div>
                    @foreach($ejercicios as $ej)
                        <button type="button"
                                class="dropdown-item {{ $ej == $ejercicioActual ? 'active' : '' }}"
                                data-ejercicio="{{ $ej }}"
                                onclick="seleccionarEjercicio({{ $ej }})">
                            <span>Ejercicio {{ $ej }}</span>
                            @if($ej == $ejercicioActual)
                                <small>Actual</small>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Periodo / Lapso (oculto) -->
            <div class="nav-dropdown" data-dropdown style="display:none;">
                <button type="button" class="nav-btn" data-dropdown-toggle>
                    <span id="lblPeriodo">Periodo: {{ $periodoActual }}</span>
                    <svg class="chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="dropdown-menu" id="menuPeriodos">
                    <div class="dropdown-header">Periodos del Ejercicio</div>
                </div>
            </div>

            <!-- Mensaje del Administrador (Admin) (oculto) -->
            <button type="button" class="nav-btn" onclick="abrirModalAviso()" style="display:none;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                <span>Mensaje del Administrador (Admin)</span>
            </button>
        </nav>
    </header>

    <!-- ================= CONTENIDO PRINCIPAL ================= -->
    <main class="main-stage">
        <div class="login-layout">

            @if(!empty($aviso['activo']) && trim((string) $aviso['mensaje']) !== '')
            <!-- Tarjeta Izquierda: Aviso del Administrador -->
            <section class="notice-card" id="tarjetaAviso">
                <div class="notice-header">
                    <div class="notice-header-left">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l18-5v12L3 13v-2z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
                        <span>AVISO DEL ADMINISTRADOR</span>
                    </div>
                    <div class="notice-header-right">
                        <span class="notice-pill" id="avisoEstadoPill">PUBLICADO POR ADMINISTRADOR &bull; ACTIVO</span>
                    </div>
                </div>
                <div class="notice-body">
                    <div class="notice-title" id="avisoTitulo">{{ $aviso['titulo'] }}</div>
                    <p class="notice-text" id="avisoMensaje">{{ $aviso['mensaje'] }}</p>
                    <div class="notice-signature" id="avisoFirma">{{ $aviso['firma'] }}</div>
                    <div class="notice-footer">
                        <span class="notice-updated" id="avisoActualizado">Última actualización: {{ $aviso['actualizado'] }}</span>
                        @if(!empty($manuales))
                            <a href="{{ $manuales[0]['url'] }}" target="_blank" class="notice-manual-link">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                <span>{{ $manuales[0]['nombre'] }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </section>
            @endif

            <!-- Tarjeta Derecha: Validación de Usuario -->
            <section class="login-card">
                <div class="login-brand">
                    <img src="{{ asset('images/escudo_zulia.png') }}" alt="Escudo del Estado Zulia" class="login-crest">
                    <div class="login-org">GOBERNACIÓN DEL ESTADO ZULIA</div>
                    <div class="login-heading">Validación de Usuario</div>
                    <p class="login-desc">El acceso a este sistema está restringido a los usuarios autorizados. Escriba su usuario y contraseña.</p>
                </div>

                <div id="loginAlert" class="alert-box" role="alert"></div>

                <form id="loginForm" method="POST" action="{{ URL::to('autenticar') }}" autocomplete="on" novalidate>
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">

                    <div class="form-group">
                        <label for="usuario" class="form-label">Usuario</label>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </span>
                            <input type="text"
                                   id="usuario"
                                   name="usuario"
                                   class="form-control"
                                   placeholder="Ingrese su nombre de usuario"
                                   maxlength="250"
                                   required
                                   autofocus>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">Contraseña</label>
                        <div class="input-wrapper">
                            <span class="input-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </span>
                            <input type="password"
                                   id="password"
                                   name="contraseña"
                                   class="form-control"
                                   placeholder="••••••••"
                                   maxlength="60"
                                   required>
                            <button type="button" class="toggle-pass-btn" id="btnTogglePass" title="Mostrar u ocultar contraseña" aria-label="Mostrar contraseña">
                                <svg id="iconEyeOpen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg id="iconEyeClosed" style="display:none;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit" id="btnEntrar" style="margin-top:6px;">
                        <svg id="iconKey" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                        <span id="txtEntrar">Entrar al Sistema</span>
                    </button>
                </form>

                <div class="login-footer">
                    &copy; {{ date('Y') }} Gobernación del Estado Zulia &bull; Secretaría de Planificación y<br>Estadística
                </div>
            </section>

        </div>
    </main>

    <!-- ================= MODAL: RESTABLECER CONTRASEÑA ================= -->
    <div class="modal-backdrop" id="modalRecuperar" aria-hidden="true">
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="tituloRecuperar">
            <div class="modal-header">
                <div class="modal-title" id="tituloRecuperar">POA - Restablecer Contraseña</div>
                <button type="button" class="modal-close" onclick="cerrarModal('modalRecuperar')">&times;</button>
            </div>
            <form id="formRecuperar" novalidate>
                <div class="modal-body">
                    <div id="recuperarAlert" class="alert-box"></div>
                    <p style="font-size:12.5px;color:#475569;margin-bottom:14px;line-height:1.5;">
                        Ingrese su nombre de usuario y el correo electrónico registrado en el sistema para enviarle una nueva contraseña temporal.
                    </p>
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <div class="form-group">
                        <label for="rec_usuario" class="form-label">Usuario</label>
                        <input type="text" id="rec_usuario" name="usuario" class="form-control no-left-icon" placeholder="Nombre de usuario" maxlength="250" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="rec_correo" class="form-label">Correo Electrónico</label>
                        <input type="email" id="rec_correo" name="correo" class="form-control no-left-icon" placeholder="correo@ejemplo.gob.ve" maxlength="250" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalRecuperar')">Cancelar</button>
                    <button type="submit" class="btn-primary-sm" id="btnEnviarRecuperar">Enviar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: MENSAJE DEL ADMINISTRADOR ================= -->
    <div class="modal-backdrop" id="modalAviso" aria-hidden="true">
        <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="tituloModalAviso" style="max-width:520px;">
            <div class="modal-header">
                <div class="modal-title" id="tituloModalAviso">Mensaje del Administrador (Admin)</div>
                <button type="button" class="modal-close" onclick="cerrarModal('modalAviso')">&times;</button>
            </div>
            <form id="formAviso" novalidate>
                <div class="modal-body">
                    <div id="avisoAlert" class="alert-box"></div>
                    <input type="hidden" name="_token" value="{{ csrf_token() }}">
                    <input type="hidden" name="accion" value="guardar_aviso">

                    <div class="form-group">
                        <label for="inpAvisoTitulo" class="form-label">Título del Comunicado</label>
                        <input type="text" id="inpAvisoTitulo" name="titulo" class="form-control no-left-icon" value="{{ $aviso['titulo'] }}" required>
                    </div>

                    <div class="form-group">
                        <label for="inpAvisoMensaje" class="form-label">Mensaje</label>
                        <textarea id="inpAvisoMensaje" name="mensaje" class="form-control" required>{{ $aviso['mensaje'] }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="inpAvisoFirma" class="form-label">Firma / Remitente</label>
                        <input type="text" id="inpAvisoFirma" name="firma" class="form-control no-left-icon" value="{{ $aviso['firma'] }}">
                    </div>

                    <label class="checkbox-inline">
                        <input type="checkbox" id="inpAvisoActivo" name="activo" value="1" {{ !empty($aviso['activo']) ? 'checked' : '' }}>
                        <span>Mostrar comunicado activo en la pantalla de inicio de sesión</span>
                    </label>

                    <div class="divider-label">Autorización de Administrador</div>
                    <div class="form-row-2">
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="inpAdminUser" class="form-label">Usuario Administrador</label>
                            <input type="text" id="inpAdminUser" name="admin_usuario" class="form-control no-left-icon" placeholder="Usuario admin" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="inpAdminPass" class="form-label">Contraseña</label>
                            <input type="password" id="inpAdminPass" name="admin_password" class="form-control no-left-icon" placeholder="••••••••" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="cerrarModal('modalAviso')">Cancelar</button>
                    <button type="submit" class="btn-primary-sm" id="btnGuardarAviso">Guardar y Publicar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: INFORMACIÓN DE DOCUMENTOS ================= -->
    <div class="modal-backdrop" id="modalDocumento" aria-hidden="true">
        <div class="modal-dialog" role="dialog" aria-modal="true" style="max-width:430px;">
            <div class="modal-header">
                <div class="modal-title" id="tituloModalDoc">Documento Institucional</div>
                <button type="button" class="modal-close" onclick="cerrarModal('modalDocumento')">&times;</button>
            </div>
            <div class="modal-body">
                <p id="textoModalDoc" style="font-size:13px;color:#334155;line-height:1.6;"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-primary-sm" onclick="cerrarModal('modalDocumento')">Entendido</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var lapsosPorEjercicio = {!! json_encode($lapsosPorEjercicio) !!};
            var ejercicioActual = {{ (int) $ejercicioActual }};

            /* Dropdowns barra superior */
            var dropdowns = document.querySelectorAll('[data-dropdown]');
            function cerrarDropdowns(excepto) {
                for (var i = 0; i < dropdowns.length; i++) {
                    if (dropdowns[i] !== excepto) {
                        dropdowns[i].classList.remove('open');
                    }
                }
            }

            for (var i = 0; i < dropdowns.length; i++) {
                (function (dd) {
                    var btn = dd.querySelector('[data-dropdown-toggle]');
                    if (btn) {
                        btn.addEventListener('click', function (e) {
                            e.stopPropagation();
                            var abierto = dd.classList.contains('open');
                            cerrarDropdowns(dd);
                            if (!abierto) {
                                dd.classList.add('open');
                            } else {
                                dd.classList.remove('open');
                            }
                        });
                    }
                })(dropdowns[i]);
            }

            document.addEventListener('click', function () {
                cerrarDropdowns(null);
            });

            /* Periodos dinámicos por Ejercicio */
            function renderizarPeriodos(ef) {
                var menu = document.getElementById('menuPeriodos');
                var lbl = document.getElementById('lblPeriodo');
                var lista = lapsosPorEjercicio[String(ef)] || [];
                menu.innerHTML = '<div class="dropdown-header">Periodos del Ejercicio ' + ef + '</div>';

                if (!lista.length) {
                    lbl.textContent = 'Periodo: Sin periodo activo';
                    var emptyItem = document.createElement('div');
                    emptyItem.className = 'dropdown-item';
                    emptyItem.style.color = '#94a3b8';
                    emptyItem.style.cursor = 'default';
                    emptyItem.textContent = 'No hay periodos registrados';
                    menu.appendChild(emptyItem);
                    return;
                }

                var ultimo = lista[lista.length - 1];
                lbl.textContent = 'Periodo: ' + ultimo.de_lapso;

                for (var j = 0; j < lista.length; j++) {
                    (function (lap, esUltimo) {
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'dropdown-item' + (esUltimo ? ' active' : '');
                        btn.innerHTML = '<span>' + lap.de_lapso + '</span>'
                            + (lap.fe_inicio && lap.fe_fin ? '<small>' + lap.fe_inicio.substr(5, 5) + ' / ' + lap.fe_fin.substr(5, 5) + '</small>' : '');
                        btn.addEventListener('click', function () {
                            lbl.textContent = 'Periodo: ' + lap.de_lapso;
                            var items = menu.querySelectorAll('.dropdown-item');
                            for (var k = 0; k < items.length; k++) {
                                items[k].classList.remove('active');
                            }
                            btn.classList.add('active');
                            cerrarDropdowns(null);
                        });
                        menu.appendChild(btn);
                    })(lista[j], j === lista.length - 1);
                }
            }

            window.seleccionarEjercicio = function (ef) {
                ejercicioActual = ef;
                document.getElementById('lblEjercicio').textContent = 'Ejercicio ' + ef;
                var items = document.querySelectorAll('#menuEjercicios .dropdown-item');
                for (var i = 0; i < items.length; i++) {
                    items[i].classList.toggle('active', String(items[i].getAttribute('data-ejercicio')) === String(ef));
                }
                renderizarPeriodos(ef);
                cerrarDropdowns(null);
            };

            renderizarPeriodos(ejercicioActual);

            /* Mostrar / Ocultar Contraseña */
            var btnToggle = document.getElementById('btnTogglePass');
            var inpPass = document.getElementById('password');
            var eyeOpen = document.getElementById('iconEyeOpen');
            var eyeClosed = document.getElementById('iconEyeClosed');
            if (btnToggle && inpPass) {
                btnToggle.addEventListener('click', function () {
                    var visible = inpPass.type === 'text';
                    inpPass.type = visible ? 'password' : 'text';
                    eyeOpen.style.display = visible ? '' : 'none';
                    eyeClosed.style.display = visible ? 'none' : '';
                });
            }

            /* Helpers de Alertas y Modales */
            function mostrarAlerta(id, tipo, mensajeHtml) {
                var el = document.getElementById(id);
                el.className = 'alert-box show ' + tipo;
                el.innerHTML = mensajeHtml;
            }

            function ocultarAlerta(id) {
                var el = document.getElementById(id);
                el.className = 'alert-box';
                el.innerHTML = '';
            }

            window.abrirModalRecuperar = function () {
                ocultarAlerta('recuperarAlert');
                document.getElementById('formRecuperar').reset();
                document.getElementById('modalRecuperar').classList.add('open');
                setTimeout(function () { document.getElementById('rec_usuario').focus(); }, 100);
            };

            window.abrirModalAviso = function () {
                ocultarAlerta('avisoAlert');
                document.getElementById('inpAdminPass').value = '';
                document.getElementById('modalAviso').classList.add('open');
            };

            window.mostrarInfoDocumento = function (nombre, carpeta) {
                cerrarDropdowns(null);
                document.getElementById('tituloModalDoc').textContent = nombre;
                document.getElementById('textoModalDoc').innerHTML =
                    'El documento <strong>' + nombre + '</strong> aún no ha sido cargado en el servidor.<br><br>'
                    + 'Para habilitar su descarga directa, coloque el archivo PDF dentro de la carpeta <code>public/documentos/' + carpeta + '/</code>.';
                document.getElementById('modalDocumento').classList.add('open');
            };

            window.cerrarModal = function (id) {
                document.getElementById(id).classList.remove('open');
            };

            var backdrops = document.querySelectorAll('.modal-backdrop');
            for (var b = 0; b < backdrops.length; b++) {
                (function (bd) {
                    bd.addEventListener('click', function (e) {
                        if (e.target === bd) {
                            bd.classList.remove('open');
                        }
                    });
                })(backdrops[b]);
            }

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    cerrarDropdowns(null);
                    for (var m = 0; m < backdrops.length; m++) {
                        backdrops[m].classList.remove('open');
                    }
                }
            });

            /* Helper AJAX compatible */
            function postForm(url, formEl, onDone, onFail) {
                var fd = new FormData(formEl);
                var xhr = new XMLHttpRequest();
                xhr.open('POST', url, true);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.onreadystatechange = function () {
                    if (xhr.readyState === 4) {
                        var data = null;
                        try {
                            data = JSON.parse(xhr.responseText);
                        } catch (err) {
                            data = null;
                        }
                        if (xhr.status >= 200 && xhr.status < 300 && data) {
                            onDone(data, xhr.status);
                        } else {
                            onFail(data, xhr.status);
                        }
                    }
                };
                xhr.onerror = function () {
                    onFail(null, 0);
                };
                xhr.send(fd);
            }

            function extraerMensajesError(data, fallback) {
                if (!data) return fallback;
                if (typeof data.msg === 'string' && data.msg) return data.msg;
                if (data.msg && typeof data.msg === 'object') {
                    var partes = [];
                    for (var k in data.msg) {
                        if (Object.prototype.hasOwnProperty.call(data.msg, k)) {
                            var v = data.msg[k];
                            partes.push(Array.isArray(v) ? v.join('<br>') : v);
                        }
                    }
                    if (partes.length) return partes.join('<br>');
                }
                if (typeof data === 'object') {
                    var lista = [];
                    for (var f in data) {
                        if (Object.prototype.hasOwnProperty.call(data, f) && Array.isArray(data[f])) {
                            lista.push(data[f].join('<br>'));
                        }
                    }
                    if (lista.length) return lista.join('<br>');
                }
                return fallback;
            }

            /* Submit Login */
            var loginForm = document.getElementById('loginForm');
            var btnEntrar = document.getElementById('btnEntrar');
            var txtEntrar = document.getElementById('txtEntrar');
            var iconKey = document.getElementById('iconKey');

            loginForm.addEventListener('submit', function (e) {
                e.preventDefault();
                ocultarAlerta('loginAlert');

                var userVal = document.getElementById('usuario').value.trim();
                var passVal = document.getElementById('password').value;
                if (!userVal || !passVal) {
                    mostrarAlerta('loginAlert', 'error', 'Debe ingresar su nombre de usuario y contraseña.');
                    if (!userVal) {
                        document.getElementById('usuario').focus();
                    } else {
                        document.getElementById('password').focus();
                    }
                    return;
                }

                btnEntrar.disabled = true;
                iconKey.style.display = 'none';
                var sp = document.createElement('span');
                sp.className = 'spinner';
                sp.id = 'loginSpinner';
                btnEntrar.insertBefore(sp, txtEntrar);
                txtEntrar.textContent = 'Validando...';

                postForm('{{ URL::to("autenticar") }}', loginForm, function (data) {
                    if (data.success) {
                        mostrarAlerta('loginAlert', 'success', 'Iniciando sesión, por favor espere...');
                        window.location.href = data.url || '{{ URL::to("ejercicio") }}';
                    } else {
                        restaurarBotonLogin();
                        mostrarAlerta('loginAlert', 'error', extraerMensajesError(data, 'Las credenciales introducidas no son válidas.'));
                    }
                }, function (data, status) {
                    restaurarBotonLogin();
                    if (status === 422) {
                        mostrarAlerta('loginAlert', 'error', extraerMensajesError(data, 'Verifique su usuario y contraseña.'));
                    } else if (status === 419 || status === 500) {
                        mostrarAlerta('loginAlert', 'error', 'Error durante el proceso de validación. Recargue la página o consulte al administrador del sistema.');
                    } else {
                        mostrarAlerta('loginAlert', 'error', 'No se pudo conectar con el servidor. Intente nuevamente.');
                    }
                });
            });

            function restaurarBotonLogin() {
                btnEntrar.disabled = false;
                var sp = document.getElementById('loginSpinner');
                if (sp && sp.parentNode) sp.parentNode.removeChild(sp);
                iconKey.style.display = '';
                txtEntrar.textContent = 'Entrar al Sistema';
            }

            /* Submit Restablecer Contraseña */
            var formRec = document.getElementById('formRecuperar');
            var btnRec = document.getElementById('btnEnviarRecuperar');
            formRec.addEventListener('submit', function (e) {
                e.preventDefault();
                ocultarAlerta('recuperarAlert');

                var u = document.getElementById('rec_usuario').value.trim();
                var c = document.getElementById('rec_correo').value.trim();
                if (!u || !c) {
                    mostrarAlerta('recuperarAlert', 'error', 'Debe ingresar su usuario y correo electrónico.');
                    return;
                }

                btnRec.disabled = true;
                btnRec.textContent = 'Enviando...';

                postForm('{{ URL::to("autenticar/recuperar") }}', formRec, function (data) {
                    btnRec.disabled = false;
                    btnRec.textContent = 'Enviar';
                    if (data.success === true || data.success === 'true') {
                        mostrarAlerta('recuperarAlert', 'success', 'Contraseña enviada con éxito al correo registrado.');
                        setTimeout(function () { cerrarModal('modalRecuperar'); }, 1800);
                    } else {
                        mostrarAlerta('recuperarAlert', 'error', extraerMensajesError(data, 'No se pudo procesar la solicitud.'));
                    }
                }, function (data) {
                    btnRec.disabled = false;
                    btnRec.textContent = 'Enviar';
                    mostrarAlerta('recuperarAlert', 'error', extraerMensajesError(data, 'Error durante el proceso. Consulte al administrador del sistema.'));
                });
            });

            /* Carrusel de imágenes de fondo */
            var bgSlides = document.querySelectorAll('#bgCarousel .bg-slide');
            var bgDots = document.querySelectorAll('#carouselDots .carousel-dot');
            var slideActual = 0;
            var timerCarrusel = null;

            function irASlide(indice) {
                if (!bgSlides.length) { return; }
                var total = bgSlides.length;
                var nuevo = ((indice % total) + total) % total;
                for (var s = 0; s < total; s++) {
                    bgSlides[s].classList.toggle('active', s === nuevo);
                    if (bgDots[s]) {
                        bgDots[s].classList.toggle('active', s === nuevo);
                    }
                }
                slideActual = nuevo;
            }

            function iniciarCarrusel() {
                if (timerCarrusel) { clearInterval(timerCarrusel); }
                if (bgSlides.length > 1) {
                    timerCarrusel = setInterval(function () {
                        irASlide(slideActual + 1);
                    }, 5000);
                }
            }

            for (var d = 0; d < bgDots.length; d++) {
                (function (dot) {
                    dot.addEventListener('click', function () {
                        var idx = parseInt(dot.getAttribute('data-slide-index'), 10) || 0;
                        irASlide(idx);
                        iniciarCarrusel();
                    });
                })(bgDots[d]);
            }

            iniciarCarrusel();

            /* Submit Mensaje del Administrador */
            var formAviso = document.getElementById('formAviso');
            var btnAviso = document.getElementById('btnGuardarAviso');
            formAviso.addEventListener('submit', function (e) {
                e.preventDefault();
                ocultarAlerta('avisoAlert');

                btnAviso.disabled = true;
                btnAviso.textContent = 'Publicando...';

                postForm('{{ URL::to("autenticar/recuperar") }}', formAviso, function (data) {
                    btnAviso.disabled = false;
                    btnAviso.textContent = 'Guardar y Publicar';
                    if (data.success) {
                        var av = data.aviso || {};
                        document.getElementById('avisoTitulo').textContent = av.titulo || '';
                        document.getElementById('avisoMensaje').textContent = av.mensaje || '';
                        document.getElementById('avisoFirma').textContent = av.firma || '';
                        document.getElementById('avisoActualizado').textContent = 'Última actualización: ' + (av.actualizado || '');
                        var pill = document.getElementById('avisoEstadoPill');
                        var card = document.getElementById('tarjetaAviso');
                        if (av.activo) {
                            pill.textContent = 'PUBLICADO POR ADMINISTRADOR • ACTIVO';
                            pill.classList.remove('inactive');
                            card.style.display = '';
                        } else {
                            pill.textContent = 'BORRADOR • INACTIVO';
                            pill.classList.add('inactive');
                            card.style.display = 'none';
                        }
                        mostrarAlerta('avisoAlert', 'success', data.msg || 'Comunicado actualizado.');
                        setTimeout(function () { cerrarModal('modalAviso'); }, 1100);
                    } else {
                        mostrarAlerta('avisoAlert', 'error', extraerMensajesError(data, 'No se pudo actualizar el comunicado.'));
                    }
                }, function (data) {
                    btnAviso.disabled = false;
                    btnAviso.textContent = 'Guardar y Publicar';
                    mostrarAlerta('avisoAlert', 'error', extraerMensajesError(data, 'Error al comunicarse con el servidor.'));
                });
            });
        })();
    </script>
</body>
</html>
