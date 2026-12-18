from __future__ import annotations

import json
import os
import time

os.environ.setdefault("LOKY_MAX_CPU_COUNT", "1")
from datetime import datetime, timezone
from pathlib import Path
from typing import Any

import numpy as np
import pandas as pd
from sklearn.ensemble import HistGradientBoostingClassifier, IsolationForest, RandomForestClassifier
from sklearn.metrics import accuracy_score, confusion_matrix, f1_score, precision_score, recall_score
from sklearn.model_selection import train_test_split
from sklearn.neighbors import LocalOutlierFactor

from models.preprocessing import (
    KAGGLE_GAS_SOURCE,
    KAGGLE_SOURCE,
    KAGGLE_VITALS_SOURCE,
    build_numeric_pipeline,
    prepare_gas_dataframe,
    prepare_kaggle_dataframe,
    prepare_vitals_dataframe,
)

BASE_DIR = Path(__file__).resolve().parent.parent
DATASETS_DIR = BASE_DIR / "datasets"
OUTPUTS_DIR = BASE_DIR / "outputs"
BENCHMARKS_FILE = OUTPUTS_DIR / "model_benchmarks.json"

MODEL_CATALOG: list[dict[str, Any]] = [
    {
        "key": "IsolationForest",
        "name": "Isolation Forest (Principal)",
        "family": "Detección No Supervisada de Anomalías",
        "role": "Modelo principal de detección de observaciones atípicas mediante aislamiento recursivo en árboles aleatorios.",
        "supports_probabilities": False,
        "status": "ACTIVO_PRINCIPAL",
    },
    {
        "key": "LocalOutlierFactor",
        "name": "Local Outlier Factor (LOF)",
        "family": "Detección de Anomalías por Densidad Local",
        "role": "Modelo complementario no supervisado que identifica desviaciones locales de densidad frente a vecinos cercanos.",
        "supports_probabilities": False,
        "status": "ACTIVO_COMPLEMENTARIO",
    },
    {
        "key": "RandomForest",
        "name": "Random Forest Classifier",
        "family": "Aprendizaje Supervisado / Ensamble Bagging",
        "role": "Clasificación supervisada y estimación probabilística calibrada cuando existen etiquetas de referencia válidas.",
        "supports_probabilities": True,
        "status": "ACTIVO_CON_ETIQUETAS",
    },
    {
        "key": "XGBoost_HistGB",
        "name": "Gradient Boosting (XGBoost / HistGB)",
        "family": "Aprendizaje Supervisado / Boosting de Gradiente",
        "role": "Modelo de alto rendimiento por árboles potenciados por gradiente para contraste supervisado y ranking de riesgo.",
        "supports_probabilities": True,
        "status": "ACTIVO_CON_ETIQUETAS",
    },
    {
        "key": "TemporalRiskIndex",
        "name": "Analizador Temporal e Índice de Riesgo",
        "family": "Análisis de Series Temporales + Umbrales Normativos",
        "role": "Agrega tendencias por ventana temporal y calcula el Índice de Riesgo Operativo (0-100) sin inventar probabilidades.",
        "supports_probabilities": False,
        "status": "ACTIVO_TEMPORAL",
    },
]


