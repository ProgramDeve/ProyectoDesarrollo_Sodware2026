# VisionPrice — Comparador Inteligente de Tecnología con Visión Artificial (YOLOv8s + Docker)

> **Asignatura:** Construcción de Software — Sprint Review / Medición de Competencias  
> **Institución:** Universidad Continental (Cusco, Perú)  
> **Docente:** Ing. Henderson Nozart Gibaja Reyes  
> **Equipo:** CYBER FORGE  
> **Repositorio Oficial:** https://github.com/ProgramDeve/ProyectoDesarrollo_Sodware2026

## Integrantes del Equipo
* **Jorge Alvaro Turpo Chilo** — Desarrollador Fullstack & UI/Canvas
* **Emanuel Paz Motocanchi** — Ingeniero ML / Visión Artificial (YOLOv8s)
* **Katsumi Albert Mamani Corrales** — DevOps / Docker Compose & CI-CD
* **Juan Gustavo Segura Villegas** — QA / Testing (TDD + ATDD)

---

## 1. Presentación General del Proyecto

* **Problemática identificada (*Search Fatigue*):** Los compradores en Perú invierten 10–15 minutos abriendo múltiples tiendas en línea para comparar un producto tecnológico, enfrentando resultados contaminados por accesorios (fundas, micas, cables) y riesgo de pagar hasta 30% de sobreprecio.
* **Objetivo:** Integrar detección de objetos mediante Visión Artificial (**YOLOv8s**), *web scraping* paralelo multi-tienda y una interfaz web moderna contenerizada con **Docker Compose**, entregando en segundos la mejor oferta real y el ahorro calculado.
* **Documentación detallada del Backlog y Experimentación:**
  * 📋 **[Product Backlog (PBIs, Historias de Usuario, Wireframes y DoD)](docs/PRODUCT_BACKLOG_PBI.md)**
  * 🧪 **[Informe de Experimentación e Interpretación de Resultados IA](docs/EXPERIMENTOS_IA.md)**

---

## 2. Arquitectura Integrada y Flujo de Datos

```mermaid
flowchart LR
    U["Usuario (Navegador)"] -->|"HTTP :8000"| W["Contenedor web (PHP 8.2 + Apache)"]
    W -->|"POST http://ia_backend:5000/detectar"| IA["Contenedor ia_backend (Flask + YOLOv8s)"]
    W -->|"POST http://ia_backend:5000/buscar"| IA
    W -->|"POST http://ia_backend:5000/feedback"| IA
    IA -->|"Inferencia best.pt (21 clases)"| Y["YOLOv8s (~140 ms CPU)"]
    IA -->|"ThreadPoolExecutor (paralelo)"| T["7 Tiendas en línea de Perú"]
```

---

## 3. Experimentación IA y Métricas Obtenidas

Se ejecutaron dos experimentos formales ([detalle completo aquí](docs/EXPERIMENTOS_IA.md)):

| Experimento | Modelo / Dataset | Clases | `val/cls_loss` | `Box Precision` | `Recall` | `mAP@50` | `mAP@50-95` |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **Experimento 1 (`train-4`)** | `yolo26n.pt` + Dataset v1 | 12 | `2.801` | `54.4%` | `37.5%` | `42.1%` | `29.4%` |
| **Experimento 2 (`visionprice_v2`)** | **`yolov8s.pt` + Dataset v2** | **21** | **`1.568`** | **`82.5%`** | **`59.5%`** | **`65.7%`** | **`51.1%`** |

* **Interpretación:** Cambiar de variante Nano (v1) a **YOLOv8 Small + Dataset v2 curado** redujo el error de clasificación en validación en **44%**, casi duplicó el `mAP@50-95` y alcanzó **99.5% `mAP@50`** en clases críticas (`Tripode`, `Mandos`, `tarjeta de video`, `Disco SSD`, `Disco HDD`, `enchufe`).
* **Limitaciones identificadas:** (1) Vocabulario cerrado a 21 clases (mitigado con el módulo *Feedback* en `dataset_feedback/`); (2) Reconoce categoría y no hardware interno oculto; (3) Imágenes borrosas u ocluidas >70% pueden caer bajo el umbral `0.25`.

---

## 4. Justificación Comparativa de Técnicas, Metodologías y Herramientas

