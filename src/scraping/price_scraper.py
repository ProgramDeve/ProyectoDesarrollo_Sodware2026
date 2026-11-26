"""
Módulo de scraping de precios multi-tienda para VisionPrice.
"""

from __future__ import annotations

from concurrent.futures import ThreadPoolExecutor, as_completed
import json
import logging
import random
import re
import time
import unicodedata
from typing import Any
from urllib.parse import quote

import requests
from bs4 import BeautifulSoup

logger = logging.getLogger(__name__)

# ---------------------------------------------------------------------------
# CONFIGURACIÓN ANTI-BLOQUEO (WAF / CloudFront)
# ---------------------------------------------------------------------------
USER_AGENTS = [
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36",
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/123.0.0.0 Safari/537.36",
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:125.0) Gecko/20100101 Firefox/125.0",
    "Mozilla/5.0 (Macintosh; Intel Mac OS X 10.15; rv:124.0) Gecko/20100101 Firefox/124.0",
]


def obtener_headers() -> dict[str, str]:
    return {
        "User-Agent": random.choice(USER_AGENTS),
        "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8",
        "Accept-Language": "es-PE,es-ES;q=0.9,es;q=0.8,en;q=0.7",
        "Accept-Encoding": "gzip, deflate, br",
        "Connection": "keep-alive",
        "Upgrade-Insecure-Requests": "1",
    }


# ---------------------------------------------------------------------------
# CONSTANTES Y SINÓNIMOS DE RELEVANCIA
# ---------------------------------------------------------------------------
REQUEST_TIMEOUT: int = 12
MAX_RESULTADOS_POR_TIENDA: int = 6
MAX_WORKERS_SCRAPING: int = 5

# Accesorios que se excluyen SOLO si el usuario NO los buscó explícitamente
ACCESORIOS_RUIDO = [
    "mochila", "funda", "estuche", "maletin", "case", "carcasa",
    "mica", "protector", "bolso", "sticker", "vinilo", "limpiador",
    "juguete", "infantil", "minnie", "minni", "mickey", "disney",
    "folder", "cuaderno", "peluche", "parfum", "perfume", "colonia", "shampoo", "mousse",
]

# Si el usuario busca un equipo principal grande, evitamos que salgan accesorios baratos
ACCESORIOS_DE_EQUIPO_PRINCIPAL = [
    "cargador", "cable", "soporte", "base", "adaptador", "cooler",
    "hub", "mousepad", "pad mouse", "repuesto", "bateria para",
]

EQUIPOS_PRINCIPALES = {
    "laptop", "notebook", "computadora", "pc", "celular", "smartphone",
    "iphone", "tablet", "ipad", "consola", "nintendo switch", "playstation",
    "televisor", "monitor", "camara",
}

SINONIMOS_BUSQUEDA: dict[str, list[str]] = {
    "mouse": ["mouse", "raton"],
    "teclado": ["teclado", "keyboard"],
    "audifonos": ["audifono", "auricular", "headset", "earbuds", "airpods", "headphone"],
    "celular": ["celular", "smartphone", "iphone", "galaxy", "redmi", "xiaomi", "motorola", "honor", "poco"],
    "smartphone": ["celular", "smartphone", "iphone", "galaxy", "redmi", "xiaomi", "motorola", "honor"],
    "laptop": ["laptop", "notebook", "macbook", "portatil"],
    "computadora": ["computadora", "pc", "all in one", "desktop", "cpu"],
    "tablet": ["tablet", "ipad", "tab"],
    "smartwatch": ["smartwatch", "reloj inteligente", "watch", "smartband"],
    "parlante": ["parlante", "altavoz", "bocina", "speaker"],
    "camara": ["camara", "webcam", "gopro"],
    "cargador": ["cargador", "carga rapida"],
    "memoria usb": ["usb", "pendrive", "flash"],
    "power bank": ["power bank", "powerbank", "bateria externa", "bateria portatil"],
    "tripode": ["tripode"],
    "enchufe": ["enchufe", "tomacorriente", "supresor", "extension", "adaptador"],
    "mando": ["mando", "control", "gamepad", "joystick", "dualshock", "dualsense"],
    "memoria ram": ["memoria ram", "ddr4", "ddr5", "sodimm", "dimm"],
    "disco ssd": ["ssd", "estado solido", "nvme"],
    "disco hdd": ["disco duro", "hdd"],
    "tarjeta de video": ["tarjeta de video", "rtx", "gtx", "radeon", "geforce"],
}

