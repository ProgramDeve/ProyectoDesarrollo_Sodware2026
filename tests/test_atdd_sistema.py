"""
Pruebas de Aceptación (ATDD) para VisionPrice — Sprint Review.

Validan los criterios de aceptación de los PBI en formato Given / When / Then:
- PBI-01 & PBI-02: Extracción multi-tienda, filtrado inteligente y cálculo de ahorro.
- PBI-03: Configuración del modelo YOLOv8s (21 clases) y contrato de API Flask.
- PBI-04: Interfaz web (index.php) con Canvas Bounding Box, XSS safe y proxies PHP.
- PBI-05: Portabilidad Docker (Dockerfile.php, Dockerfile.python, docker-compose.yml).
"""

import os
import re
import unittest
from unittest.mock import MagicMock, patch

from src.comparador_precios import ComparadorPrecios
from src.scraping import price_scraper as ps

ROOT_DIR = os.path.abspath(os.path.join(os.path.dirname(__file__), ".."))


class TestATTDPBI01Y02ComparacionYRelevancia(unittest.TestCase):
    """ATDD PBI-01 / PBI-02: Búsqueda relevante, tolerante a fallos y ordenada."""

    @patch("src.scraping.price_scraper.requests.get")
    def test_escenario_busqueda_mouse_filtra_ruido_y_ordena(self, mock_get):
        """
        Given tiendas devuelven un mouse real y relleno (folder Minnie Mouse / mousepad),
        When el usuario busca 'mouse',
        Then solo se muestran mouses reales ordenados por menor precio.
        """
        fake_vtex = [
            {"productName": "Artesco Folder Duramax Minnie Mouse", "linkText": "folder", "items": [{"sellers": [{"commertialOffer": {"Price": 6.4}}]}]},
            {"productName": "Mousepad Gamer XL", "linkText": "mousepad", "items": [{"sellers": [{"commertialOffer": {"Price": 19.9}}]}]},
            {"productName": "Mouse Inalámbrico Logitech M280", "linkText": "mouse-m280", "items": [{"sellers": [{"commertialOffer": {"Price": 69.9}}]}]},
            {"productName": "Mouse Óptico Nex Negro", "linkText": "mouse-nex", "items": [{"sellers": [{"commertialOffer": {"Price": 14.9}}]}]},
        ]
        mock_resp = MagicMock()
        mock_resp.status_code = 200
        mock_resp.json.return_value = fake_vtex
        mock_resp.text = "<html></html>"
        mock_get.return_value = mock_resp

        res = ps.buscar_precios("mouse")
        self.assertTrue(res["exito"])
        titulos = [item["titulo"] for item in res["resultados"]]
        self.assertTrue(any("Logitech M280" in t for t in titulos))
        self.assertTrue(any("Nex Negro" in t for t in titulos))
        self.assertFalse(any("Minnie Mouse" in t for t in titulos))
        self.assertFalse(any("Mousepad" in t for t in titulos))
        precios = [item["precio"] for item in res["resultados"]]
        self.assertEqual(precios, sorted(precios))

    def test_escenario_calculo_descuento_y_mejor_opcion(self):
        """
        Given una lista de precios válidos de múltiples tiendas,
        When el comparador calcula mejor oferta y descuento,
        Then retorna el menor precio y aplica correctamente el porcentaje.
        """
        comp = ComparadorPrecios()
        mejor = comp.mejor_opcion([1949.0, 1749.0, 2499.0])
        self.assertEqual(mejor, 1749.0)
        self.assertEqual(comp.calcular_descuento(1000.0, 15.0), 850.0)