def _extract_reference_labels(source_type: str, df_raw: pd.DataFrame) -> tuple[np.ndarray | None, str | None, list[str] | None]:
    """
    Extrae etiquetas de referencia (0=normal, 1=anómalo/alerta) ÚNICAMENTE cuando el dataset
    dispone de columnas de referencia reales independientes de las features de entrada.
    """
    df_dedup = df_raw.drop_duplicates().reset_index(drop=True)

    if source_type == KAGGLE_VITALS_SOURCE:
        # Las columnas '* Alert' y 'Fall Detection' son etiquetas de referencia del dataset clínico.
        # Para evitar fuga trivial cuando se evalúa contra las alertas clínicas, excluimos fall_detected si se incluye en y_ref.
        cond = pd.Series(False, index=df_dedup.index)
        for col in ("Heart Rate Alert", "SpO2 Level Alert", "Blood Pressure Alert", "Temperature Alert"):
            if col in df_dedup.columns:
                cond = cond | (df_dedup[col].astype(str).str.strip().str.upper() == "ABNORMAL")
        if cond.any() and (~cond).any():
            return (
                cond.astype(int).to_numpy(),
                "Etiquetas clínicas de referencia del dataset (Heart Rate / SpO2 / BP / Temp Alert = ABNORMAL)",
                ["heart_rate_bpm", "spo2_pct", "systolic_bp_mmhg", "diastolic_bp_mmhg", "pulse_pressure_mmhg", "body_temp_c", "data_accuracy_pct"],
            )

    if source_type == KAGGLE_GAS_SOURCE:
        # En el arreglo de 16 sensores MOX, evaluamos los canales físicos ch_1..ch_16 frente a pulsos altos de gas inyectado en laboratorio
        co = pd.to_numeric(df_dedup.get("co_conc_ppm", 0), errors="coerce").fillna(0)
        ch4 = pd.to_numeric(df_dedup.get("methane_conc_ppm", 0), errors="coerce").fillna(0)
        eth = pd.to_numeric(df_dedup.get("ethylene_conc_ppm", 0), errors="coerce").fillna(0)
        cond = (co >= 350.0) | (ch4 >= 180.0) | (eth >= 14.0)
        if cond.any() and (~cond).any():
            return (
                cond.astype(int).to_numpy(),
                "Etiqueta experimental de laboratorio: pulso de alta concentración de gas (CO >= 350 ppm, CH4 >= 180 ppm o Etileno >= 14 ppm) evaluando los 16 canales ch_1..ch_16",
                [f"ch_{i}" for i in range(1, 17)],
            )

    # Para kaggle_landslide_catalog no existen etiquetas negativas supervisadas (todos son eventos reportados)
    return None, None, None


def _compute_supervised_metrics(y_true: np.ndarray, y_pred_binary: np.ndarray) -> dict[str, Any]:
    cm = confusion_matrix(y_true, y_pred_binary, labels=[0, 1])
    tn, fp, fn, tp = (int(cm[0, 0]), int(cm[0, 1]), int(cm[1, 0]), int(cm[1, 1]))
    return {
        "precision": round(float(precision_score(y_true, y_pred_binary, zero_division=0)), 4),
        "recall": round(float(recall_score(y_true, y_pred_binary, zero_division=0)), 4),
        "f1_score": round(float(f1_score(y_true, y_pred_binary, zero_division=0)), 4),
        "accuracy": round(float(accuracy_score(y_true, y_pred_binary)), 4),
        "confusion_matrix": {
            "tn": tn,
            "fp": fp,
            "fn": fn,
            "tp": tp,
        },
    }


