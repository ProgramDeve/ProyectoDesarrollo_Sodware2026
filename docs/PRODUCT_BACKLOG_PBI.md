# Product Backlog (PBI), Historias de Usuario, Wireframes y Definition of Done — VisionPrice

> **Proyecto:** VisionPrice — Comparador Inteligente de Tecnología con Visión Artificial  
> **Equipo:** CYBER FORGE (Jorge Turpo, Emanuel Paz, Katsumi Mamani, Juan Segura)  
> **Flujo Git:** Cada PBI posee su propia rama remota (`pbi-01-*` a `pbi-05-*`) fusionada hacia `dev` y `master`.

---

## Definición de Terminado (Definition of Done — DoD)

Un Ítem del Product Backlog (PBI) se considera **Terminado (Done)** únicamente cuando cumple **todos** los siguientes criterios:

1. **Código limpio y manejo de excepciones:** Funciones modulares, constantes en `MAYÚSCULAS`, sin rutas absolutas ni `localhost` acoplados, y captura de errores HTTP/entrada.
2. **Pruebas TDD y ATDD en verde:** Pruebas unitarias y de aceptación (`tests/test_*.py`) ejecutadas sin fallos y cobertura ≥ **80%** sobre `src/*`.
3. **CI/CD aprobado:** Pipeline de GitHub Actions (`.github/workflows/ci.yml`) en verde tras el push.
4. **Integración Docker verificada:** Construye y levanta sin errores con `docker compose up -d --build`.
5. **Control de versiones completo:** Rama PBI creada en remoto, fusionada (*merge*) a `dev` y `master`, y documentación actualizada.

---

## Tabla Resumen del Product Backlog

| ID | Título del PBI | Rama Remota Asociada | Responsable Principal | Estado |
| :--- | :--- | :--- | :--- | :--- |
| **PBI-01** | Motor de Extracción Multi-Tienda Concurrente | `pbi-01-scraping-multitienda` | Juan Segura / Jorge Turpo | Done (Merged → `dev`, `master`) |
| **PBI-02** | Comparador de Precios, Filtro de Relevancia y Ahorro | `pbi-02-comparador-ahorro` | Juan Segura | Done (Merged → `dev`, `master`) |
| **PBI-03** | Modelo IA YOLOv8s (21 Clases) y Microservicio Flask | `pbi-03-modelo-ia-yolov8` | Emanuel Paz | Done (Merged → `dev`, `master`) |
| **PBI-04** | Interfaz Web Oscura, Canvas BBox, Feedback y ATDD | `pbi-04-interfaz-canvas-atdd` | Jorge Turpo | Done (Merged → `dev`, `master`) |
| **PBI-05** | Contenerización Docker Compose, CI/CD y Documentación | `pbi-05-docker-ci-documentacion` | Katsumi Mamani | Done (Merged → `dev`, `master`) |

---

## Detalle de Historias de Usuario y Wireframes

### PBI-01: Motor de Extracción Multi-Tienda Concurrente
* **Rama:** `pbi-01-scraping-multitienda`
* **Historia de Usuario:** *Como comprador de tecnología en Perú, quiero que el sistema consulte automáticamente múltiples tiendas en línea en pocos segundos para no abrir pestañas manualmente ni perder tiempo comparando.*
* **Criterios de Aceptación (ATDD):**
  * **Dado** un término válido de producto (1 a 100 caracteres), **cuando** se invoca `buscar_precios()`, **entonces** consulta en paralelo las tiendas configuradas usando `ThreadPoolExecutor` y responde en ≤ 5 s promedio.
  * **Dado** que una tienda responde HTTP 403/404/500 o supera `REQUEST_TIMEOUT = 12s`, **cuando** se ejecuta el scraping, **entonces** el error se aísla y se retornan normalmente las ofertas de las tiendas disponibles.
* **Pruebas Asociadas:** `tests/test_price_scraper.py` (mocks VTEX, `__NEXT_DATA__`, HTML DOM y excepciones de red).

---

### PBI-02: Comparador de Precios, Filtro Semántico de Relevancia y Cálculo de Ahorro
* **Rama:** `pbi-02-comparador-ahorro`
* **Historia de Usuario:** *Como usuario comprador, quiero ver únicamente productos reales relacionados con mi búsqueda ordenados del menor al mayor precio junto con el ahorro obtenido, descartando fundas, cables o artículos ajenos.*
* **Criterios de Aceptación (ATDD):**
  * **Dado** resultados con precios en formatos `S/ 2.499`, `1,299.00` o `359.00`, **cuando** se normalizan, **entonces** se convierten a flotantes en Soles (`S/`).
  * **Dado** que el usuario busca `"mouse"`, **cuando** el catálogo devuelve `"Folder Minnie Mouse"` o `"Mousepad"`, **entonces** `_es_relevante_para_termino()` los excluye manteniendo los mouses reales sin bloquear la propia palabra `"mouse"`.
  * **Dado** un conjunto de ofertas válidas, **cuando** se renderizan en UI, **entonces** se muestran Precio Mínimo, Precio Promedio y Ahorro Máximo.
