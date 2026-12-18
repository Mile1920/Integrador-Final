import json
from pathlib import Path
import pandas as pd

DATASET_PATH = Path(__file__).resolve().parent / "datasets" / "Global_Landslide_Catalog_Export.csv"
OUTPUT_PATH = Path(__file__).resolve().parent / "outputs" / "dataset_inspection.json"


def inspect() -> dict:
    df = pd.read_csv(DATASET_PATH, low_memory=False)
    numeric_cols = df.select_dtypes(include=["number"]).columns.tolist()

    null_counts = {col: int(df[col].isna().sum()) for col in df.columns}
    null_pct = {col: round(float(df[col].isna().mean() * 100), 2) for col in df.columns}

    duplicate_rows = int(df.duplicated().sum())
    duplicate_event_ids = int(df["event_id"].duplicated().sum()) if "event_id" in df.columns else None

    numeric_summary = {}
    for col in numeric_cols:
        series = df[col].dropna()
        if series.empty:
            continue
        q1 = float(series.quantile(0.25))
        q3 = float(series.quantile(0.75))
        iqr = q3 - q1
        lower = q1 - 1.5 * iqr
        upper = q3 + 1.5 * iqr
        outliers = int(((series < lower) | (series > upper)).sum())
        numeric_summary[col] = {
            "count": int(series.count()),
            "min": float(series.min()),
            "p01": float(series.quantile(0.01)),
            "q1": q1,
            "median": float(series.median()),
            "mean": round(float(series.mean()), 4),
            "q3": q3,
            "p99": float(series.quantile(0.99)),
            "max": float(series.max()),
            "std": round(float(series.std()), 4) if len(series) > 1 else 0.0,
            "iqr_outliers": outliers,
        }

    categorical_cols = [
        c for c in ["landslide_category", "landslide_trigger", "landslide_size", "landslide_setting", "country_name"]
        if c in df.columns
    ]
    categorical_summary = {
        col: {str(k): int(v) for k, v in df[col].fillna("NULO").value_counts().head(12).items()}
        for col in categorical_cols
    }

    report = {
        "file": DATASET_PATH.name,
        "rows": int(len(df)),
        "columns_count": int(len(df.columns)),
        "columns": [
            {"name": col, "dtype": str(df[col].dtype), "nulls": null_counts[col], "null_pct": null_pct[col]}
            for col in df.columns
        ],
        "numeric_columns": numeric_cols,
        "duplicate_rows": duplicate_rows,
        "duplicate_event_ids": duplicate_event_ids,
        "numeric_summary": numeric_summary,
        "categorical_summary": categorical_summary,
        "sample_rows": df.head(3).fillna("").to_dict(orient="records"),
    }

    OUTPUT_PATH.parent.mkdir(parents=True, exist_ok=True)
    OUTPUT_PATH.write_text(json.dumps(report, indent=2, ensure_ascii=False), encoding="utf-8")
    return report


if __name__ == "__main__":
    rep = inspect()
    print(f"Filas: {rep['rows']} | Columnas: {rep['columns_count']}")
    print("Duplicados exactos:", rep["duplicate_rows"], "| event_id duplicados:", rep["duplicate_event_ids"])
    print("\nColumnas y nulos:")
    for c in rep["columns"]:
        print(f"  - {c['name']} ({c['dtype']}): nulos={c['nulls']} ({c['null_pct']}%)")
    print("\nResumen numérico:")
    for col, stats in rep["numeric_summary"].items():
        print(f"  * {col}: count={stats['count']}, min={stats['min']}, median={stats['median']}, max={stats['max']}, outliers_iqr={stats['iqr_outliers']}")
    print("\nResumen categórico (top):")
    for col, counts in rep["categorical_summary"].items():
        print(f"  * {col}: {list(counts.items())[:6]}")
