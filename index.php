<?php
header("X-Frame-Options: SAMEORIGIN");
header("X-Content-Type-Options: nosniff");
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>VisionPrice | Comparador Inteligente de Tecnología</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
<style>
  :root {
    --bg-color: #0f1115;
    --surface-color: #1c1f26;
    --surface-hover: #242832;
    --border-color: #2e3340;
    --text-primary: #f0f2f5;
    --text-secondary: #9ca3af;
    --accent-color: #3b82f6;
    --success-color: #10b981;
    --danger-color: #ef4444;
    --font-sans: 'Inter', sans-serif;
    --font-mono: 'JetBrains Mono', monospace;
    --radius: 16px;
  }

  * { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    background-color: var(--bg-color);
    color: var(--text-primary);
    font-family: var(--font-sans);
    line-height: 1.6;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2.5rem 1.5rem;
  }

  .container {
    width: 100%;
    max-width: 1050px;
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  header { text-align: center; margin-bottom: 2.2rem; }
  h1 { font-size: 3rem; font-weight: 700; letter-spacing: -1px; }
  h1 span { color: var(--accent-color); }
  .subtitle { color: var(--text-secondary); font-size: 1.15rem; margin-top: 0.4rem; }

  .tabs {
    display: flex; gap: 0.6rem; margin-bottom: 2rem;
    background: var(--surface-color); padding: 0.45rem;
    border-radius: 12px; border: 1px solid var(--border-color);
  }
  .tab-btn {
    background: transparent; border: none; color: var(--text-secondary);
    padding: 0.75rem 1.8rem; border-radius: 8px; font-family: var(--font-sans);
    font-size: 0.98rem; font-weight: 600; cursor: pointer; transition: all 0.2s;
  }
  .tab-btn:hover { color: var(--text-primary); }
  .tab-btn.active { background: var(--accent-color); color: #fff; }
  .tab-panel { display: none; width: 100%; }
  .tab-panel.active { display: block; animation: fadeIn 0.25s ease; }
  @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

  .search-form {
    display: flex; gap: 0.8rem; max-width: 800px; margin: 0 auto 1.5rem auto;
    background: var(--surface-color); border: 1px solid var(--border-color);
    padding: 0.6rem; border-radius: var(--radius); width: 100%;
  }
  .search-form input {
    flex: 1; background: transparent; border: none; color: var(--text-primary);
    padding: 0.9rem 1.2rem; font-size: 1.15rem; outline: none; font-family: var(--font-sans);
  }
  .search-form button {
    background: var(--text-primary); color: var(--bg-color); border: none;
    padding: 0 2rem; border-radius: 10px; font-weight: 700; font-family: var(--font-sans);
    font-size: 1.05rem; cursor: pointer; transition: opacity 0.2s;
  }
  .search-form button:hover { opacity: 0.9; }
  .search-form button:disabled { opacity: 0.5; cursor: not-allowed; }

  .upload-zone {
    width: 100%; max-width: 800px; margin: 0 auto 1.2rem auto; padding: 3.2rem 1rem;
    border: 2px dashed var(--border-color); border-radius: var(--radius);
    text-align: center; font-size: 1.1rem; color: var(--text-secondary);
    cursor: pointer; transition: all 0.2s;
  }
  .upload-zone:hover, .upload-zone.dragover {
    border-color: var(--accent-color);
    background: rgba(59, 130, 246, 0.08);
    color: var(--text-primary);
  }

  .actions-row { display: flex; justify-content: center; gap: 1rem; margin-bottom: 1.5rem; }
  .btn-secondary {
    background: var(--surface-color); border: 1px solid var(--border-color); color: var(--text-primary);
    padding: 0.75rem 1.4rem; border-radius: 8px; font-size: 0.95rem; font-family: var(--font-sans);
    cursor: pointer; transition: background 0.2s;
  }
  .btn-secondary:hover { background: var(--surface-hover); }

  .preview-wrap { display: none; text-align: center; margin-bottom: 1.5rem; }
  .canvas-holder {
    position: relative; display: inline-block; max-width: 100%;
    border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border-color);
  }
  #previewCanvas {
    display: block; max-width: 100%; max-height: 380px; width: auto; height: auto;
  }
  .btn-detect {
    background: var(--accent-color); color: #fff; border: none; padding: 1rem 2.2rem;
    border-radius: 10px; font-size: 1.05rem; font-weight: 600; margin-top: 1rem;
    cursor: pointer; display: none; transition: background 0.2s;
  }
  .btn-detect:hover { background: #2563eb; }
  .btn-detect:disabled { opacity: 0.6; cursor: wait; }

  #loading {
    display: none; text-align: center; font-family: var(--font-mono);
    color: var(--accent-color); font-size: 1.05rem; padding: 1.8rem;
  }
  #error {
    display: none; background: rgba(239, 68, 68, 0.1); border: 1px solid var(--danger-color);
    padding: 1rem 1.2rem; border-radius: 10px; color: var(--danger-color);
    margin: 1rem 0 1.5rem 0; text-align: center; font-size: 1rem; width: 100%; max-width: 800px;
  }

  /* Resumen estadístico y recomendación */
  #recommendationCard {
    display: none; background: var(--surface-color); border: 1px solid var(--border-color);
    padding: 1.4rem 1.6rem; border-radius: var(--radius); margin-top: 1rem; margin-bottom: 1.5rem;
    width: 100%; text-align: center;
  }
  .rec-title { font-size: 0.8rem; font-weight: 600; text-transform: uppercase; color: var(--text-secondary); margin-bottom: 0.4rem; letter-spacing: 1px; }
  .rec-body { font-size: 1.2rem; margin-bottom: 1rem; }
  .rec-price { font-family: var(--font-mono); color: var(--success-color); font-weight: 700; }

  .stats-row {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 0.8rem; border-top: 1px solid var(--border-color); padding-top: 1rem;
  }
  .stat-item { background: rgba(255,255,255,0.03); padding: 0.65rem; border-radius: 10px; }
  .stat-label { font-size: 0.75rem; color: var(--text-secondary); text-transform: uppercase; }
  .stat-val { font-family: var(--font-mono); font-size: 1.05rem; font-weight: 700; margin-top: 0.15rem; }

  /* Resultados */
  #results { display: none; width: 100%; text-align: left; }
  .results-header {
    display: flex; flex-wrap: wrap; gap: 1rem; justify-content: space-between; align-items: center;
    margin-bottom: 1.2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem;
  }
  .results-header h2 { font-size: 1.3rem; font-weight: 600; }
  .results-controls { display: flex; gap: 0.6rem; align-items: center; }
  .filter-select {
    background: var(--surface-color); color: var(--text-primary); border: 1px solid var(--border-color);
    padding: 0.45rem 0.8rem; border-radius: 8px; font-family: var(--font-sans); font-size: 0.9rem; outline: none;
  }

  .cards-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: 1.2rem; }
  .card {
    background: var(--surface-color); border: 1px solid var(--border-color); border-radius: var(--radius);
    padding: 1.4rem; display: flex; flex-direction: column; justify-content: space-between;
    transition: transform 0.2s, border-color 0.2s;
  }
  .card:hover { transform: translateY(-3px); border-color: #555; }
  .card.best { border-color: var(--success-color); box-shadow: 0 0 16px rgba(16, 185, 129, 0.12); }

  .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.9rem; }
  .tienda-tag { font-family: var(--font-mono); font-size: 0.8rem; padding: 0.2rem 0.6rem; background: rgba(255,255,255,0.06); border-radius: 4px; text-transform: uppercase; }
  .badge-best { font-size: 0.72rem; font-weight: 700; color: var(--success-color); border: 1px solid var(--success-color); padding: 0.1rem 0.45rem; border-radius: 4px; }

  .card-title { font-size: 0.98rem; font-weight: 500; line-height: 1.4; margin-bottom: 1.3rem; color: #fff; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
  .card-footer { display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--border-color); padding-top: 0.95rem; margin-top: auto; }
  .precio { font-family: var(--font-mono); font-weight: 700; font-size: 1.25rem; }
  .precio-minimo { color: var(--success-color); }

  .btn-link { font-size: 0.88rem; font-weight: 600; color: var(--accent-color); text-decoration: none; padding: 0.45rem 0.95rem; border: 1px solid var(--accent-color); border-radius: 6px; transition: all 0.2s; }
  .btn-link:hover { background: var(--accent-color); color: #fff; }

  .det-panel-box {
    display: none; width: 100%; max-width: 800px; margin: 0 auto 1.5rem auto;
    padding: 1rem 1.2rem; background: var(--surface-color); border: 1px solid var(--border-color);
    border-radius: 12px; text-align: center;
  }
  .det-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 0.5rem; margin-top: 0.6rem; }
  .det-chip {
    background: rgba(59, 130, 246, 0.12); border: 1px solid var(--accent-color); color: var(--accent-color);
    padding: 0.45rem 0.95rem; border-radius: 8px; font-size: 0.9rem; font-family: var(--font-mono);
    cursor: pointer; transition: background 0.2s;
  }
  .det-chip:hover, .det-chip.active { background: var(--accent-color); color: #fff; }

  .feedback-box {
    display: none; max-width: 800px; width: 100%; margin: 1rem auto 1.5rem auto; padding: 1.5rem;
    border: 1px solid var(--border-color); background: var(--surface-color); border-radius: var(--radius); text-align: center;
  }
  .feedback-box p { font-size: 0.95rem; color: var(--text-secondary); margin-bottom: 0.9rem; }
  .feedback-row { display: flex; gap: 0.6rem; justify-content: center; flex-wrap: wrap; }
  .feedback-box input {
    background: var(--bg-color); border: 1px solid var(--border-color); color: #fff;
    padding: 0.75rem 1rem; border-radius: 8px; min-width: 260px; flex: 1; max-width: 420px;
    outline: none; font-family: var(--font-sans); font-size: 0.98rem;
  }
  .feedback-box button {
    background: var(--success-color); color: #fff; border: none; padding: 0.75rem 1.4rem;
    border-radius: 8px; font-weight: 600; font-size: 0.98rem; cursor: pointer;
  }
</style>
</head>
<body>

<div class="container">
  <header>
    <h1>Vision<span>Price</span></h1>
    <p class="subtitle">Detección con Visión Artificial (YOLO) y Comparador Multi-Tienda en Tiempo Real</p>
  </header>

  <div class="tabs">
    <button class="tab-btn active" data-tab="tab-texto">Búsqueda por Texto</button>
    <button class="tab-btn" data-tab="tab-imagen">Escanear Imagen (IA)</button>
  </div>

  <!-- Pestaña Búsqueda por Texto -->
  <div id="tab-texto" class="tab-panel active">
    <form class="search-form" id="searchForm">
      <input type="text" id="termino" placeholder="Ej: Mouse Logitech, Laptop Lenovo, Trípode, Audífonos..." required autofocus maxlength="100">
      <button type="submit" id="btnBuscar">Buscar</button>
    </form>
  </div>

  <!-- Pestaña Escanear Imagen -->
  <div id="tab-imagen" class="tab-panel">
    <div class="upload-zone" id="uploadZone">
      <div>Haz clic aquí o arrastra una foto del producto (JPG, PNG, WEBP)</div>
    </div>
    <input type="file" id="fileInput" accept="image/*" style="display:none">

    <div class="actions-row">
      <button class="btn-secondary" type="button" id="btnSeleccionar">Subir Imagen</button>
      <button class="btn-secondary" type="button" id="btnAbrirCamara">Usar Cámara</button>
    </div>

    <div class="preview-wrap" id="previewWrap">
      <div class="canvas-holder">
        <canvas id="previewCanvas"></canvas>
      </div>
      <br>
      <button class="btn-detect" type="button" id="btnDetectar">Escanear con IA (YOLO)</button>
    </div>

    <div class="feedback-box" id="feedbackBox">
      <p style="color: var(--danger-color); font-weight: 600; margin-bottom: 0.4rem;">
        Este objeto aún no está en las clases entrenadas del modelo o la confianza es baja.
      </p>
      <p>Escribe qué producto es para comparar su precio ahora mismo y guardar la foto para reentrenamiento:</p>
      <div class="feedback-row">
        <input type="text" id="manualTerm" placeholder="Ej: tripode, mando, monitor...">
        <button type="button" id="btnManualSearch">Buscar y Guardar</button>
      </div>
    </div>

    <div id="cameraWrap" style="display:none; text-align:center; margin-bottom:1.5rem;">
      <video id="cameraPreview" autoplay playsinline style="max-width:100%; max-height:380px; border-radius:var(--radius); border: 1px solid var(--border-color);"></video>
      <div class="actions-row" style="margin-top:1rem;">
        <button class="btn-secondary" type="button" id="btnCapturar">Capturar Foto</button>
        <button class="btn-secondary" type="button" id="btnCerrarCamara">Cancelar</button>
      </div>
    </div>
  </div>

  <!-- Panel persistente de salida del modelo YOLO -->
  <div class="det-panel-box" id="deteccionPanel">
    <div style="color:var(--text-secondary); font-size:0.9rem;">
      Salida del Modelo YOLO (haz clic en una detección para comparar precios):
    </div>
    <div class="det-list" id="deteccionList"></div>
  </div>

  <div id="loading">Consultando tiendas en tiempo real... Por favor espera.</div>
  <div id="error"></div>
  <div id="recommendationCard"></div>

  <div id="results">
    <div class="results-header">
      <h2>Resultados para: <span id="terminoMostrado" style="color:var(--accent-color);"></span></h2>
      <div class="results-controls">
        <select id="filtroTienda" class="filter-select">
          <option value="TODAS">Todas las tiendas</option>
        </select>
        <span id="totalResultados" style="color:var(--text-secondary); font-size:0.92rem;">0 ofertas</span>
      </div>
    </div>
    <div class="cards-grid" id="cardsContainer"></div>
  </div>
</div>

<script>
const searchForm = document.getElementById('searchForm');
const btnBuscar = document.getElementById('btnBuscar');
const loading = document.getElementById('loading');
const errorDiv = document.getElementById('error');
const resultsDiv = document.getElementById('results');
const recCard = document.getElementById('recommendationCard');
const filtroTienda = document.getElementById('filtroTienda');

let ultimosResultados = [];
let ultimoTermino = '';

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function formatoPEN(valor) {
  return new Intl.NumberFormat('es-PE', { style: 'currency', currency: 'PEN' }).format(valor);
}

// Pestañas
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById(btn.dataset.tab).classList.add('active');
    if (btn.dataset.tab !== 'tab-imagen') cerrarCamara();
  });
});

