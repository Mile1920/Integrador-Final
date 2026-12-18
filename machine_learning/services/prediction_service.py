from __future__ import annotations

import hashlib
import json
from datetime import datetime, timezone
from pathlib import Path
from typing import Any
import pandas as pd

from models.expert_system import evaluate_expert_rules
from models.isolation_forest import IsolationForestAnomalyModel
from models.model_registry import MODEL_CATALOG, load_saved_benchmarks, run_and_save_all_benchmarks
from models.preprocessing import (
    EXPERIMENTAL_SOURCES,
    KAGGLE_GAS_SOURCE,
    KAGGLE_SOURCE,
    KAGGLE_VITALS_SOURCE,
    PORCO_AMBIENT_SOURCE,
    PORCO_GASES_SOURCE,
    PORCO_STRUCTURAL_SOURCE,
    PORCO_VITALS_SOURCE,
    prepare_experimental_records,
    prepare_gas_dataframe,
    prepare_kaggle_dataframe,
    prepare_sensor_records,
    prepare_vitals_dataframe,
)

BASE_DIR = Path(__file__).resolve().parent.parent
DATASETS_DIR = BASE_DIR / "datasets"
OUTPUTS_DIR = BASE_DIR / "outputs"
DEFAULT_KAGGLE_CSV = DATASETS_DIR / "Global_Landslide_Catalog_Export.csv"

MODEL_FILES = {
    KAGGLE_SOURCE: OUTPUTS_DIR / "isolation_forest_kaggle.joblib",
    KAGGLE_GAS_SOURCE: OUTPUTS_DIR / "isolation_forest_gas_array.joblib",
    KAGGLE_VITALS_SOURCE: OUTPUTS_DIR / "isolation_forest_patient_vitals.joblib",
    PORCO_GASES_SOURCE: OUTPUTS_DIR / "isolation_forest_porco_gases.joblib",
    PORCO_VITALS_SOURCE: OUTPUTS_DIR / "isolation_forest_porco_vitals.joblib",
    PORCO_STRUCTURAL_SOURCE: OUTPUTS_DIR / "isolation_forest_porco_structural.joblib",
    PORCO_AMBIENT_SOURCE: OUTPUTS_DIR / "isolation_forest_porco_ambient.joblib",
}

HISTORY_FILE = OUTPUTS_DIR / "analyses_history.json"
TRAINING_METRICS_FILE = OUTPUTS_DIR / "training_metrics.json"

EXPERIMENTAL_DATASETS: dict[str, dict[str, Any]] = {
    KAGGLE_SOURCE: {
        "dataset_path": DATASETS_DIR / "Global_Landslide_Catalog_Export.csv",
        "metrics_path": OUTPUTS_DIR / "training_metrics.json",
        "preparer": prepare_kaggle_dataframe,
        "origin_label": "NASA Global Landslide Catalog Export (pratul007 Kaggle reference)",
    },
    KAGGLE_GAS_SOURCE: {
        "dataset_path": DATASETS_DIR / "gas_sensor_dynamic_sample.csv",
        "metrics_path": OUTPUTS_DIR / "training_metrics_gas.json",
        "preparer": prepare_gas_dataframe,
        "origin_label": "UCI Gas Sensor Array Under Dynamic Gas Mixtures (uciml Kaggle)",
    },
    KAGGLE_VITALS_SOURCE: {
        "dataset_path": DATASETS_DIR / "patient_vitals_monitoring.csv",
        "metrics_path": OUTPUTS_DIR / "training_metrics_vitals.json",
        "preparer": prepare_vitals_dataframe,
        "origin_label": "Patient Healthcare Monitoring System - Signos Vitales (gourangomandal Kaggle)",
    },
}


def _compute_record_hash(source_type: str, raw_record: dict[str, Any]) -> str:
    canonical = json.dumps({"source_type": source_type, "record": raw_record}, sort_keys=True, ensure_ascii=False, default=str)
    return hashlib.sha256(canonical.encode("utf-8")).hexdigest()


