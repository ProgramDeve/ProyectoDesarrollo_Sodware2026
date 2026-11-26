# VisionPrice — Comparador Inteligente de Tecnología con Visión Artificial

> **Asignatura:** Construcción de Software — Unidad IV: Implementación y Despliegue Ágil (Semana 15)  
> **Institución:** Universidad Continental  
> **Equipo:** CYBER FORGE

## Integrantes del Equipo
* **Jorge Alvaro Turpo Chilo** — Desarrollador Fullstack
* **Emanuel Paz Motocanchi** — Ingeniero ML / IA
* **Katsumi Albert Mamani Corrales** — DevOps / CI-CD & Docker
* **Juan Gustavo Segura Villegas** — QA / Testing

---

## 1. Presentación General del Proyecto

* **Nombre del sistema:** **VisionPrice**
* **Problemática identificada:** Los consumidores en Perú invierten demasiado tiempo visitando manualmente múltiples tiendas en línea para comparar precios de equipos tecnológicos y componentes de hardware. Este proceso manual es lento, propenso a omitir ofertas y suele mezclar productos principales con accesorios irrelevantes, generando compras a sobreprecio.
* **Objetivo del proyecto:** Integrar un modelo propio de detección de objetos con Inteligencia Artificial (**YOLO**), un motor concurrente de *web scraping* multi-tienda y una interfaz web intuitiva dentro de una arquitectura contenerizada con **Docker Compose**, permitiendo identificar productos mediante una fotografía (o texto) y obtener en segundos la mejor oferta disponible en el mercado peruano.
* **Público objetivo:** Estudiantes universitarios, profesionales de TI, *gamers*, creadores de contenido y compradores en general en Perú que buscan adquirir tecnología o componentes de PC al menor costo comprobado.

### Tecnologías Utilizadas
| Capa | Tecnologías |
| :--- | :--- |
| **Frontend & Proxy Web** | PHP 8.2, Apache (`mod_rewrite`, `cURL`), HTML5 (`<canvas>`), CSS3, JavaScript ES6+ |
| **Backend & Lógica de Negocio** | Python 3.11, Flask 3.x, Flask-CORS, `ThreadPoolExecutor`, Requests, BeautifulSoup4 |
| **Inteligencia Artificial** | Ultralytics YOLOv8 (`yolov8s` entrenado a medida → `best.pt`), PyTorch (CPU), Pillow |
| **Despliegue & Portabilidad** | Docker, Docker Compose (red interna `visionprice-net` multi-contenedor) |
| **Calidad & CI/CD** | `unittest`, `unittest.mock`, `coverage` (>85%), GitHub Actions |

---

## 2. Arquitectura y Funcionamiento del Sistema

```mermaid
flowchart LR
    U["Usuario (Navegador)"] -->|"HTTP :8000"| W["Contenedor web (PHP 8.2 + Apache)"]
    W -->|"POST http://ia_backend:5000/detectar"| IA["Contenedor ia_backend (Flask + YOLO)"]
    W -->|"POST http://ia_backend:5000/buscar"| IA
    W -->|"POST http://ia_backend:5000/feedback"| IA
    IA -->|"Inferencia best.pt"| Y["Modelo YOLOv8s (21 clases)"]
    IA -->|"Scraping paralelo"| T["Tiendas en línea de Perú"]
```