def benchmark_models_for_source(
    source_type: str,
    max_rows: int = 3000,
    contamination: float = 0.02,
    random_state: int = 42,
) -> dict[str, Any]:
    source_map = {
        KAGGLE_SOURCE: (DATASETS_DIR / "Global_Landslide_Catalog_Export.csv", prepare_kaggle_dataframe),
        KAGGLE_GAS_SOURCE: (DATASETS_DIR / "gas_sensor_dynamic_sample.csv", prepare_gas_dataframe),
        KAGGLE_VITALS_SOURCE: (DATASETS_DIR / "patient_vitals_monitoring.csv", prepare_vitals_dataframe),
    }
    if source_type not in source_map:
        raise ValueError(f"Fuente no soportada para benchmark modular: {source_type}")

    csv_path, preparer = source_map[source_type]
    if not csv_path.exists():
        raise FileNotFoundError(f"Dataset no encontrado: {csv_path}")

    df_raw = pd.read_csv(csv_path, nrows=max_rows, low_memory=False)
    prepared = preparer(df_raw)
    X_full = prepared.features

    y_ref, ref_description, eval_feature_subset = _extract_reference_labels(source_type, df_raw)
    X_eval = X_full[eval_feature_subset] if eval_feature_subset else X_full

    pipe = build_numeric_pipeline()
    X_scaled = pipe.fit_transform(X_eval)

    results: list[dict[str, Any]] = []

    # 1. Isolation Forest (No supervisado principal)
    t0 = time.perf_counter()
    iforest = IsolationForest(n_estimators=150, contamination=contamination, random_state=random_state, n_jobs=1)
    if_preds = iforest.fit_predict(X_scaled)
    if_scores = iforest.decision_function(X_scaled)
    if_ms = round((time.perf_counter() - t0) * 1000, 2)
    if_anom = int((if_preds == -1).sum())
    if_entry: dict[str, Any] = {
        "model_key": "IsolationForest",
        "model_name": "Isolation Forest (Principal)",
        "family": "No Supervisado (Aislamiento)",
        "samples_evaluated": int(len(X_eval)),
        "execution_time_ms": if_ms,
        "normal_count": int((if_preds == 1).sum()),
        "anomaly_count": if_anom,
        "anomaly_rate": round(if_anom / max(len(X_eval), 1), 4),
        "score_min": round(float(np.min(if_scores)), 4),
        "score_median": round(float(np.median(if_scores)), 4),
        "score_max": round(float(np.max(if_scores)), 4),
        "supervised_metrics_available": False,
        "supervised_note": "Modelo no supervisado; detecta valores extremos sin requerir etiquetas previas.",
    }
    results.append(if_entry)

    # 2. Local Outlier Factor (No supervisado adicional por densidad)
    t0 = time.perf_counter()
    lof = LocalOutlierFactor(n_neighbors=20, contamination=contamination, novelty=False, n_jobs=1)
    lof_preds = lof.fit_predict(X_scaled)
    lof_scores = lof.negative_outlier_factor_
    lof_ms = round((time.perf_counter() - t0) * 1000, 2)
    lof_anom = int((lof_preds == -1).sum())
    lof_entry: dict[str, Any] = {
        "model_key": "LocalOutlierFactor",
        "model_name": "Local Outlier Factor (LOF)",
        "family": "No Supervisado (Densidad Local)",
        "samples_evaluated": int(len(X_eval)),
        "execution_time_ms": lof_ms,
        "normal_count": int((lof_preds == 1).sum()),
        "anomaly_count": lof_anom,
        "anomaly_rate": round(lof_anom / max(len(X_eval), 1), 4),
        "score_min": round(float(np.min(lof_scores)), 4),
        "score_median": round(float(np.median(lof_scores)), 4),
        "score_max": round(float(np.max(lof_scores)), 4),
        "supervised_metrics_available": False,
        "supervised_note": "Compara la densidad local de cada punto con la de sus vecinos más cercanos.",
    }
    results.append(lof_entry)

    # 3. Evaluación supervisada (Random Forest y Gradient Boosting / XGBoost) SOLO si existen etiquetas válidas
    if y_ref is not None and len(y_ref) == len(X_scaled):
        X_train, X_test, y_train, y_test = train_test_split(
            X_scaled, y_ref, test_size=0.25, random_state=random_state, stratify=y_ref
        )

        # Random Forest
        t0 = time.perf_counter()
        rf = RandomForestClassifier(n_estimators=120, max_depth=10, random_state=random_state, n_jobs=1)
        rf.fit(X_train, y_train)
        rf_preds = rf.predict(X_test)
        rf_probs = rf.predict_proba(X_test)[:, 1]
        rf_ms = round((time.perf_counter() - t0) * 1000, 2)
        rf_metrics = _compute_supervised_metrics(y_test, rf_preds)
        importances = sorted(
            zip(X_eval.columns, rf.feature_importances_),
            key=lambda kv: kv[1],
            reverse=True,
        )[:5]

        results.append(
            {
                "model_key": "RandomForest",
                "model_name": "Random Forest Classifier",
                "family": "Supervisado (Bagging de Árboles)",
                "samples_evaluated": int(len(y_test)),
                "train_samples": int(len(y_train)),
                "execution_time_ms": rf_ms,
                "normal_count": int((rf_preds == 0).sum()),
                "anomaly_count": int((rf_preds == 1).sum()),
                "anomaly_rate": round(int((rf_preds == 1).sum()) / max(len(y_test), 1), 4),
                "mean_predicted_probability": round(float(np.mean(rf_probs)), 4),
                "supervised_metrics_available": True,
                "reference_label_source": ref_description,
                "top_features": [{"feature": k, "importance": round(float(v), 4)} for k, v in importances],
                **rf_metrics,
            }
        )

        # Gradient Boosting / XGBoost
        t0 = time.perf_counter()
        gb = HistGradientBoostingClassifier(max_iter=100, max_depth=6, random_state=random_state)
        gb.fit(X_train, y_train)
        gb_preds = gb.predict(X_test)
        gb_probs = gb.predict_proba(X_test)[:, 1]
        gb_ms = round((time.perf_counter() - t0) * 1000, 2)
        gb_metrics = _compute_supervised_metrics(y_test, gb_preds)

        results.append(
            {
                "model_key": "XGBoost_HistGB",
                "model_name": "Gradient Boosting (XGBoost / HistGB)",
                "family": "Supervisado (Boosting de Gradiente)",
                "samples_evaluated": int(len(y_test)),
                "train_samples": int(len(y_train)),
                "execution_time_ms": gb_ms,
                "normal_count": int((gb_preds == 0).sum()),
                "anomaly_count": int((gb_preds == 1).sum()),
                "anomaly_rate": round(int((gb_preds == 1).sum()) / max(len(y_test), 1), 4),
                "mean_predicted_probability": round(float(np.mean(gb_probs)), 4),
                "supervised_metrics_available": True,
                "reference_label_source": ref_description,
                **gb_metrics,
            }
        )
    else:
        for sup_key, sup_name, sup_family in [
            ("RandomForest", "Random Forest Classifier", "Supervisado (Bagging de Árboles)"),
            ("XGBoost_HistGB", "Gradient Boosting (XGBoost / HistGB)", "Supervisado (Boosting de Gradiente)"),
        ]:
            results.append(
                {
                    "model_key": sup_key,
                    "model_name": sup_name,
                    "family": sup_family,
                    "samples_evaluated": int(len(X_eval)),
                    "execution_time_ms": 0.0,
                    "normal_count": None,
                    "anomaly_count": None,
                    "anomaly_rate": None,
                    "supervised_metrics_available": False,
                    "supervised_note": (
                        "No se calculan Precision, Recall, F1-score ni Accuracy para esta fuente porque no dispone "
                        "de etiquetas supervisadas de referencia (clases positiva y negativa validadas)."
                    ),
                }
            )

    return {
        "source_type": source_type,
        "evaluated_at": datetime.now(timezone.utc).isoformat(),
        "rows_evaluated": int(len(X_eval)),
        "features_used": list(X_eval.columns),
        "has_reference_labels": y_ref is not None,
        "reference_label_description": ref_description,
        "models": results,
    }


def run_and_save_all_benchmarks(max_rows: int = 3000) -> dict[str, Any]:
    all_benchmarks: dict[str, Any] = {}
    for src in (KAGGLE_SOURCE, KAGGLE_GAS_SOURCE, KAGGLE_VITALS_SOURCE):
        try:
            all_benchmarks[src] = benchmark_models_for_source(src, max_rows=max_rows)
        except Exception as exc:
            all_benchmarks[src] = {"source_type": src, "error": str(exc), "models": []}

    payload = {
        "generated_at": datetime.now(timezone.utc).isoformat(),
        "catalog": MODEL_CATALOG,
        "benchmarks_by_source": all_benchmarks,
    }
    OUTPUTS_DIR.mkdir(parents=True, exist_ok=True)
    BENCHMARKS_FILE.write_text(json.dumps(payload, indent=2, ensure_ascii=False), encoding="utf-8")
    return payload


def load_saved_benchmarks() -> dict[str, Any]:
    if BENCHMARKS_FILE.exists():
        try:
            return json.loads(BENCHMARKS_FILE.read_text(encoding="utf-8"))
        except Exception:
            pass
    return run_and_save_all_benchmarks(max_rows=2500)