// Búsqueda de precios (reutilizable desde texto o desde YOLO)
async function ejecutarBusquedaPrecios(termino) {
  const limpio = termino.trim();
  if (!limpio) return;

  document.getElementById('termino').value = limpio;
  loading.style.display = 'block';
  errorDiv.style.display = 'none';
  resultsDiv.style.display = 'none';
  recCard.style.display = 'none';
  btnBuscar.disabled = true;
  btnBuscar.textContent = '...';

  try {
    const fd = new FormData();
    fd.append('termino', limpio);
    const res = await fetch('buscar.php', { method: 'POST', body: fd });
    const txt = await res.text();

    let data;
    try { data = JSON.parse(txt); }
    catch { throw new Error('Respuesta inválida del servidor.'); }

    if (data.error) throw new Error(data.error);
    if (!data.exito || !data.resultados || data.resultados.length === 0) {
      errorDiv.textContent = `No se encontraron ofertas relevantes para "${limpio}".`;
      errorDiv.style.display = 'block';
      return;
    }
    prepararResultados(data, limpio);
  } catch (err) {
    errorDiv.textContent = 'Error: ' + err.message;
    errorDiv.style.display = 'block';
  } finally {
    loading.style.display = 'none';
    btnBuscar.disabled = false;
    btnBuscar.textContent = 'Buscar';
  }
}

