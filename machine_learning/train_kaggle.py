from __future__ import annotations

import argparse
import sys
from pathlib import Path

ML_ROOT = Path(__file__).resolve().parent
if str(ML_ROOT) not in sys.path:
    sys.path.insert(0, str(ML_ROOT))

from models.preprocessing import EXPERIMENTAL_SOURCES, KAGGLE_SOURCE
from services.prediction_service import train_kaggle_model


def main() -> None:
    parser = argparse.ArgumentParser(description="Entrenamiento de modelos IsolationForest sobre datasets experimentales.")
    parser.add_argument(
        "--source",
        type=str,
        default="all",
        help=f"Fuente a entrenar ({', '.join(sorted(EXPERIMENTAL_SOURCES))} o 'all').",
    )
    parser.add_argument("--n-estimators", type=int, default=200)
    parser.add_argument("--contamination", type=float, default=0.02)
    parser.add_argument("--random-state", type=int, default=42)
    args = parser.parse_args()

    sources = sorted(EXPERIMENTAL_SOURCES) if args.source == "all" else [args.source]
    for src in sources:
        result = train_kaggle_model(
            n_estimators=args.n_estimators,
            contamination=args.contamination,
            random_state=args.random_state,
            source_type=src,
        )
        summary = result["summary"]
        print(f"=== Fuente: {src} ===")
        print("Modelo entrenado y guardado en:", result["artifact"])
        print(f"Muestras entrenadas: {summary['samples_trained']}")
        print(f"Normales (1): {summary['normal_count']} | Anómalas (-1): {summary['anomaly_count']} (tasa={summary['anomaly_rate']:.4f})")
        for exp in result["experiments"]:
            print(
                f"  - contamination={exp['contamination']}: normales={exp['normal_count']}, "
                f"anómalas={exp['anomaly_count']}, score_min={exp['score_min']}, score_med={exp['score_median']}"
            )


if __name__ == "__main__":
    main()
