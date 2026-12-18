from __future__ import annotations

from datetime import datetime, timezone
from pathlib import Path
from typing import Any
import joblib
import numpy as np
import pandas as pd
from sklearn.ensemble import IsolationForest

from models.preprocessing import build_numeric_pipeline


class IsolationForestAnomalyModel:
    """
    Envoltura controlada de Scikit-learn IsolationForest (aprendizaje no supervisado).
    Interpretación oficial:
      - 1  => observación considerada normal por el modelo
      - -1 => observación considerada anómala por el modelo
    `decision_function` entrega una puntuación relativa (menor valor = mayor grado de atipicidad),
    NUNCA una probabilidad de derrumbe o accidente.
    """

    def __init__(
        self,
        n_estimators: int = 200,
        contamination: float = 0.02,
        random_state: int = 42,
        source_type: str = "kaggle_landslide_catalog",
    ) -> None:
        if n_estimators < 10 or n_estimators > 1000:
            raise ValueError("n_estimators debe estar entre 10 y 1000.")
        if not (0.0 < contamination <= 0.5):
            raise ValueError("contamination debe estar en el rango (0.0, 0.5].")

        self.n_estimators = int(n_estimators)
        self.contamination = float(contamination)
        self.random_state = int(random_state)
        self.source_type = source_type

        self.pipeline = build_numeric_pipeline()
        self.estimator = IsolationForest(
            n_estimators=self.n_estimators,
            contamination=self.contamination,
            random_state=self.random_state,
            n_jobs=1,
        )
        self.feature_names: list[str] = []
        self.feature_stats: dict[str, dict[str, float]] = {}
        self.trained_at: str | None = None
        self.training_summary: dict[str, Any] = {}

    def fit(self, X: pd.DataFrame, extra_summary: dict[str, Any] | None = None) -> dict[str, Any]:
        if X.empty:
            raise ValueError("No se puede entrenar IsolationForest con un conjunto vacío.")

        self.feature_names = list(X.columns)
        X_scaled = self.pipeline.fit_transform(X[self.feature_names])
        self.estimator.fit(X_scaled)

        # Estadísticas robustas de referencia por variable (para explicar qué variables se desvían)
        stats: dict[str, dict[str, float]] = {}
        for col in self.feature_names:
            col_vals = X[col].dropna()
            median = float(col_vals.median()) if not col_vals.empty else 0.0
            q1 = float(col_vals.quantile(0.25)) if not col_vals.empty else 0.0
            q3 = float(col_vals.quantile(0.75)) if not col_vals.empty else 0.0
            iqr = float(max(q3 - q1, 1e-6))
            stats[col] = {
                "median": round(median, 6),
                "q1": round(q1, 6),
                "q3": round(q3, 6),
                "iqr": round(iqr, 6),
                "min": round(float(col_vals.min()), 6) if not col_vals.empty else 0.0,
                "max": round(float(col_vals.max()), 6) if not col_vals.empty else 0.0,
            }
        self.feature_stats = stats

        preds = self.estimator.predict(X_scaled)
        scores = self.estimator.decision_function(X_scaled)
        normal_count = int((preds == 1).sum())
        anomaly_count = int((preds == -1).sum())

        self.trained_at = datetime.now(timezone.utc).isoformat()
        self.training_summary = {
            "algorithm": "IsolationForest",
            "source_type": self.source_type,
            "n_estimators": self.n_estimators,
            "contamination": self.contamination,
            "random_state": self.random_state,
            "trained_at": self.trained_at,
            "samples_trained": int(len(X)),
            "normal_count": normal_count,
            "anomaly_count": anomaly_count,
            "anomaly_rate": round(anomaly_count / max(len(X), 1), 6),
            "score_min": round(float(np.min(scores)), 6),
            "score_median": round(float(np.median(scores)), 6),
            "score_max": round(float(np.max(scores)), 6),
            "features": list(self.feature_names),
            "note": (
                "Parámetros iniciales experimentales; decision_function es una puntuación "
                "relativa de atipicidad, no una probabilidad de evento o derrumbe."
            ),
        }
        if extra_summary:
            self.training_summary.update(extra_summary)
        return self.training_summary

    def predict_batch(self, X: pd.DataFrame) -> list[dict[str, Any]]:
        if not self.feature_names or self.trained_at is None:
            raise RuntimeError("El modelo IsolationForest aún no ha sido entrenado.")

        # Alinear columnas exactas del entrenamiento
        aligned = X.reindex(columns=self.feature_names)
        X_scaled = self.pipeline.transform(aligned)

        preds = self.estimator.predict(X_scaled)
        scores = self.estimator.decision_function(X_scaled)

        results: list[dict[str, Any]] = []
        for idx in range(len(aligned)):
            row = aligned.iloc[idx]
            pred_val = int(preds[idx])
            score_val = round(float(scores[idx]), 6)

            # Calcular desviación robusta de cada característica frente a la referencia entrenada
            deviations: list[dict[str, Any]] = []
            for col in self.feature_names:
                val = row[col]
                if pd.isna(val):
                    continue
                ref = self.feature_stats.get(col, {})
                median = ref.get("median", 0.0)
                iqr = max(ref.get("iqr", 1.0), 1e-6)
                z_robust = abs(float(val) - median) / iqr
                deviations.append(
                    {
                        "variable": col,
                        "value": round(float(val), 4),
                        "reference_median": round(median, 4),
                        "robust_deviation": round(float(z_robust), 3),
                    }
                )

            deviations.sort(key=lambda item: item["robust_deviation"], reverse=True)
            top_vars = [d["variable"] for d in deviations[:3]] if pred_val == -1 else []

            results.append(
                {
                    "prediction": pred_val,
                    "classification": "anomala" if pred_val == -1 else "normal",
                    "anomaly_score": score_val,
                    "contributing_variables": top_vars,
                    "variable_deviations": deviations[:5],
                    "feature_values": {
                        col: (None if pd.isna(row[col]) else round(float(row[col]), 4))
                        for col in self.feature_names
                    },
                }
            )
        return results

    def save(self, path: Path) -> Path:
        path.parent.mkdir(parents=True, exist_ok=True)
        payload = {
            "n_estimators": self.n_estimators,
            "contamination": self.contamination,
            "random_state": self.random_state,
            "source_type": self.source_type,
            "pipeline": self.pipeline,
            "estimator": self.estimator,
            "feature_names": self.feature_names,
            "feature_stats": self.feature_stats,
            "trained_at": self.trained_at,
            "training_summary": self.training_summary,
        }
        joblib.dump(payload, path)
        return path

    @classmethod
    def load(cls, path: Path) -> "IsolationForestAnomalyModel":
        payload = joblib.load(path)
        instance = cls(
            n_estimators=payload["n_estimators"],
            contamination=payload["contamination"],
            random_state=payload["random_state"],
            source_type=payload["source_type"],
        )
        instance.pipeline = payload["pipeline"]
        instance.estimator = payload["estimator"]
        instance.estimator.n_jobs = 1
        instance.feature_names = payload["feature_names"]
        instance.feature_stats = payload["feature_stats"]
        instance.trained_at = payload["trained_at"]
        instance.training_summary = payload["training_summary"]
        return instance