searchForm.addEventListener('submit', e => {
  e.preventDefault();
  ejecutarBusquedaPrecios(document.getElementById('termino').value);
});

filtroTienda.addEventListener('change', () => pintarTarjetas());

function prepararResultados(data, term) {
  // Solo conservamos ofertas con enlace válido (el backend ya filtra relevancia y accesorios)
  const validos = (data.resultados || []).filter(item => item.url && item.url.startsWith('http'));

  if (validos.length === 0) {
    errorDiv.textContent = 'No se encontraron ofertas con enlaces válidos.';
    errorDiv.style.display = 'block';
    return;
  }

  ultimosResultados = validos;
  ultimoTermino = data.termino || term;

  // Poblar selector de tiendas
  const tiendas = [...new Set(validos.map(i => i.tienda))].sort();
  filtroTienda.innerHTML = '<option value="TODAS">Todas las tiendas (' + tiendas.length + ')</option>';
  tiendas.forEach(t => {
    const opt = document.createElement('option');
    opt.value = t;
    opt.textContent = t;
    filtroTienda.appendChild(opt);
  });

  pintarTarjetas();
}

function pintarTarjetas() {
  const tiendaElegida = filtroTienda.value;
  const lista = tiendaElegida === 'TODAS'
    ? ultimosResultados
    : ultimosResultados.filter(i => i.tienda === tiendaElegida);

  document.getElementById('terminoMostrado').textContent = ultimoTermino;
  document.getElementById('totalResultados').textContent = lista.length + ' ofertas';

  const container = document.getElementById('cardsContainer');
  container.innerHTML = '';

  if (lista.length === 0) return;

  const precios = lista.map(i => i.precio);
  const precioMinimo = Math.min(...precios);
  const precioMaximo = Math.max(...precios);
  const precioPromedio = precios.reduce((a, b) => a + b, 0) / precios.length;
  const ahorroMax = Math.max(0, precioMaximo - precioMinimo);

  lista.forEach(item => {
    const card = document.createElement('div');
    const esMinimo = item.precio === precioMinimo;
    card.className = `card ${esMinimo ? 'best' : ''}`;

    const tituloSafe = escapeHtml(item.titulo);
    const tiendaSafe = escapeHtml(item.tienda);
    const urlSafe = escapeHtml(item.url);

    card.innerHTML = `
      <div>
        <div class="card-header">
          <span class="tienda-tag">${tiendaSafe}</span>
          ${esMinimo ? '<span class="badge-best">MEJOR PRECIO</span>' : ''}
        </div>
        <div class="card-title" title="${tituloSafe}">${tituloSafe}</div>
      </div>
      <div class="card-footer">
        <span class="precio ${esMinimo ? 'precio-minimo' : ''}">${formatoPEN(item.precio)}</span>
        <a href="${urlSafe}" target="_blank" rel="noopener noreferrer" class="btn-link">Ver oferta</a>
      </div>
    `;
    container.appendChild(card);
  });

  const mejor = lista[0];
  recCard.innerHTML = `
    <div class="rec-title">Análisis Comparativo</div>
    <div class="rec-body">
      Mejor oferta en <strong>${escapeHtml(mejor.tienda)}</strong> por <span class="rec-price">${formatoPEN(mejor.precio)}</span>
    </div>
    <div class="stats-row">
      <div class="stat-item">
        <div class="stat-label">Precio Mínimo</div>
        <div class="stat-val" style="color:var(--success-color);">${formatoPEN(precioMinimo)}</div>
      </div>
      <div class="stat-item">
        <div class="stat-label">Precio Promedio</div>
        <div class="stat-val">${formatoPEN(precioPromedio)}</div>
      </div>
      <div class="stat-item">
        <div class="stat-label">Ahorro Máximo</div>
        <div class="stat-val" style="color:var(--accent-color);">${formatoPEN(ahorroMax)}</div>
      </div>
    </div>
  `;

  recCard.style.display = 'block';
  resultsDiv.style.display = 'block';
  recCard.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

// ==========================================
// LÓGICA DE IMAGEN, BOUNDING BOXES Y CÁMARA
// ==========================================
const uploadZone = document.getElementById('uploadZone');
const fileInput = document.getElementById('fileInput');
const btnSeleccionar = document.getElementById('btnSeleccionar');
const btnAbrirCamara = document.getElementById('btnAbrirCamara');
const previewWrap = document.getElementById('previewWrap');
const previewCanvas = document.getElementById('previewCanvas');
const btnDetectar = document.getElementById('btnDetectar');
const feedbackBox = document.getElementById('feedbackBox');
const manualTerm = document.getElementById('manualTerm');
const btnManualSearch = document.getElementById('btnManualSearch');
const cameraWrap = document.getElementById('cameraWrap');
const cameraPreview = document.getElementById('cameraPreview');
const btnCapturar = document.getElementById('btnCapturar');
const btnCerrarCamara = document.getElementById('btnCerrarCamara');
const deteccionPanel = document.getElementById('deteccionPanel');
const deteccionList = document.getElementById('deteccionList');

let streamCamara = null;
let imagenSeleccionada = null;
let imagenObjetoActual = null;

uploadZone.addEventListener('click', () => fileInput.click());
btnSeleccionar.addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', e => { if (e.target.files.length) manejarImagen(e.target.files[0]); });

// Soporte real de Drag & Drop
['dragenter', 'dragover'].forEach(evt => {
  uploadZone.addEventListener(evt, e => {
    e.preventDefault();
    e.stopPropagation();
    uploadZone.classList.add('dragover');
  });
});
['dragleave', 'drop'].forEach(evt => {
  uploadZone.addEventListener(evt, e => {
    e.preventDefault();
    e.stopPropagation();
    uploadZone.classList.remove('dragover');
  });
});
uploadZone.addEventListener('drop', e => {
  if (e.dataTransfer.files && e.dataTransfer.files.length) {
    manejarImagen(e.dataTransfer.files[0]);
  }
});

function dibujarImagenYBoxes(dets = []) {
  if (!imagenObjetoActual) return;
  const ctx = previewCanvas.getContext('2d');
  previewCanvas.width = imagenObjetoActual.naturalWidth;
  previewCanvas.height = imagenObjetoActual.naturalHeight;
  ctx.drawImage(imagenObjetoActual, 0, 0);

  const grosor = Math.max(3, Math.round(previewCanvas.width / 220));
  const fontPx = Math.max(16, Math.round(previewCanvas.width / 28));
  ctx.lineWidth = grosor;
  ctx.font = `700 ${fontPx}px Inter, sans-serif`;

  dets.forEach(d => {
    if (!Array.isArray(d.bbox) || d.bbox.length < 4) return;
    const [x1, y1, x2, y2] = d.bbox;
    const w = x2 - x1;
    const h = y2 - y1;
    const etiqueta = `${d.clase} ${Math.round(d.confianza * 100)}%`;

    ctx.strokeStyle = '#10b981';
    ctx.strokeRect(x1, y1, w, h);

    const textW = ctx.measureText(etiqueta).width + 16;
    const textH = fontPx + 12;
    const boxY = Math.max(0, y1 - textH);
    ctx.fillStyle = '#10b981';
    ctx.fillRect(x1, boxY, textW, textH);
    ctx.fillStyle = '#0f1115';
    ctx.fillText(etiqueta, x1 + 8, boxY + fontPx + 2);
  });
}

function manejarImagen(file) {
  const extValida = /\.(jpe?g|png|webp|jfif)$/i.test(file.name || '');
  if (!file.type.startsWith('image/') && !extValida) {
    return alert('El archivo debe ser una imagen JPG, PNG, JFIF o WEBP.');
  }
  imagenSeleccionada = file;
  const reader = new FileReader();
  reader.onload = e => {
    const img = new Image();
    img.onload = () => {
      imagenObjetoActual = img;
      dibujarImagenYBoxes([]);
      previewWrap.style.display = 'block';
      btnDetectar.style.display = 'inline-block';
      feedbackBox.style.display = 'none';
      deteccionPanel.style.display = 'none';
      errorDiv.style.display = 'none';
    };
    img.src = e.target.result;
  };
  reader.readAsDataURL(file);
}

const TRADUCCION_YOLO = {
  'Audifonos': 'audifonos',
  'Camara': 'camara',
  'Cargador': 'cargador',
  'Laptop': 'laptop',
  'Mouse': 'mouse',
  'Parlante': 'parlante',
  'Smartphone': 'celular',
  'Smartwatch': 'smartwatch',
  'Tablet': 'tablet',
  'Teclado': 'teclado',
  'USB': 'memoria usb',
  'power bank': 'power bank',
  'Tripode': 'tripode',
  'tripode': 'tripode',
  'Nintendo Switch': 'nintendo switch',
  'enchufe': 'enchufe',
  'Mandos': 'mando',
  'RAM': 'memoria ram',
  'tarjeta de video': 'tarjeta de video',
  'Disco SSD': 'disco ssd',
  'Disco HDD': 'disco hdd',
  'COMPUTADORA': 'computadora'
};

btnDetectar.addEventListener('click', async () => {
  if (!imagenSeleccionada) return;
  btnDetectar.disabled = true;
  btnDetectar.textContent = 'Analizando imagen con YOLO...';
  deteccionPanel.style.display = 'none';
  errorDiv.style.display = 'none';
  feedbackBox.style.display = 'none';

  try {
    const fd = new FormData();
    fd.append('imagen', imagenSeleccionada);
    const res = await fetch('detectar.php', { method: 'POST', body: fd });
    const txt = await res.text();

    let data;
    try { data = JSON.parse(txt); }
    catch { throw new Error('Respuesta no válida del servidor de IA.'); }
    if (data.error) throw new Error(data.error);

    if (!data.exito || !data.detecciones || data.detecciones.length === 0) {
      dibujarImagenYBoxes([]);
      feedbackBox.style.display = 'block';
      manualTerm.focus();
      return;
    }

    const dets = [...data.detecciones].sort((a, b) => b.confianza - a.confianza);
    dibujarImagenYBoxes(dets);

    deteccionList.innerHTML = '';
    dets.forEach((d, idx) => {
      const chip = document.createElement('button');
      chip.className = 'det-chip' + (idx === 0 ? ' active' : '');
      chip.type = 'button';
      chip.textContent = `${d.clase} (${Math.round(d.confianza * 100)}%)`;
      chip.addEventListener('click', () => {
        document.querySelectorAll('.det-chip').forEach(c => c.classList.remove('active'));
        chip.classList.add('active');
        const query = TRADUCCION_YOLO[d.clase] || d.clase;
        ejecutarBusquedaPrecios(query);
      });
      deteccionList.appendChild(chip);
    });

    deteccionPanel.style.display = 'block';
    const mejorClase = TRADUCCION_YOLO[dets[0].clase] || dets[0].clase;
    ejecutarBusquedaPrecios(mejorClase);
  } catch (err) {
    errorDiv.textContent = 'Error al detectar: ' + err.message;
    errorDiv.style.display = 'block';
    feedbackBox.style.display = 'block';
  } finally {
    btnDetectar.disabled = false;
    btnDetectar.textContent = 'Escanear con IA (YOLO)';
  }
});

btnManualSearch.addEventListener('click', async () => {
  const term = manualTerm.value.trim().toLowerCase();
  if (!term) return alert('Escribe qué producto es.');

  btnManualSearch.textContent = 'Guardando...';
  btnManualSearch.disabled = true;
  try {
    if (imagenSeleccionada) {
      const fd = new FormData();
      fd.append('imagen_feedback', imagenSeleccionada);
      fd.append('clase', term);
      await fetch('feedback.php', { method: 'POST', body: fd });
    }
    feedbackBox.style.display = 'none';
    await ejecutarBusquedaPrecios(term);
  } catch (err) {
    alert('Error al guardar: ' + err.message);
  } finally {
    btnManualSearch.textContent = 'Buscar y Guardar';
    btnManualSearch.disabled = false;
  }
});

btnAbrirCamara.addEventListener('click', async () => {
  try {
    streamCamara = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
    cameraPreview.srcObject = streamCamara;
    cameraWrap.style.display = 'block';
    previewWrap.style.display = 'none';
    btnAbrirCamara.disabled = true;
  } catch (err) {
    alert('No se pudo abrir la cámara: ' + err.message);
  }
});

btnCerrarCamara.addEventListener('click', cerrarCamara);
function cerrarCamara() {
  if (streamCamara) {
    streamCamara.getTracks().forEach(t => t.stop());
    streamCamara = null;
  }
  cameraPreview.srcObject = null;
  cameraWrap.style.display = 'none';
  btnAbrirCamara.disabled = false;
}

btnCapturar.addEventListener('click', () => {
  if (!streamCamara) return;
  const canvas = document.createElement('canvas');
  canvas.width = cameraPreview.videoWidth;
  canvas.height = cameraPreview.videoHeight;
  canvas.getContext('2d').drawImage(cameraPreview, 0, 0);
  canvas.toBlob(blob => {
    manejarImagen(new File([blob], 'captura.jpg', { type: 'image/jpeg' }));
    cerrarCamara();
  }, 'image/jpeg', 0.92);
});
</script>
</body>
</html>
