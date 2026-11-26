import sys
import json
import os

def main():
    if len(sys.argv) < 2:
        print(json.dumps({"error": "Falta la ruta de la imagen"}))
        return

    image_path = sys.argv[1]

    if not os.path.exists(image_path):
        print(json.dumps({"error": f"No existe la imagen: {image_path}"}))
        return

    try:
        from PIL import Image, ImageOps
        from ultralytics import YOLO
        model = YOLO("best.pt")
        img = ImageOps.exif_transpose(Image.open(image_path)).convert("RGB")
        results = model(img, conf=0.25, imgsz=512, verbose=False)

        detecciones = []
        for r in results:
            for box in r.boxes:
                detecciones.append({
                    "clase":     model.names[int(box.cls[0])],
                    "confianza": round(float(box.conf[0]), 4),
                    "bbox":      [round(float(x), 2) for x in box.xyxy[0].tolist()],
                })

        detecciones.sort(key=lambda d: d["confianza"], reverse=True)

        print(json.dumps({
            "exito": True,
            "total": len(detecciones),
            "detecciones": detecciones,
        }, ensure_ascii=False))

    except ImportError:
        print(json.dumps({
            "error": "Falta la librería ultralytics.",
            "detalle": "Ejecuta: pip install ultralytics"
        }))
    except Exception as e:
        print(json.dumps({
            "error": "Error en la detección.",
            "detalle": f"{type(e).__name__}: {str(e)}"
        }))

if __name__ == "__main__":
    main()