def load_model(source_type: str = KAGGLE_SOURCE) -> IsolationForestAnomalyModel:
    model_path = MODEL_FILES.get(source_type)
    if not model_path or not model_path.exists():
        raise FileNotFoundError(f"No existe modelo entrenado para la fuente '{source_type}'.")
    return IsolationForestAnomalyModel.load(model_path)


def get_model_status() -> dict[str, Any]:
    models_info: dict[str, Any] = {}
    for source, path in MODEL_FILES.items():
        if path.exists():
            try:
                loaded = IsolationForestAnomalyModel.load(path)
                models_info[source] = {
                    "trained": True,
                    "artifact": path.name,
                    **loaded.training_summary,
                }
            except Exception as exc:
                models_info[source] = {"trained": False, "error": str(exc)}
        else:
            models_info[source] = {"trained": False}

    metrics_by_source: dict[str, Any] = {}
    for src, cfg in EXPERIMENTAL_DATASETS.items():
        m_path: Path = cfg["metrics_path"]
        if m_path.exists():
            try:
                metrics_by_source[src] = json.loads(m_path.read_text(encoding="utf-8"))
            except Exception:
                pass

    training_metrics = metrics_by_source.get(KAGGLE_SOURCE)

    return {
        "service": "Mina Porco ML Service",
        "algorithm": "IsolationForest",
        "available_sources": list(MODEL_FILES.keys()),
        "model_catalog": MODEL_CATALOG,
        "models": models_info,
        "experimental_metrics": training_metrics,
        "experimental_metrics_by_source": metrics_by_source,
        "modular_benchmarks": load_saved_benchmarks(),
    }


def train_kaggle_model(
    n_estimators: int = 200,
    contamination: float = 0.02,
    random_state: int = 42,
    dataset_path: Path | None = None,
    max_rows: int | None = None,
    run_experiments: bool = True,
    persist_artifacts: bool = True,
    source_type: str = KAGGLE_SOURCE,
) -> dict[str, Any]:
    if source_type not in EXPERIMENTAL_SOURCES:
        raise ValueError(f"Fuente experimental no soportada para entrenamiento: {source_type}")

    cfg = EXPERIMENTAL_DATASETS[source_type]
    resolved_path: Path = dataset_path or cfg["dataset_path"]
    if not resolved_path.exists():
        raise FileNotFoundError(f"Dataset experimental ({source_type}) no encontrado en: {resolved_path}")

    df_raw = pd.read_csv(resolved_path, nrows=max_rows, low_memory=False)
    preparer = cfg["preparer"]
    prepared = preparer(df_raw)

    # Evaluación experimental comparativa para distintas tasas de contaminación
    experiments = []
    if run_experiments:
        for c in [0.01, 0.02, 0.05]:
            exp_model = IsolationForestAnomalyModel(
                n_estimators=n_estimators,
                contamination=c,
                random_state=random_state,
                source_type=source_type,
            )
            exp_summary = exp_model.fit(prepared.features)
            experiments.append(
                {
                    "contamination": c,
                    "normal_count": exp_summary["normal_count"],
                    "anomaly_count": exp_summary["anomaly_count"],
                    "anomaly_rate": exp_summary["anomaly_rate"],
                    "score_min": exp_summary["score_min"],
                    "score_median": exp_summary["score_median"],
                    "score_max": exp_summary["score_max"],
                }
            )

    model = IsolationForestAnomalyModel(
        n_estimators=n_estimators,
        contamination=contamination,
        random_state=random_state,
        source_type=source_type,
    )
    summary = model.fit(
        prepared.features,
        extra_summary={
            "dataset_origin": cfg["origin_label"],
            "data_origin_type": "kaggle_experimental",
            "rows_raw": prepared.rows_raw,
            "duplicates_removed": prepared.duplicates_removed,
            "nulls_imputed": prepared.nulls_imputed,
        },
    )
    if persist_artifacts:
        model.save(MODEL_FILES[source_type])

        OUTPUTS_DIR.mkdir(parents=True, exist_ok=True)
        metrics_path: Path = cfg["metrics_path"]
        metrics_path.write_text(
            json.dumps(
                {
                    "source_type": source_type,
                    "dataset": resolved_path.name,
                    "origin_label": cfg["origin_label"],
                    "rows_raw": prepared.rows_raw,
                    "rows_clean": prepared.rows_clean,
                    "features": prepared.feature_names,
                    "experiments": experiments,
                    "selected_configuration": {
                        "n_estimators": n_estimators,
                        "contamination": contamination,
                        "random_state": random_state,
                    },
                    "note": "Configuración experimental de referencia; requiere validación continua antes de uso productivo.",
                },
                indent=2,
                ensure_ascii=False,
            ),
            encoding="utf-8",
        )

    return {
        "source_type": source_type,
        "summary": summary,
        "experiments": experiments,
        "artifact": str(MODEL_FILES[source_type]),
    }


