from __future__ import annotations

from pathlib import Path
from typing import Any
import pandas as pd

from models.preprocessing import EXPERIMENTAL_SOURCES, KAGGLE_SOURCE
from services.prediction_service import EXPERIMENTAL_DATASETS, analyze_records


def analyze_kaggle_sample(
    limit: int = 25,
    offset: int = 0,
    source_type: str = KAGGLE_SOURCE,
    dataset_path: Path | None = None,
) -> list[dict[str, Any]]:
    """
    Ejecuta análisis batch controlado sobre registros reales de cualquiera de los
    datasets experimentales (movimientos de tierra, gases dinámicos o signos vitales)
    sin mezclarlos con sensores de Porco Illapa.
    """
    if source_type not in EXPERIMENTAL_SOURCES:
        raise ValueError(f"Fuente experimental no soportada: {source_type}")

    resolved_path = dataset_path or EXPERIMENTAL_DATASETS[source_type]["dataset_path"]
    if not resolved_path.exists():
        raise FileNotFoundError(f"Dataset no encontrado en: {resolved_path}")

    df = pd.read_csv(resolved_path, low_memory=False)
    slice_df = df.iloc[offset : offset + max(1, min(limit, 200))].copy()
    records = slice_df.where(pd.notna(slice_df), None).to_dict(orient="records")
    return analyze_records(source_type=source_type, records=records, persist_history=True)