STOPWORDS = {"de", "la", "el", "en", "con", "para", "por", "un", "una", "los", "las", "del", "al", "y"}


# ---------------------------------------------------------------------------
# UTILIDADES
# ---------------------------------------------------------------------------
def _quitar_tildes(texto: str) -> str:
    return "".join(
        c for c in unicodedata.normalize("NFD", texto.lower())
        if unicodedata.category(c) != "Mn"
    )


def _normalizar_precio(texto_precio: str) -> float | None:
    if not texto_precio:
        return None
    limpio = re.sub(r"[^\d.,]", "", texto_precio)
    if "," in limpio and "." in limpio:
        if limpio.rfind(",") > limpio.rfind("."):
            limpio = limpio.replace(".", "").replace(",", ".")
        else:
            limpio = limpio.replace(",", "")
    elif "," in limpio:
        partes = limpio.split(",")
        if len(partes[-1]) == 2:
            limpio = limpio.replace(",", ".")
        else:
            limpio = limpio.replace(",", "")
    elif "." in limpio:
        if limpio.count(".") > 1:
            limpio = limpio.replace(".", "")
        elif len(limpio.split(".")[-1]) == 3:
            limpio = limpio.replace(".", "")
    try:
        return float(limpio)
    except ValueError:
        return None


def _es_relevante_para_termino(titulo: str, termino: str | None) -> bool:
    """Verifica que el título corresponda realmente al término buscado y no sea relleno de supermercado."""
    titulo_norm = _quitar_tildes(titulo)
    termino_norm = _quitar_tildes(termino or "").strip()

    # Excluir fundas/mochilas/estuches salvo que el usuario los haya pedido
    for ruido in ACCESORIOS_RUIDO:
        if ruido in titulo_norm and ruido not in termino_norm:
            return False

    if not termino_norm:
        return True

    # Evitar mousepads cuando se busca un mouse real
    if termino_norm == "mouse" and ("mousepad" in titulo_norm or "mouse pad" in titulo_norm or "pad mouse" in titulo_norm):
        return False

    # Si busca un equipo principal (ej. laptop/celular/cámara), excluir cables/soportes/cargadores sueltos
    if any(eq in termino_norm for eq in EQUIPOS_PRINCIPALES):
        for acc in ACCESORIOS_DE_EQUIPO_PRINCIPAL:
            if acc in titulo_norm and acc not in termino_norm:
                return False

    # Construir palabras clave válidas para confirmar que el título sí trata del producto
    claves_validas: list[str] = []
    for clave, lista_sin in SINONIMOS_BUSQUEDA.items():
        if clave in termino_norm or termino_norm in clave:
            claves_validas.extend(_quitar_tildes(s) for s in lista_sin)

    palabras_termino = [p for p in re.split(r"\s+", termino_norm) if len(p) >= 2 and p not in STOPWORDS]
    claves_validas.extend(palabras_termino)

    if not claves_validas:
        return True

    return any(clave in titulo_norm for clave in set(claves_validas))


def _construir_resultado(
    tienda: str,
    titulo: str,
    precio: float | None,
    moneda: str,
    url: str,
    termino: str | None = None,
) -> dict[str, Any] | None:
    if precio is None or precio <= 0 or not titulo or not titulo.strip():
        return None
    if not _es_relevante_para_termino(titulo, termino):
        return None
    return {
        "tienda": tienda,
        "titulo": titulo.strip()[:200],
        "precio": round(precio, 2),
        "moneda": moneda,
        "url": url,
    }


