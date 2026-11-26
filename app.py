"""
Backend principal Flask para VisionPrice (YOLO + Scraping + Feedback).
"""
from __future__ import annotations

import logging
import os
import re
import uuid

from flask import Flask, jsonify, request
from flask_cors import CORS
from PIL import Image, ImageOps
from ultralytics import YOLO

from src.scraping.price_scraper import buscar_precios

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger(__name__)

HOST_API = "0.0.0.0"
PUERTO_API = 5000
CONF_UMBRAL = 0.25

app = Flask(__name__)
CORS(app)

# Cargar el modelo YOLO una sola vez al iniciar el contenedor
logger.info("Cargando modelo YOLO('best.pt')...")
model = YOLO('best.pt')
logger.info("Modelo YOLO cargado correctamente con %d clases.", len(model.names))


@app.route("/health", methods=["GET"])
def health():
    return jsonify({
        "status": "ok",
        "clases_total": len(model.names),
        "clases": model.names,
    })


@app.route("/detectar", methods=["POST"])
def detectar():
    if "imagen" not in request.files:
        return jsonify({"exito": False, "error": "No se recibió el archivo 'imagen'."}), 400

    archivo = request.files["imagen"]
    if not archivo.filename:
        return jsonify({"exito": False, "error": "Nombre de archivo vacío."}), 400

    try:
        imagen_pil = ImageOps.exif_transpose(Image.open(archivo.stream)).convert("RGB")
        results = model(imagen_pil, conf=CONF_UMBRAL, imgsz=512, verbose=False)

        detecciones = []
        for r in results:
            for box in r.boxes:
                detecciones.append({
                    "clase": model.names[int(box.cls[0])],
                    "confianza": round(float(box.conf[0]), 4),
                    "bbox": [round(float(x), 2) for x in box.xyxy[0].tolist()],
                })

        detecciones.sort(key=lambda d: d["confianza"], reverse=True)

        return jsonify({
            "exito": True,
            "total": len(detecciones),
            "detecciones": detecciones,
        })
    except Exception as e:
        logger.exception("Error durante la detección con YOLO")
        return jsonify({
            "exito": False,
            "error": "Error en la detección.",
            "detalle": f"{type(e).__name__}: {str(e)}",
        }), 500


@app.route("/buscar", methods=["POST"])
def buscar():
    data = request.get_json(silent=True) or {}
    termino = (data.get("termino") or request.form.get("termino") or "").strip()

    if not termino:
        return jsonify({
            "exito": False,
            "termino": "",
            "total": 0,
            "resultados": [],
            "error": "El término de búsqueda no puede estar vacío.",
        }), 400

    resultado = buscar_precios(termino)
    return jsonify(resultado)


@app.route("/feedback", methods=["POST"])
def feedback():
    if "imagen_feedback" not in request.files:
        return jsonify({"error": "No se recibió 'imagen_feedback'."}), 400

    archivo = request.files["imagen_feedback"]
    clase_raw = request.form.get("clase", "desconocido").strip().lower()
    clase = re.sub(r"[^a-z0-9_-]", "", clase_raw.replace(" ", "_")) or "desconocido"

    carpeta_destino = os.path.join("dataset_feedback", clase)
    os.makedirs(carpeta_destino, exist_ok=True)

    nombre_archivo = f"feedback_{uuid.uuid4().hex[:12]}.jpg"
    ruta_destino = os.path.join(carpeta_destino, nombre_archivo)
    imagen_pil = ImageOps.exif_transpose(Image.open(archivo.stream)).convert("RGB")
    imagen_pil.save(ruta_destino, "JPEG", quality=92)

    return jsonify({"exito": True, "clase": clase, "archivo": nombre_archivo})


if __name__ == "__main__":
    app.run(host=HOST_API, port=PUERTO_API, debug=False)