class TestATTDPBI03ModeloIAYBackendFlask(unittest.TestCase):
    """ATDD PBI-03: Integración del modelo YOLOv8s (21 clases) en app.py."""

    def test_escenario_modelo_best_pt_y_dataset_21_clases(self):
        """
        Given el repositorio desplegable del sistema,
        When se verifica el artefacto entrenado y app.py,
        Then best.pt existe en la raíz y app.py carga YOLO('best.pt') en /detectar.
        """
        best_pt = os.path.join(ROOT_DIR, "best.pt")
        self.assertTrue(os.path.exists(best_pt), "Falta best.pt en la raíz del proyecto")
        self.assertGreater(os.path.getsize(best_pt), 1_000_000)

        with open(os.path.join(ROOT_DIR, "app.py"), encoding="utf-8") as f:
            app_src = f.read()
        self.assertIn("YOLO('best.pt')", app_src)
        self.assertIn('@app.route("/detectar"', app_src)
        self.assertIn('@app.route("/buscar"', app_src)
        self.assertIn('@app.route("/feedback"', app_src)
        self.assertIn('@app.route("/health"', app_src)


class TestATTDPBI04InterfazUsuarioYProxiesPHP(unittest.TestCase):
    """ATDD PBI-04: Contratos de interfaz gráfica (UI) y proxies PHP hacia ia_backend."""

    def test_escenario_interfaz_ui_contiene_canvas_dragdrop_y_traduccion_21_clases(self):
        """
        Given la vista principal index.php,
        When se inspecciona la estructura HTML/JS,
        Then incluye Canvas de Bounding Box, Drag&Drop, protección XSS y traducción de clases nuevas.
        """
        with open(os.path.join(ROOT_DIR, "index.php"), encoding="utf-8") as f:
            html = f.read()

        elementos_clave = [
            'id="searchForm"',
            'id="uploadZone"',
            'id="previewCanvas"',
            'id="feedbackBox"',
            'id="filtroTienda"',
            "TRADUCCION_YOLO",
            "Tripode",
            "Mandos",
            "tarjeta de video",
            "escapeHtml(",
            "Ahorro Máximo",
        ]
        for elem in elementos_clave:
            self.assertIn(elem, html, f"Falta elemento clave de UI: {elem}")

    def test_escenario_proxies_php_apuntan_a_red_docker_sin_localhost(self):
        """
        Given los controladores PHP del contenedor web,
        When se revisa su URL destino,
        Then todos apuntan a http://ia_backend:5000 sin localhost ni rutas .venv locales.
        """
        for php_file in ("detectar.php", "buscar.php", "feedback.php"):
            with open(os.path.join(ROOT_DIR, php_file), encoding="utf-8") as f:
                src = f.read()
            self.assertIn("http://ia_backend:5000", src, f"{php_file} debe apuntar a ia_backend:5000")
            self.assertNotIn("localhost:5000", src, f"{php_file} no debe usar localhost")
            self.assertNotIn(".venv", src, f"{php_file} no debe depender de .venv local")


class TestATTDPBI05DockerPortabilidadYDocumentacion(unittest.TestCase):
    """ATDD PBI-05: Despliegue multi-contenedor Docker y documentación técnica."""

    def test_escenario_docker_compose_orquesta_web_e_ia_backend(self):
        """
        Given los archivos de infraestructura Docker,
        When se valida docker-compose.yml y .dockerignore,
        Then ambos servicios comparten visionprice-net y .dockerignore conserva !best.pt.
        """
        with open(os.path.join(ROOT_DIR, "docker-compose.yml"), encoding="utf-8") as f:
            dc = f.read()
        self.assertIn("Dockerfile.php", dc)
        self.assertIn("Dockerfile.python", dc)
        self.assertIn("ia_backend:", dc)
        self.assertIn("8000:80", dc)
        self.assertIn("5000:5000", dc)
        self.assertIn("visionprice-net", dc)

        with open(os.path.join(ROOT_DIR, ".dockerignore"), encoding="utf-8") as f:
            di = f.read()
        self.assertIn("!best.pt", di)
        self.assertTrue(os.path.exists(os.path.join(ROOT_DIR, "README.md")))


if __name__ == "__main__":
    unittest.main()