# ---------------------------------------------------------------------------
# SCRAPERS
# ---------------------------------------------------------------------------
def _scrapear_vtex(tienda: str, dominio: str, termino: str) -> list[dict[str, Any]]:
    url = f"https://www.{dominio}/api/catalog_system/pub/products/search?ft={quote(termino)}"
    try:
        response = requests.get(url, headers=obtener_headers(), timeout=REQUEST_TIMEOUT)
        if response.status_code not in (200, 206):
            logger.warning("%s status %d para '%s'", tienda, response.status_code, termino)
            return []
        data = response.json()
    except Exception as e:
        logger.warning("%s falló para '%s': %s", tienda, termino, e)
        return []

    if not isinstance(data, list):
        return []

    resultados = []
    # Revisamos hasta 15 items de la API para quedarnos con los relevantes hasta MAX_RESULTADOS_POR_TIENDA
    for item in data[:15]:
        if len(resultados) >= MAX_RESULTADOS_POR_TIENDA:
            break
        try:
            nombre = item.get("productName", "")
            link_text = item.get("linkText", "")
            producto_url = f"https://www.{dominio}/{link_text}/p" if link_text else ""
            precio = None
            items = item.get("items", [])
            if items and isinstance(items, list):
                sellers = items[0].get("sellers", [])
                if sellers and isinstance(sellers, list):
                    offer = sellers[0].get("commertialOffer", {})
                    precio = offer.get("Price")
            resultado = _construir_resultado(tienda, nombre, precio, "S/", producto_url, termino)
            if resultado:
                resultados.append(resultado)
        except Exception as e:
            logger.debug("Error parseando item de %s: %s", tienda, e)
            continue
    return resultados