def train_sensor_profile(
    source_type: str,
    records: list[dict[str, Any]],
    n_estimators: int = 200,
    contamination: float = 0.02,
    random_state: int = 42,
    allowed_features: list[str] | None = None,
) -> dict[str, Any]:
    if source_type not in {PORCO_GASES_SOURCE, PORCO_VITALS_SOURCE, PORCO_STRUCTURAL_SOURCE, PORCO_AMBIENT_SOURCE}:
        raise ValueError(f"Fuente de sensores no soportada: {source_type}")

    prepared = prepare_sensor_records(records, allowed_features=allowed_features)
    if prepared.rows_clean < 5:
        raise ValueError("Se requieren al menos 5 registros válidos para entrenar un modelo de sensores.")

    model = IsolationForestAnomalyModel(
        n_estimators=n_estimators,
        contamination=contamination,
        random_state=random_state,
        source_type=source_type,
    )
    summary = model.fit(
        prepared.features,
        extra_summary={
            "dataset_origin": "Sensores Centro Minero Porco Illapa",
            "data_origin_type": "porco_sensors",
            "rows_raw": prepared.rows_raw,
            "duplicates_removed": prepared.duplicates_removed,
            "nulls_imputed": prepared.nulls_imputed,
        },
    )
    model.save(MODEL_FILES[source_type])
    return {"summary": summary, "artifact": str(MODEL_FILES[source_type])}