* **Pruebas Asociadas:** `tests/test_comparador.py`, `tests/test_atdd_sistema.py::TestATTDPBI01Y02ComparacionYRelevancia`.

![Wireframe PBI-01 y PBI-02](wireframes/wireframe_pbi01_02_busqueda.png)

---

### PBI-03: Entrenamiento Experimental YOLOv8s (21 Clases) y Microservicio Flask
* **Rama:** `pbi-03-modelo-ia-yolov8`
* **Historia de Usuario:** *Como usuario que tiene un producto físico frente a sí, quiero fotografiarlo o subir una imagen para que la IA lo identifique automáticamente con su recuadro de ubicación y dispare la búsqueda de precios.*
* **Criterios de Aceptación (ATDD):**
  * **Dado** el modelo entrenado `best.pt` (21 clases tecnológicas), **cuando** Flask inicia (`app.py`), **entonces** lo mantiene cargado en memoria RAM y expone `/health`, `/detectar`, `/buscar` y `/feedback`.
  * **Dado** una imagen JPG/PNG/JFIF/WEBP enviada a `POST /detectar`, **cuando** la confianza ≥ `0.25`, **entonces** devuelve `clase`, `confianza` y coordenadas `bbox` `[x1, y1, x2, y2]` en JSON.
* **Pruebas Asociadas:** `tests/test_atdd_sistema.py::TestATTDPBI03ModeloIAYBackendFlask` y validación empírica en `docs/EXPERIMENTOS_IA.md`.

---

### PBI-04: Interfaz Web en Tarjetas, Canvas Bounding Box, Feedback y Pruebas ATDD
* **Rama:** `pbi-04-interfaz-canvas-atdd`
* **Historia de Usuario:** *Como usuario final, quiero una interfaz clara e intuitiva donde pueda arrastrar fotos o usar mi cámara, ver el recuadro detectado por la IA sobre la imagen y filtrar ofertas por tienda de forma segura.*
* **Criterios de Aceptación (ATDD):**
  * **Dado** una detección exitosa desde `/detectar`, **cuando** el navegador recibe el JSON, **entonces** traza el recuadro verde y etiqueta en `<canvas id="previewCanvas">` y traduce la clase al término comercial peruano (`TRADUCCION_YOLO`).
  * **Dado** un objeto fuera de las 21 clases (confianza < `0.25`), **cuando** no hay detecciones, **entonces** aparece la caja `#feedbackBox` para buscar manualmente y guardar la foto en `dataset_feedback/`.
  * **Dado** títulos con caracteres especiales, **cuando** se insertan en el DOM, **entonces** pasan por `escapeHtml()` evitando XSS.
* **Pruebas Asociadas:** `tests/test_atdd_sistema.py::TestATTDPBI04InterfazUsuarioYProxiesPHP`.

![Wireframe PBI-03 y PBI-04](wireframes/wireframe_pbi03_04_escaneo_ia.png)

---

### PBI-05: Despliegue Portable con Docker Compose, CI/CD Multi-Rama y Documentación
* **Rama:** `pbi-05-docker-ci-documentacion`
* **Historia de Usuario:** *Como integrante del equipo o evaluador, quiero clonar el repositorio y levantar todo el sistema con un solo comando Docker sin instalar PHP, Python ni librerías manualmente en mi PC.*
* **Criterios de Aceptación (ATDD):**
  * **Dado** Docker Desktop en ejecución, **cuando** se ejecuta `docker compose up -d --build`, **entonces** se construyen e inician `visionprice-web` (`8000:80`) y `visionprice-ia` (`5000:5000`) comunicados por `http://ia_backend:5000` en `visionprice-net`.
  * **Dado** un push o PR en `main`, `master` o `dev`, **cuando** corre GitHub Actions, **entonces** ejecuta las 53 pruebas TDD/ATDD y exige cobertura ≥ 80%.
* **Pruebas Asociadas:** `tests/test_atdd_sistema.py::TestATTDPBI05DockerPortabilidadYDocumentacion`.
