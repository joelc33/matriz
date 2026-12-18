<style type="text/css">
#header {
    height: 100%;
    background: #ffffff;
    overflow: hidden;
}
.app-topbar {
    height: 100%;
    background: #ffffff;
    border-bottom: 1px solid #e2eaf4;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
    padding: 6px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-sizing: border-box;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
}
.app-topbar-brand {
    display: flex;
    align-items: center;
    gap: 14px;
    min-width: 0;
}
.app-topbar-logo {
    height: 114px;
    width: auto;
    object-fit: contain;
    flex-shrink: 0;
    margin: -18px -12px;
}
.app-topbar-titles {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.app-topbar-title {
    font-size: 18px;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.25;
    white-space: nowrap;
}
.app-topbar-subtitle {
    font-size: 12.5px;
    color: #64748b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.app-db-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 10px;
    border-radius: 999px;
    width: fit-content;
    margin-top: 2px;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #d1fae5;
}
.app-db-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #34d399;
    box-shadow: 0 0 0 2px rgba(52, 211, 153, 0.25);
}
.app-topbar-right {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-shrink: 0;
}
.app-ef-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 32px;
    padding: 0 13px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: #1d4ed8;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    white-space: nowrap;
}
</style>
<div id="header">
    <div class="app-topbar">
        <div class="app-topbar-brand">
            <img src="{{ asset('images/cintillo_sistema_derecha.png') }}" alt="Gobernación Bolivariana del Zulia" class="app-topbar-logo">
            <div class="app-topbar-titles">
                <div class="app-topbar-title">Sistema de Seguimiento y POA - Presupuesto de la Gobernación del Estado Zulia</div>
                <div class="app-topbar-subtitle">Gobierno Digital del Estado Zulia &bull; Plataforma de Gestión Transparente y Eficiente</div>
                <div class="app-db-badge">
                    <span class="app-db-dot"></span>
                    <span>Base de Datos en vivo</span>
                </div>
            </div>
        </div>
        @if(Session::has('ejercicio'))
        <div class="app-topbar-right">
            <span class="app-ef-pill">Ejercicio {{ Session::get('ejercicio') }}</span>
        </div>
        @endif
    </div>
</div>
<div id="loading-mask" style=""></div>
<div id="loading">
  <div class="loading-indicator">
  <img src="{{ asset('/images/32x32/blue-loading.gif') }}" width="32" height="32" style="margin-right:2px; padding-left:20px; float:left;vertical-align:top;"/>
   ..::PLANIFICACION Y FORMULACION PRESUPUESTARIA - ZULIA::..<br />
  <span id="loading-msg">Cargando...</span>
    </div>
</div>