def _scrapear_plazavea(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Plaza Vea", "plazavea.com.pe", termino)


def _scrapear_coolbox(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Coolbox", "coolbox.pe", termino)


def _scrapear_oechsle(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Oechsle", "oechsle.pe", termino)


def _scrapear_metro(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Metro", "metro.pe", termino)


def _scrapear_tottus(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Tottus", "tottus.com.pe", termino)


def _scrapear_wong(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Wong", "wong.pe", termino)


def _scrapear_vivanda(termino: str) -> list[dict[str, Any]]:
    return _scrapear_vtex("Vivanda", "vivanda.com.pe", termino)


def _scrapear_ripley(termino: str) -> list[dict[str, Any]]:
    url = f"https://simple.ripley.com.pe/search/{quote(termino)}"
    try:
        response = requests.get(url, headers=obtener_headers(), timeout=REQUEST_TIMEOUT)
        response.raise_for_status()
    except requests.RequestException as e:
        logger.warning("Ripley falló para '%s': %s", termino, e)
        return []

    soup = BeautifulSoup(response.text, "html.parser")
    next_data_script = soup.find("script", id="__NEXT_DATA__")
    if not next_data_script or not next_data_script.string:
        return []

    try:
        data = json.loads(next_data_script.string)
    except json.JSONDecodeError:
        return []

    def _buscar_lista_productos(nodo):
        if isinstance(nodo, list) and nodo:
            primer = nodo[0]
            if isinstance(primer, dict):
                claves = set(primer.keys())
                if ("name" in claves or "productName" in claves or "title" in claves) and any("price" in k.lower() for k in claves):
                    return nodo
            for hijo in nodo:
                encontrado = _buscar_lista_productos(hijo)
                if encontrado:
                    return encontrado
        elif isinstance(nodo, dict):
            for valor in nodo.values():
                encontrado = _buscar_lista_productos(valor)
                if encontrado:
                    return encontrado
        return None

    productos = _buscar_lista_productos(data)
    if not productos:
        return []

    resultados = []
    vistos = set()
    for prod in productos[:15]:
        if len(resultados) >= MAX_RESULTADOS_POR_TIENDA:
            break
        try:
            nombre = prod.get("name") or prod.get("productName") or prod.get("title") or ""
            if not nombre or nombre in vistos:
                continue
            precio = None
            for clave, valor in prod.items():
                if "price" in clave.lower() and isinstance(valor, (int, float)) and valor > 0:
                    precio = float(valor)
                    break
            if precio is None:
                continue
            url_prod = prod.get("url") or prod.get("link") or prod.get("slug") or ""
            if url_prod and not url_prod.startswith("http"):
                url_prod = "https://simple.ripley.com.pe" + url_prod
            vistos.add(nombre)
            resultado = _construir_resultado("Ripley", nombre, precio, "S/", url_prod, termino)
            if resultado:
                resultados.append(resultado)
        except Exception:
            continue
    return resultados


def _scrapear_hiraoka(termino: str) -> list[dict[str, Any]]:
    url = f"https://www.hiraoka.com.pe/catalogsearch/result/?q={quote(termino)}"
    try:
        response = requests.get(url, headers=obtener_headers(), timeout=REQUEST_TIMEOUT)
        response.raise_for_status()
    except requests.RequestException:
        return []

    soup = BeautifulSoup(response.text, "html.parser")
    items = soup.select("li.item.product")
    if not items:
        return []

    resultados = []
    vistos = set()
    for item in items:
        if len(resultados) >= MAX_RESULTADOS_POR_TIENDA:
            break
        try:
            titulo_el = item.select_one("a.product-item-link") or item.select_one("h3") or item.select_one("h2")
            titulo = titulo_el.get_text(strip=True) if titulo_el else ""
            if not titulo or len(titulo) < 4 or titulo in vistos:
                continue
            precio_el = item.select_one("span.price")
            if not precio_el:
                price_box = item.select_one(".price-box")
                if price_box:
                    precio_el = price_box.select_one("[class*='price']")
            if not precio_el:
                continue
            precio = _normalizar_precio(precio_el.get_text(strip=True))
            if precio is None:
                continue
            link_el = item.select_one("a.product-item-link[href]") or item.select_one("a[href]")
            producto_url = link_el["href"] if link_el else ""
            if producto_url and not producto_url.startswith("http"):
                producto_url = "https://www.hiraoka.com.pe" + producto_url
            vistos.add(titulo)
            resultado = _construir_resultado("Hiraoka", titulo, precio, "S/", producto_url, termino)
            if resultado:
                resultados.append(resultado)
        except Exception:
            continue
    return resultados


# ---------------------------------------------------------------------------
# FUNCIÓN PÚBLICA
# ---------------------------------------------------------------------------
def buscar_precios(termino: str) -> dict[str, Any]:
    if not termino or not termino.strip():
        return {
            "exito": False,
            "termino": termino,
            "total": 0,
            "resultados": [],
            "errores": ["El término no puede estar vacío"],
        }

    termino = termino.strip()
    errores: list[str] = []
    resultados: list[dict[str, Any]] = []

    scrapers = [
        ("Plaza Vea", _scrapear_plazavea),
        ("Ripley", _scrapear_ripley),
        ("Coolbox", _scrapear_coolbox),
        ("Oechsle", _scrapear_oechsle),
        ("Hiraoka", _scrapear_hiraoka),
        ("Metro", _scrapear_metro),
        ("Tottus", _scrapear_tottus),
        ("Wong", _scrapear_wong),
    ]

    # Consulta en paralelo (1 petición por tienda distinta → ~3 segundos en lugar de 45s)
    with ThreadPoolExecutor(max_workers=MAX_WORKERS_SCRAPING) as executor:
        futuros = {executor.submit(funcion, termino): nombre for nombre, funcion in scrapers}
        for futuro in as_completed(futuros):
            nombre = futuros[futuro]
            try:
                resultados.extend(futuro.result())
            except Exception as e:
                errores.append(f"{nombre}: {str(e)}")

    resultados.sort(key=lambda r: r["precio"])

    return {
        "exito": len(resultados) > 0,
        "termino": termino,
        "total": len(resultados),
        "resultados": resultados,
        "errores": errores,
    }
