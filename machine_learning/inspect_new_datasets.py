from __future__ import annotations

import json
import math
import pathlib
from typing import Any

import numpy as np
import pandas as pd

ROOT = pathlib.Path(__file__).resolve().parent
DATASETS_DIR = ROOT / "datasets"
OUTPUTS_DIR = ROOT / "outputs"

GAS_DIR = pathlib.Path(
    r"C:\Users\MaiMi\.cache\kagglehub\datasets\uciml\gas-sensor-array-under-dynamic-gas-mixtures\versions\2"
)
VITALS_CSV = pathlib.Path(
    r"C:\Users\MaiMi\.cache\kagglehub\datasets\gourangomandal\patient-data-healthcare-monitoring-system\versions\1\Synthetic_patient-HealthCare-Monitoring_dataset.csv"
)

GAS_RAW_COLS_CO = [
    "time_seconds",
    "co_conc_ppm",
    "ethylene_conc_ppm",
    *[f"ch_{i}" for i in range(1, 17)],
]
GAS_RAW_COLS_METHANE = [
    "time_seconds",
    "methane_conc_ppm",
    "ethylene_conc_ppm",
    *[f"ch_{i}" for i in range(1, 17)],
]


def _safe_float(val: Any) -> float | None:
    if val is None or (isinstance(val, float) and (math.isnan(val) or math.isinf(val))):
        return None
    return round(float(val), 6)


def _count_lines_fast(path: pathlib.Path) -> int:
    total = 0
    with open(path, "rb") as fh:
        while chunk := fh.read(16 * 1024 * 1024):
            total += chunk.count(b"\n")
    return max(0, total - 1)


def _parse_block_matrix(lines_bytes: bytes, ncols: int) -> np.ndarray:
    raw_arr = np.fromstring(lines_bytes.decode("ascii", errors="ignore"), sep=" ", dtype=np.float64)
    if raw_arr.size % ncols == 0:
        return raw_arr.reshape(-1, ncols)

    valid_rows = []
    for ln in lines_bytes.splitlines():
        row_arr = np.fromstring(ln.decode("ascii", errors="ignore"), sep=" ", dtype=np.float64)
        if row_arr.size == ncols:
            valid_rows.append(row_arr)
    return np.vstack(valid_rows) if valid_rows else np.empty((0, ncols), dtype=np.float64)