| Área | Selección en VisionPrice | Alternativas Comparadas | Justificación de la Elección |
| :--- | :--- | :--- | :--- |
| **Modelo IA** | **YOLOv8s (`best.pt`)** | `YOLOv8n` / `YOLO26n`, `ResNet50` (clasificador), `Faster R-CNN` | Detecta y localiza múltiples objetos (`bbox` en `<canvas>`) en 1 pasada (~140 ms CPU); distingue mejor hardware cercano (`RAM` vs `SSD`) que `Nano` sin requerir GPU pesada como `Faster R-CNN`. |
| **Backend & Scraping** | **Python Flask + `ThreadPoolExecutor` + Requests/BS4** | `Selenium` / `Playwright`, `Node.js` sin hilos | Consume APIs VTEX y JSON `__NEXT_DATA__` en ~3–4 s con 5 hilos paralelos; evita el consumo excesivo de RAM de navegadores headless por cada petición. |
| **Metodología Ágil** | **Scrum (PBI por rama) + TDD + ATDD + Gitflow (`dev`/`master`)** | Modelo Cascada, desarrollo sin pruebas | Permite entregar incrementos verificables con **53 pruebas** automatizadas (90% cobertura) y CI en GitHub Actions en cada merge. |
| **Despliegue** | **Docker + Docker Compose (`web` + `ia_backend`)** | `XAMPP + .venv` manual, Máquinas Virtuales (VM) | Aísla PHP 8.2 y Python 3.11 (PyTorch CPU) en segundos, pesa una fracción de una VM y garantiza portabilidad total en cualquier PC. |

---

## 5. Mejoras Implementadas ante Observaciones del Docente

| Observación / Problema Detectado | Acción Correctiva Implementada | Resultado Verificado |
| :--- | :--- | :--- |
| **Acoplamiento a rutas locales (`.venv`, `shell_exec`, `localhost`)** | Migración a arquitectura de 2 contenedores (`web` y `ia_backend`) usando DNS interno `http://ia_backend:5000` en PHP y PyTorch CPU. | Portabilidad 100% mediante `docker compose up -d --build`. |
| **Tiempo de respuesta lento (~45 s secuencial) y ruido en búsquedas** | Paralelización con `ThreadPoolExecutor` + filtro semántico inteligente por sinónimos (`_es_relevante_para_termino`) que no bloquea `mouse`, `teclado` ni `soporte`. | Búsquedas reales en **~3–4 s**; elimina artículos ajenos (ej. *Minnie Mouse* / *mousepads*). |
| **IA v1 limitada (12 clases, no reconocía trípodes, mandos ni GPUs)** | Construcción de Dataset v2 (403 train / 76 val, 21 clases) y reentrenamiento con `yolov8s` por 45 épocas (`best.pt`). | `99.5% mAP@50` en `Tripode`, `Mandos`, `SSD`, `HDD` y `GPU` (`93.3%–99.7%` confianza en pruebas reales). |
| **Interfaz básica en tabla sin evidencia visual de detección IA** | Rediseño en tarjetas oscuras con `<canvas>` que dibuja el *Bounding Box*, *Drag & Drop*, filtro por tienda y cálculo de **Ahorro Máximo**. | UX intuitiva y demostración visual directa de entrada/salida del modelo. |
| **Falta de evidencia formal de ramas PBI, ATDD y experimentos** | Creación de ramas `pbi-01`..`pbi-05` fusionadas a `dev` y `master`, `tests/test_atdd_sistema.py`, wireframes y `docs/EXPERIMENTOS_IA.md`. | **53/53 pruebas TDD+ATDD** en `0.5 s` con **90% de cobertura** y CI verde en `main`, `dev` y `master`. |

---

## 6. Despliegue con Docker y Sincronización del Equipo

### Levantar el sistema en cualquier PC (con Docker Desktop abierto)
```bash
git clone https://github.com/ProgramDeve/ProyectoDesarrollo_Sodware2026.git
cd ProyectoDesarrollo_Sodware2026
docker compose up -d --build
docker compose ps
```
* **Aplicación Web:** http://localhost:8000
* **Healthcheck IA (21 clases):** http://localhost:5000/health

### Ejecutar Pruebas TDD + ATDD y Cobertura
```bash
python -m unittest discover -s tests -v
coverage run -m unittest discover -s tests
coverage report -m --include="src/*" --fail-under=80
```

### Sincronización para los 4 Integrantes (Fork propio + Repositorio Local)
Cada integrante debe mantener **su propio Fork en GitHub** y su copia local sincronizada con todas las ramas (`main`, `dev`, `master` y `pbi-01`..`pbi-05`):
```bash
# 1. En GitHub: cada compañero hace clic en "Fork" sobre ProgramDeve/ProyectoDesarrollo_Sodware2026
# 2. En su PC: clona SU fork y agrega el repo del equipo como upstream
git clone https://github.com/<USUARIO_COMPANERO>/ProyectoDesarrollo_Sodware2026.git
cd ProyectoDesarrollo_Sodware2026
git remote add upstream https://github.com/ProgramDeve/ProyectoDesarrollo_Sodware2026.git
git fetch --all --prune

# 3. Traer y actualizar todas las ramas (main, dev, master y PBIs) hacia su GitHub personal
for branch in main dev master pbi-01-scraping-multitienda pbi-02-comparador-ahorro pbi-03-modelo-ia-yolov8 pbi-04-interfaz-canvas-atdd pbi-05-docker-ci-documentacion; do
  git checkout -B $branch upstream/$branch
  git push -u origin $branch --force
done
```