### Funcionalidades y Lógica de Negocio
1. **Escaneo por Imagen o Cámara en Tiempo Real:** El usuario sube/arrastra una foto (`JPG`, `PNG`, `JFIF`, `WEBP`) o toma una captura desde su cámara web. El frontend dibuja automáticamente sobre un `<canvas>` los cuadros delimitadores (`bbox`) y el porcentaje de confianza devueltos por YOLO, y dispara la búsqueda comparativa.
2. **Búsqueda Multi-Tienda Concurrente:** El módulo `src/scraping/price_scraper.py` consulta en paralelo (mediante `ThreadPoolExecutor`) los catálogos de **Plaza Vea, Ripley, Coolbox, Oechsle, Hiraoka, Metro y Wong**, reduciendo el tiempo de respuesta de ~45 s a ~3–4 s.
3. **Filtrado Inteligente y Estadísticas:** Se descartan accesorios o productos de relleno ajenos al término buscado, se ordenan las ofertas de menor a mayor precio y se calculan indicadores clave: **Precio Mínimo (Mejor Oferta)**, **Precio Promedio**, **Ahorro Máximo** y filtrado dinámico por tienda.
4. **Aprendizaje Continuo (Feedback):** Si un objeto nuevo no alcanza el umbral de confianza, el usuario puede indicar su nombre para buscar su precio al instante y almacenar la muestra etiquetada en `dataset_feedback/` para futuros reentrenamientos.
5. **Validación y Manejo de Errores:** Validación de tipos MIME reales, límite de longitud de consultas, escape de HTML contra XSS, tiempos de espera (`timeout`) por tienda y tolerancia a fallos individuales (si una tienda falla o bloquea, el sistema responde con el resto).

---

## 3. Componente de Inteligencia Artificial

* **Modelo utilizado:** **Ultralytics YOLOv8 Small (`yolov8s`)** ajustado (*fine-tuned*) con nuestro dataset propio **VisionPrice v2** y exportado en `best.pt` (21 clases tecnológicas).
* **Clases entrenadas (21):** `Audifonos`, `Camara`, `Cargador`, `Laptop`, `Mouse`, `Parlante`, `Smartphone`, `Smartwatch`, `Tablet`, `Teclado`, `USB`, `power bank`, `Tripode`, `Nintendo Switch`, `enchufe`, `Mandos`, `RAM`, `tarjeta de video`, `Disco SSD`, `Disco HDD` y `COMPUTADORA`.
* **Justificación del modelo:** A diferencia de un clasificador de imágenes simple, **YOLOv8s** realiza **detección y localización de objetos en una sola pasada**, identificando múltiples productos dentro de una misma escena junto con sus coordenadas exactas. La variante *Small* (`11.1M` parámetros) ofrece un balance óptimo entre alta precisión para distinguir componentes similares (ej. `RAM` vs. `Disco SSD` vs. `tarjeta de video`) y baja latencia en CPU (~`140 ms` por imagen) sin requerir GPU dedicada en el contenedor Docker.
* **Métricas de validación obtenidas:** Precisión global (`Box P`) = **82.5%**, `mAP@50` global = **65.7%** (alcanzando **99.5% mAP@50** en clases clave como `Tripode`, `Mandos`, `tarjeta de video`, `Disco SSD`, `Disco HDD` y `enchufe`).

### Datos de Entrada y Salida del Modelo
* **Entrada (`POST /detectar`):** Archivo de imagen (`multipart/form-data`, campo `imagen`), normalizado automáticamente en orientación EXIF y convertido a RGB (`512x512` durante la inferencia).
* **Salida (`JSON`):** Lista ordenada por nivel de confianza con la clase detectada, probabilidad (`0.0`–`1.0`) y coordenadas `[x1, y1, x2, y2]` en píxeles:
  ```json
  {
    "exito": true,
    "total": 1,
    "detecciones": [
      {
        "clase": "Tripode",
        "confianza": 0.992,
        "bbox": [112.4, 28.0, 910.6, 984.2]
      }
    ]
  }
  ```

### Limitaciones del Modelo
1. **Vocabulario cerrado a 21 categorías:** Solo reconoce las 21 clases tecnológicas entrenadas; objetos fuera de ese dominio no serán clasificados por YOLO (mitigado mediante el módulo de *Feedback* manual).
2. **Reconocimiento por categoría y no por modelo exacto:** El detector identifica la clase general (ej. `Laptop` o `tarjeta de video`), pero no distingue visualmente la generación interna exacta (ej. Core i5 vs. Core i7 sin caja visible).
3. **Condiciones visuales extremas:** Fotografías con fuerte desenfoque, contraluz severo u oclusión parcial mayor al 70% pueden reducir el puntaje de confianza por debajo del umbral (`0.25`).