def analyze_records(
    source_type: str,
    records: list[dict[str, Any]],
    area_id: int | None = None,
    area_name: str | None = None,
    validated_rules: list[dict[str, Any]] | None = None,
    persist_history: bool = True,
) -> list[dict[str, Any]]:
    if not records:
        raise ValueError("La lista de registros para analizar no puede estar vacía.")

    if source_type in EXPERIMENTAL_SOURCES:
        model = load_model(source_type)
        prepared = prepare_experimental_records(source_type, records)
        origin_scope = "kaggle_experimental"
    else:
        origin_scope = "porco_sensors"
        model_path = MODEL_FILES.get(source_type)
        mpu_sw_fields = {
            "aceleracion_x_g",
            "aceleracion_y_g",
            "aceleracion_z_g",
            "giroscopio_x_dps",
            "giroscopio_y_dps",
            "giroscopio_z_dps",
            "vibracion_detectada",
        }
        has_new_mpu_fields = any(
            any(rec.get(k) is not None for k in mpu_sw_fields)
            for rec in records
        )
        if source_type == PORCO_VITALS_SOURCE and (not model_path or not model_path.exists()):
            if len(records) >= 5:
                train_sensor_profile(PORCO_VITALS_SOURCE, records)
            else:
                baseline_vitals = [
                    {"bpm": 68.0, "spo2": 97.5},
                    {"bpm": 74.0, "spo2": 98.0},
                    {"bpm": 80.0, "spo2": 97.0},
                    {"bpm": 86.0, "spo2": 96.5},
                    {"bpm": 92.0, "spo2": 96.0},
                ]
                train_sensor_profile(PORCO_VITALS_SOURCE, baseline_vitals + records)
        elif source_type in {PORCO_GASES_SOURCE, PORCO_STRUCTURAL_SOURCE} and len(records) >= 5:
            if not model_path or not model_path.exists():
                train_sensor_profile(source_type, records)
            elif has_new_mpu_fields:
                existing_model = load_model(source_type)
                if not any(f in existing_model.feature_names for f in mpu_sw_fields):
                    train_sensor_profile(source_type, records)

        model = load_model(source_type)
        prepared = prepare_sensor_records(records, allowed_features=model.feature_names)

    predictions = model.predict_batch(prepared.features)
    analyzed_at = datetime.now(timezone.utc).isoformat()
    consolidated: list[dict[str, Any]] = []

    for idx, pred in enumerate(predictions):
        raw_rec = records[idx] if idx < len(records) else {}
        expert = evaluate_expert_rules(
            source_type=source_type,
            raw_values=raw_rec,
            ml_prediction=pred["prediction"],
            validated_rules=validated_rules,
        )

        record_hash = _compute_record_hash(source_type, raw_rec)
        top_vars = pred["contributing_variables"]
        if pred["prediction"] == -1:
            desc = (
                "Observación estadística anómala detectada por IsolationForest"
                + (f" (principales variables desviadas: {', '.join(top_vars)})." if top_vars else ".")
            )
        else:
            desc = "Observación dentro del patrón estadístico normal del modelo."

        tech_notes = (
            f"Puntuación relativa decision_function={pred['anomaly_score']} (no es probabilidad de derrumbe). "
            f"Sistema Experto: {expert['status']} ({expert['normative_note']})."
        )

        item = {
            "analysis_uuid": record_hash[:16],
            "record_hash": record_hash,
            "analyzed_at": analyzed_at,
            "source_type": source_type,
            "origin_scope": origin_scope,
            "algorithm": "IsolationForest",
            "area_id": raw_rec.get("area_id", area_id),
            "area_name": raw_rec.get("area_name", area_name),
            "recorded_at": raw_rec.get("event_date") or raw_rec.get("recibido_en") or raw_rec.get("timestamp"),
            "latitude": raw_rec.get("latitude"),
            "longitude": raw_rec.get("longitude"),
            "variables_analyzed": model.feature_names,
            "raw_values": raw_rec,
            "processed_values": pred["feature_values"],
            "ml_prediction": pred["prediction"],
            "classification": pred["classification"],
            "anomaly_score": pred["anomaly_score"],
            "contributing_variables": top_vars,
            "variable_deviations": pred["variable_deviations"],
            "expert_system": expert,
            "status": expert["status"] if expert["priority_over_ml"] else (
                "REVISION_TECNICA" if pred["prediction"] == -1 else "NORMAL"
            ),
            "description": desc,
            "technical_notes": tech_notes,
        }
        consolidated.append(item)

    if persist_history:
        _append_history(consolidated)

    return consolidated


def _append_history(items: list[dict[str, Any]], max_items: int = 500) -> None:
    OUTPUTS_DIR.mkdir(parents=True, exist_ok=True)
    existing: list[dict[str, Any]] = []
    if HISTORY_FILE.exists():
        try:
            existing = json.loads(HISTORY_FILE.read_text(encoding="utf-8"))
        except Exception:
            existing = []

    seen_hashes = {row.get("record_hash") for row in existing if row.get("record_hash")}
    for item in items:
        if item["record_hash"] not in seen_hashes:
            existing.insert(0, item)
            seen_hashes.add(item["record_hash"])

    HISTORY_FILE.write_text(
        json.dumps(existing[:max_items], indent=2, ensure_ascii=False),
        encoding="utf-8",
    )


def get_history(source_type: str | None = None, limit: int = 50) -> list[dict[str, Any]]:
    if not HISTORY_FILE.exists():
        return []
    try:
        rows = json.loads(HISTORY_FILE.read_text(encoding="utf-8"))
    except Exception:
        return []
    if source_type:
        rows = [r for r in rows if r.get("source_type") == source_type]
    return rows[: max(1, min(limit, 500))]
