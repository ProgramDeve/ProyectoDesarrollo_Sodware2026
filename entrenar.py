import os
import shutil
from ultralytics import YOLO


def main():
    print("Iniciando entrenamiento VisionPrice v2 (21 clases)...")

    # Usamos YOLOv8 Small (yolov8s.pt) para mayor precisión en las 21 clases tecnológicas
    model = YOLO("yolov8s.pt")

    results = model.train(
        data="dataset/data.yaml",
        epochs=45,
        patience=15,
        imgsz=512,
        batch=16,
        cache="ram",
        workers=0,
        cos_lr=True,
        close_mosaic=10,
        project="modelos",
        name="visionprice_v2",
        exist_ok=True,
    )

    best_src = os.path.join(str(results.save_dir), "weights", "best.pt")
    if os.path.exists(best_src):
        shutil.copy2(best_src, "best.pt")
        print(f"Entrenamiento completado. Nuevo best.pt copiado desde: {best_src}")
    else:
        print("Advertencia: no se encontró best.pt en:", best_src)


if __name__ == "__main__":
    main()