---

## 4. Implementación y Despliegue con Docker

El sistema utiliza una arquitectura desacoplada de dos contenedores orquestados con **Docker Compose** sobre la red puente `visionprice-net`:

1. **[`Dockerfile.php`](Dockerfile.php) (Servicio `web` — Puerto `8000:80`):**
   * Basado en `php:8.2-apache`, habilita `mod_rewrite` y amplía `upload_max_filesize` (`20M`) y `max_execution_time` (`120s`).
   * Los controladores `detectar.php`, `buscar.php` y `feedback.php` se comunican internamente vía HTTP/cURL hacia `http://ia_backend:5000` usando resolución DNS nativa de Docker (sin depender de `localhost`).
2. **[`Dockerfile.python`](Dockerfile.python) (Servicio `ia_backend` — Puerto `5000:5000`):**
   * Basado en `python:3.11-slim`, instala librerías nativas mínimas para visión artificial (`libgl1`, `libglib2.0-0`) y **PyTorch versión CPU** para reducir drásticamente el peso de la imagen.
   * Ejecuta `app.py` (Flask), manteniendo `YOLO('best.pt')` precargado en memoria RAM para responder en milisegundos.
3. **[`docker-compose.yml`](docker-compose.yml):**
   * Levanta ambos servicios (`visionprice-web` y `visionprice-ia`), mapea puertos, sincroniza volúmenes y configura `depends_on` y `restart: unless-stopped`.

### Instrucciones de Instalación y Ejecución (con Docker — Recomendado)

**Requisitos previos:** Tener instalado [Docker Desktop](https://www.docker.com/products/docker-desktop/) y Git.

```bash
# 1. Clonar el repositorio
git clone https://github.com/ProgramDeve/ProyectoDesarrollo_Sodware2026.git
cd ProyectoDesarrollo_Sodware2026

# 2. Construir las imágenes y levantar los contenedores
docker compose up -d --build

# 3. Verificar que ambos contenedores estén activos
docker compose ps
```

Una vez levantados los contenedores:
* **Aplicación Web Principal:** Abrir [http://localhost:8000](http://localhost:8000) en el navegador.
* **Estado del Microservicio de IA:** [http://localhost:5000/health](http://localhost:5000/health)
* **Detener los contenedores:** `docker compose down`

---

## 5. Ejecución de Pruebas Unitarias y Cobertura (TDD / QA)

Las pruebas unitarias utilizan `unittest` y `unittest.mock` para validar normalización de precios, filtrado de relevancia, tolerancia a errores de red y lógica comparativa en menos de `0.5 s`:

```bash
python -m unittest discover -s tests -v
coverage run -m unittest discover -s tests
coverage report -m --include="src/*"
```

---

## Estructura del Repositorio

```text
├── app.py                      # Microservicio Flask (inferencia YOLO + scraping + feedback)
├── best.pt                     # Modelo YOLOv8s entrenado (21 clases tecnológicas)
├── index.php                   # Interfaz gráfica principal (búsqueda, cámara y canvas bbox)
├── detectar.php                # Endpoint PHP → POST http://ia_backend:5000/detectar
├── buscar.php                  # Endpoint PHP → POST http://ia_backend:5000/buscar
├── feedback.php                # Endpoint PHP → POST http://ia_backend:5000/feedback
├── src/
│   ├── comparador_precios.py   # Reglas de comparación y descuentos
│   └── scraping/
│       └── price_scraper.py    # Motor concurrente de web scraping multi-tienda
├── tests/                      # Suite de 47 pruebas unitarias (cobertura >85%)
├── Dockerfile.php              # Imagen Docker del servidor Frontend PHP + Apache
├── Dockerfile.python           # Imagen Docker del servidor Backend Python + YOLO CPU
├── docker-compose.yml          # Orquestación multi-contenedor en red visionprice-net
├── requirements.txt            # Dependencias de Python
└── entrenar.py                 # Script de entrenamiento del modelo YOLOv8s
```