def inspect_gas_file(
    path: pathlib.Path,
    mixture_type: str,
    col_names: list[str],
    target_sample_rows: int = 6000,
) -> tuple[dict[str, Any], pd.DataFrame]:
    ncols = len(col_names)
    total_rows = 0
    null_counts = np.zeros(ncols, dtype=np.int64)
    sums = np.zeros(ncols, dtype=np.float64)
    sum_sqs = np.zeros(ncols, dtype=np.float64)
    mins = np.full(ncols, np.inf, dtype=np.float64)
    maxs = np.full(ncols, -np.inf, dtype=np.float64)
    sampled_rows_list: list[np.ndarray] = []

    line_count = _count_lines_fast(path)
    step = max(1, line_count // target_sample_rows)
    print(f"  -> {path.name}: {line_count} filas detectadas (paso={step})", flush=True)

    chunk_offset = 0
    for chunk in pd.read_csv(
        path,
        sep=r"\s+",
        skiprows=1,
        header=None,
        names=col_names,
        chunksize=500_000,
        engine="c",
        dtype=np.float64,
    ):
        mat = chunk.to_numpy(dtype=np.float64, copy=False)
        n = mat.shape[0]
        total_rows += n
        nan_mask = np.isnan(mat)
        if nan_mask.any():
            null_counts += nan_mask.sum(axis=0)
            sums += np.nansum(mat, axis=0)
            sum_sqs += np.nansum(mat * mat, axis=0)
            mins = np.minimum(mins, np.nanmin(mat, axis=0))
            maxs = np.maximum(maxs, np.nanmax(mat, axis=0))
        else:
            sums += mat.sum(axis=0)
            sum_sqs += np.einsum("ij,ij->j", mat, mat)
            mins = np.minimum(mins, mat.min(axis=0))
            maxs = np.maximum(maxs, mat.max(axis=0))

        idx_mask = (np.arange(chunk_offset, chunk_offset + n) % step) == 0
        if idx_mask.any():
            sampled_rows_list.append(mat[idx_mask].copy())
        chunk_offset += n

    if sampled_rows_list:
        sampled_mat = np.vstack(sampled_rows_list)[:target_sample_rows]
        sample_df = pd.DataFrame(sampled_mat, columns=col_names)
        sample_df["mixture_type"] = mixture_type
    else:
        sample_df = pd.DataFrame(columns=[*col_names, "mixture_type"])

    stats: dict[str, Any] = {}
    for idx, col in enumerate(col_names):
        valid_n = int(total_rows - int(null_counts[idx]))
        mean = (float(sums[idx]) / valid_n) if valid_n > 0 else None
        var = ((float(sum_sqs[idx]) / valid_n) - (mean * mean)) if (valid_n > 0 and mean is not None) else None
        std = math.sqrt(max(0.0, var)) if var is not None else None
        stats[col] = {
            "nulls": int(null_counts[idx]),
            "min": _safe_float(float(mins[idx]) if valid_n > 0 else None),
            "max": _safe_float(float(maxs[idx]) if valid_n > 0 else None),
            "mean": _safe_float(mean),
            "std": _safe_float(std),
        }

    report = {
        "file": path.name,
        "size_mb": round(path.stat().st_size / (1024 * 1024), 2),
        "total_rows": int(total_rows),
        "sampled_rows": int(len(sample_df)),
        "sampling_step": int(step),
        "columns": col_names,
        "column_stats": stats,
    }
    return report, sample_df


def inspect_gas_dataset() -> dict[str, Any]:
    co_report, co_sample = inspect_gas_file(
        GAS_DIR / "ethylene_CO.txt", "ethylene_CO", GAS_RAW_COLS_CO, target_sample_rows=6000
    )
    ch4_report, ch4_sample = inspect_gas_file(
        GAS_DIR / "ethylene_methane.txt", "ethylene_methane", GAS_RAW_COLS_METHANE, target_sample_rows=6000
    )

    co_sample["methane_conc_ppm"] = 0.0
    ch4_sample["co_conc_ppm"] = 0.0

    unified_cols = [
        "time_seconds",
        "mixture_type",
        "co_conc_ppm",
        "methane_conc_ppm",
        "ethylene_conc_ppm",
        *[f"ch_{i}" for i in range(1, 17)],
    ]
    combined = pd.concat([co_sample[unified_cols], ch4_sample[unified_cols]], ignore_index=True)

    exact_dups = int(combined.duplicated().sum())
    sensor_cols = [f"ch_{i}" for i in range(1, 17)]
    iqr_outliers: dict[str, int] = {}
    sample_quantiles: dict[str, dict[str, float | None]] = {}
    for col in ["co_conc_ppm", "methane_conc_ppm", "ethylene_conc_ppm", *sensor_cols]:
        s = combined[col].dropna()
        q1 = float(s.quantile(0.25))
        med = float(s.quantile(0.50))
        q3 = float(s.quantile(0.75))
        iqr = q3 - q1
        lower = q1 - 1.5 * iqr
        upper = q3 + 1.5 * iqr
        iqr_outliers[col] = int(((s < lower) | (s > upper)).sum())
        sample_quantiles[col] = {
            "p01": _safe_float(s.quantile(0.01)),
            "q1": _safe_float(q1),
            "median": _safe_float(med),
            "q3": _safe_float(q3),
            "p99": _safe_float(s.quantile(0.99)),
        }

    out_csv = DATASETS_DIR / "gas_sensor_dynamic_sample.csv"
    combined.to_csv(out_csv, index=False)

    full_report = {
        "dataset": "uciml/gas-sensor-array-under-dynamic-gas-mixtures",
        "units": {
            "time_seconds": "seconds (100 Hz sampling)",
            "co_conc_ppm": "ppm (CO concentration)",
            "methane_conc_ppm": "ppm (Methane concentration)",
            "ethylene_conc_ppm": "ppm (Ethylene concentration)",
            "ch_1_to_ch_16": "16 MOX sensor array channel readings (raw conductance/voltage response)",
        },
        "files": {
            "ethylene_CO": co_report,
            "ethylene_methane": ch4_report,
        },
        "curated_sample": {
            "path": str(out_csv),
            "rows": int(len(combined)),
            "columns": unified_cols,
            "duplicates_in_sample": exact_dups,
            "mixture_counts": {k: int(v) for k, v in combined["mixture_type"].value_counts().items()},
            "iqr_outliers_in_sample": iqr_outliers,
            "quantiles_in_sample": sample_quantiles,
        },
        "target_or_leakage_notes": (
            "Los sensores ch_1..ch_16 miden respuesta instrumental ante mezclas dinámicas; "
            "co_conc_ppm, methane_conc_ppm y ethylene_conc_ppm son concentraciones de referencia de laboratorio. "
            "Para Isolation Forest experimental se usan los 16 canales ch_1..ch_16 más concentraciones de mezcla "
            "manteniendo estricta separación respecto a lecturas ESP32 MQ-7/MQ-135 de Mina Porco."
        ),
    }

    (OUTPUTS_DIR / "dataset_inspection_gas.json").write_text(
        json.dumps(full_report, indent=2, ensure_ascii=False), encoding="utf-8"
    )
    return full_report


def inspect_vitals_dataset() -> dict[str, Any]:
    df = pd.read_csv(VITALS_CSV, encoding="latin1")
    rename_map = {}
    for col in df.columns:
        clean = col.strip()
        if "Body Temperature" in clean:
            clean = "Body Temperature (°C)"
        rename_map[col] = clean
    df = df.rename(columns=rename_map)

    exact_dups = int(df.duplicated().sum())
    patient_dups = int(df["Patient Number"].duplicated().sum()) if "Patient Number" in df.columns else 0

    col_summary: dict[str, Any] = {}
    for col in df.columns:
        s = df[col]
        info: dict[str, Any] = {
            "dtype": str(s.dtype),
            "nulls": int(s.isna().sum()),
            "unique_count": int(s.nunique(dropna=True)),
        }
        if pd.api.types.is_numeric_dtype(s):
            valid = s.dropna()
            q1 = float(valid.quantile(0.25))
            med = float(valid.quantile(0.50))
            q3 = float(valid.quantile(0.75))
            iqr = q3 - q1
            outliers = int(((valid < q1 - 1.5 * iqr) | (valid > q3 + 1.5 * iqr)).sum())
            info.update(
                {
                    "min": _safe_float(valid.min()),
                    "p01": _safe_float(valid.quantile(0.01)),
                    "q1": _safe_float(q1),
                    "median": _safe_float(med),
                    "q3": _safe_float(q3),
                    "p99": _safe_float(valid.quantile(0.99)),
                    "max": _safe_float(valid.max()),
                    "mean": _safe_float(valid.mean()),
                    "std": _safe_float(valid.std()),
                    "iqr_outliers": outliers,
                }
            )
        else:
            vc = s.astype(str).value_counts().head(15)
            info["top_values"] = {str(k): int(v) for k, v in vc.items()}
        col_summary[col] = info

    out_csv = DATASETS_DIR / "patient_vitals_monitoring.csv"
    df.to_csv(out_csv, index=False, encoding="utf-8")

    report = {
        "dataset": "gourangomandal/patient-data-healthcare-monitoring-system",
        "source_file": str(VITALS_CSV),
        "curated_copy": str(out_csv),
        "rows": int(len(df)),
        "columns": list(df.columns),
        "exact_duplicate_rows": exact_dups,
        "patient_number_duplicates": patient_dups,
        "column_analysis": col_summary,
        "leakage_and_feature_notes": (
            "Excluir 'Patient Number' (identificador único), 'Predicted Disease' (etiqueta clínica derivada) y las columnas '* Alert' "
            "como features de entrada de Isolation Forest para evitar fuga de información. Las alertas del dataset se conservan únicamente "
            "como referencia informativa en el reporte del sistema."
        ),
    }

    (OUTPUTS_DIR / "dataset_inspection_vitals.json").write_text(
        json.dumps(report, indent=2, ensure_ascii=False), encoding="utf-8"
    )
    return report


def main() -> None:
    DATASETS_DIR.mkdir(parents=True, exist_ok=True)
    OUTPUTS_DIR.mkdir(parents=True, exist_ok=True)

    print("1/2 Inspeccionando dataset de signos vitales...", flush=True)
    vitals_report = inspect_vitals_dataset()
    print(
        f"Signos vitales -> rows={vitals_report['rows']}, cols={len(vitals_report['columns'])}, "
        f"duplicados={vitals_report['exact_duplicate_rows']}",
        flush=True,
    )

    print("2/2 Inspeccionando dataset de gases UCI (streaming binario numpy)...", flush=True)
    gas_report = inspect_gas_dataset()
    print(
        f"Gases -> ethylene_CO={gas_report['files']['ethylene_CO']['total_rows']} filas, "
        f"ethylene_methane={gas_report['files']['ethylene_methane']['total_rows']} filas, "
        f"muestra={gas_report['curated_sample']['rows']} filas",
        flush=True,
    )


if __name__ == "__main__":
    main()
