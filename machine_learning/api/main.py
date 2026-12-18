from __future__ import annotations

import sys
from pathlib import Path

ML_ROOT = Path(__file__).resolve().parent.parent
if str(ML_ROOT) not in sys.path:
    sys.path.insert(0, str(ML_ROOT))

from fastapi import FastAPI
from api.routes import router

app = FastAPI(
    title="Empresa Minera Porco - Servicio de Machine Learning",
    description=(
        "API REST con Isolation Forest y Sistema Experto complementario para "
        "análisis de movimientos de tierra (dataset experimental) y condiciones de sensores."
    ),
    version="1.0.0",
)

app.include_router(router)
