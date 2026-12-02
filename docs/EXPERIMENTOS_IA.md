# Experimentación e Interpretación de Resultados del Modelo IA — VisionPrice

> **Competencia evaluada:** *Experimentación — Diseño y ejecución de experimentos, análisis e interpretación de resultados.*

---

## 1. Diseño Experimental

Para integrar visión artificial real en **VisionPrice**, se diseñaron **dos experimentos controlados** evaluando impacto de arquitectura, versión de dataset, tamaño de entrada y cobertura de clases tecnológicas del mercado peruano.

| Parámetro Experimental | Experimento 1 (Baseline `train-4`) | Experimento 2 (Modelo Final `visionprice_v2`) |
| :--- | :--- | :--- |
| **Arquitectura Base** | `yolo26n.pt` (variante Nano ligera) | **`yolov8s.pt` (variante Small — 11.1M parámetros)** |
| **Versión del Dataset** | Dataset v1 (exportación inicial Roboflow) | **Dataset v2 curado y balanceado** |
| **Número de Clases (`nc`)** | 12 clases | **21 clases** (+9 nuevas: `Tripode`, `Nintendo Switch`, `enchufe`, `Mandos`, `RAM`, `tarjeta de video`, `Disco SSD`, `Disco HDD`, `COMPUTADORA`) |
| **Imágenes Train / Valid** | 185 train / 53 valid | **403 train / 76 valid** (estratificado 80/20 + augmentación controlada en clases nuevas) |
| **Resolución (`imgsz`)** | `640 × 640` | `512 × 512` (optimización velocidad/memoria CPU) |
| **Épocas y Planificador** | 42 épocas (LR lineal) | **45 épocas (`cos_lr=True`, `close_mosaic=10`)** |
| **Hardware de Entrenamiento** | CPU Intel Core i5-10300H (sin GPU dedicada) | CPU Intel Core i5-10300H (2.98 h) |

---

## 2. Resultados Cuantitativos Comparativos

Datos extraídos directamente de `runs/detect/train-4/results.csv` y `runs/detect/modelos/visionprice_v2/results.csv`:

| Métrica | Experimento 1 (`yolo26n`, v1) | Experimento 2 (`yolov8s`, v2) | Variación / Mejora |
| :--- | :---: | :---: | :---: |
| **`train/box_loss` (final)** | `0.7554` | **`0.3240`** | **-57.1% menos error de caja** |
| **`train/cls_loss` (final)** | `1.0309` | **`0.3626`** | **-64.8% menos error de clase** |
| **`val/box_loss` (final)** | `1.2505` | **`0.8760`** | **-29.9% menos error en validación** |
| **`val/cls_loss` (final)** | `2.8010` | **`1.5682`** | **-44.0% mejor generalización** |
| **Mejor Precisión (`Box P`)** | `77.8%` | **`89.4%`** (final valid `best.pt`: **82.5%**) | **+11.6 pts porcentuales** |
| **Recall última época** | `37.5%` | **`59.5%`** | **+22.0 pts porcentuales** |
| **Mejor `mAP@50` Global** | `42.1%` | **`65.7%`** | **+23.6 pts porcentuales (+56% relativo)** |
| **Mejor `mAP@50-95` Global** | `29.4%` | **`51.1%`** | **+21.7 pts porcentuales (+74% relativo)** |
| **Inferencia promedio CPU** | ~95 ms | **~140 ms / imagen** | Tiempo real apto para web |

### Desempeño del Modelo Final (`best.pt`) en Clases Clave (Validación)
* **`Tripode`:** Precision `73.0%` | Recall `100%` | **`mAP@50 = 99.5%`**
* **`Mandos`:** Precision `52.4%` | Recall `100%` | **`mAP@50 = 99.5%`**
* **`enchufe`:** Precision `73.2%` | Recall `100%` | **`mAP@50 = 99.5%`**
* **`tarjeta de video`:** Precision `71.5%` | Recall `100%` | **`mAP@50 = 99.5%`**
* **`Disco SSD`:** Precision `84.0%` | Recall `100%` | **`mAP@50 = 99.5%`**
* **`Disco HDD`:** Precision `87.7%` | Recall `100%` | **`mAP@50 = 99.5%`**
* **`Mouse`:** Precision `100%` | `mAP@50 = 75.9%`

### Verificación en Imágenes Reales Externas (`C:\Users\JOTA\Downloads\INFO`)
* Trípode (`akshay-chauhan-...jpg`): **`Tripode` (99.2%)**
* Mouse (`pexels-jonathanborba-...jpg`): **`Mouse` (99.7%)**
* Disco SSD (`.jfif`): **`Disco SSD` (98.5%)**
* Nintendo Switch: **`Nintendo Switch` (98.5%)**
* Mando (`istockphoto-1055413406...jpg`): **`Mandos` (97.7%)**
* Enchufe: **`enchufe` (97.8%)**
* RAM: **`RAM` (96.2%)**
* Disco HDD: **`Disco HDD` (96.2%)**
* PC Gamer: **`COMPUTADORA` (94.9%)**
* GPU RTX 3070 Ti: **`tarjeta de video` (93.3%)**

---

## 3. Análisis e Interpretación de Resultados

1. **Por qué fallaba el Experimento 1:** El primer modelo entrenó con el ZIP `v1` de Roboflow (12 clases) y una arquitectura Nano, produciendo `val/cls_loss = 2.80` y `Recall = 37.5%`. Al recibir objetos no entrenados (como trípodes o mandos) con un umbral bajo (`0.08`), forzaba predicciones falsas hacia clases cercanas.
2. **Impacto del salto a `yolov8s` + Dataset v2 (Experimento 2):** Al ampliar a 21 clases verificadas visualmente, balancear muestras con augmentación geométrica/fotometrica y pasar a **YOLOv8 Small**, el `mAP@50-95` casi se duplicó (`0.294` → `0.511`), demostrando que el modelo no solo acierta la categoría, sino que **encuadra con precisión los bordes del objeto** (vital para dibujar el *Bounding Box* en el `<canvas>`).
3. **Ajuste del umbral de confianza (`0.25`) + Bucle de Feedback:** Subir el umbral de `0.08` a `0.25` eliminó falsos positivos cuando se suben objetos fuera del dominio (que ahora activan la caja de *Feedback* en `index.php` para recolecciones futuras).
4. **Oportunidad de mejora futura identificada:** Clases con pocas instancias de validación en v1 (`USB` con 4 train y `Cargador` con 25) mostraron menor `mAP@50`; ampliar sus fotografías en futuras iteraciones con imágenes reales capturadas por el módulo `dataset_feedback/` elevará el `mAP@50` global por encima del 80%.
