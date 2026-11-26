import os
import shutil
from ultralytics import YOLO

def preparar_nuevo_dataset():
    # Este script mueve las fotos de dataset_feedback a la carpeta del dataset original
    # (Nota: Para hacerlo bien, las fotos deben ser etiquetadas en Roboflow primero)
    print("Recuerda: Primero debes subir las fotos de 'dataset_feedback' a Roboflow y descargar el nuevo dataset.")
    print("Una vez descargado, ejecuta el entrenamiento.")

def main():
    print("🚀 Iniciando nuevo entrenamiento con las fotos nuevas...")
    # Asegúrate de que 'dataset/data.yaml' tenga las clases correctas
    model = YOLO("yolov8n.pt") 
    results = model.train(
        data="dataset/data.yaml", 
        epochs=50, 
        imgsz=640,
        project="modelos",
        name="mi_ia_v2"
    )
    print("✅ Entrenamiento terminado. Modelo en: modelos/mi_ia_v2/weights/best.pt")

if __name__ == "__main__":
    main()