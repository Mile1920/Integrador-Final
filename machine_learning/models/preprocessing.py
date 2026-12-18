from __future__ import annotations

from dataclasses import dataclass
from typing import Any
import numpy as np
import pandas as pd
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.preprocessing import RobustScaler

KAGGLE_SOURCE = "kaggle_landslide_catalog"
KAGGLE_GAS_SOURCE = "kaggle_gas_sensor_array"
KAGGLE_VITALS_SOURCE = "kaggle_worker_vitals"
PORCO_GASES_SOURCE = "porco_sensors_gases"
PORCO_VITALS_SOURCE = "porco_sensors_vitals"
PORCO_STRUCTURAL_SOURCE = "porco_sensors_structural"
PORCO_AMBIENT_SOURCE = "porco_sensors_ambient"

EXPERIMENTAL_SOURCES = {
    KAGGLE_SOURCE,
    KAGGLE_GAS_SOURCE,
    KAGGLE_VITALS_SOURCE,
}

GAS_FEATURE_NAMES = [
    "co_conc_ppm",
    "methane_conc_ppm",
    "ethylene_conc_ppm",
    *[f"ch_{i}" for i in range(1, 17)],
]

VITALS_FEATURE_NAMES = [
    "heart_rate_bpm",
    "spo2_pct",
    "systolic_bp_mmhg",
    "diastolic_bp_mmhg",
    "pulse_pressure_mmhg",
    "body_temp_c",
    "fall_detected",
    "data_accuracy_pct",
]

KAGGLE_FEATURE_NAMES = [
    "latitude",
    "longitude",
    "fatality_log1p",
    "injury_log1p",
    "gazeteer_distance_log1p",
    "admin_population_log1p",
    "size_ordinal",
    "event_month",
    "event_hour",
    "is_mine_setting",
]

SIZE_ORDINAL_MAP = {
    "small": 1.0,
    "medium": 2.0,
    "large": 3.0,
    "very_large": 4.0,
    "catastrophic": 5.0,
}

LOG_NUMERIC_COLUMNS = {
    "fatality_count": "fatality_log1p",
    "injury_count": "injury_log1p",
    "gazeteer_distance": "gazeteer_distance_log1p",
    "admin_division_population": "admin_population_log1p",
}


def build_numeric_pipeline() -> Pipeline:
    """Pipeline reutilizable con imputación mediana y escalado robusto ante outliers."""
    return Pipeline(
        steps=[
            ("imputer", SimpleImputer(strategy="median")),
            ("scaler", RobustScaler()),
        ]
    )


@dataclass
class PreparedDataset:
    features: pd.DataFrame
    feature_names: list[str]
    rows_raw: int
    rows_clean: int
    duplicates_removed: int
    nulls_imputed: dict[str, int]


def prepare_kaggle_dataframe(df_raw: pd.DataFrame) -> PreparedDataset:
    """
    Prepara datos compatibles con el esquema del Global Landslide Catalog (NASA/Kaggle).
    Excluye identificadores (event_id, event_import_id), textos libres y event_time (100% nulo).
    """
    rows_raw = int(len(df_raw))
    df = df_raw.copy()

    # Eliminar filas completamente duplicadas si existieran
    before_dedup = len(df)
    df = df.drop_duplicates().reset_index(drop=True)
    duplicates_removed = int(before_dedup - len(df))

    out = pd.DataFrame(index=df.index)

    # Coordenadas reales válidas [-90,90] y [-180,180]
    lat_raw = df["latitude"] if "latitude" in df.columns else pd.Series(np.nan, index=df.index, dtype=float)
    lon_raw = df["longitude"] if "longitude" in df.columns else pd.Series(np.nan, index=df.index, dtype=float)
    lat = pd.to_numeric(lat_raw, errors="coerce")
    lon = pd.to_numeric(lon_raw, errors="coerce")
    lat = lat.where((lat >= -90.0) & (lat <= 90.0))
    lon = lon.where((lon >= -180.0) & (lon <= 180.0))
    out["latitude"] = lat
    out["longitude"] = lon

    # Variables numéricas con sesgo positivo estabilizadas con log1p
    for raw_col, feat_col in LOG_NUMERIC_COLUMNS.items():
        raw_series = df[raw_col] if raw_col in df.columns else pd.Series(np.nan, index=df.index, dtype=float)
        num = pd.to_numeric(raw_series, errors="coerce")
        num = num.where(num >= 0.0)
        out[feat_col] = np.log1p(num)

    # Magnitud ordinal del evento
    if "landslide_size" in df.columns:
        size_series = df["landslide_size"].astype(str).str.strip().str.lower()
        out["size_ordinal"] = size_series.map(SIZE_ORDINAL_MAP)
    else:
        out["size_ordinal"] = np.nan

    # Descomposición temporal segura desde event_date
    if "event_date" in df.columns:
        parsed_dt = pd.to_datetime(df["event_date"], errors="coerce", format="mixed")
        out["event_month"] = parsed_dt.dt.month.astype(float)
        out["event_hour"] = parsed_dt.dt.hour.astype(float)
    else:
        out["event_month"] = np.nan
        out["event_hour"] = np.nan

    # Indicador binario de entorno minero real registrado en landslide_setting
    if "landslide_setting" in df.columns:
        setting_series = df["landslide_setting"].astype(str).str.strip().str.lower()
        out["is_mine_setting"] = (setting_series == "mine").astype(float)
    else:
        out["is_mine_setting"] = 0.0

    nulls_imputed = {col: int(out[col].isna().sum()) for col in KAGGLE_FEATURE_NAMES}
    out = out[KAGGLE_FEATURE_NAMES]

    return PreparedDataset(
        features=out,
        feature_names=list(KAGGLE_FEATURE_NAMES),
        rows_raw=rows_raw,
        rows_clean=int(len(out)),
        duplicates_removed=duplicates_removed,
        nulls_imputed=nulls_imputed,
    )


def prepare_kaggle_records(records: list[dict[str, Any]]) -> PreparedDataset:
    df = pd.DataFrame(records)
    return prepare_kaggle_dataframe(df)


def prepare_sensor_records(
    records: list[dict[str, Any]],
    allowed_features: list[str] | None = None,
) -> PreparedDataset:
    """
    Prepara lecturas reales de sensores del Centro Minero Porco Illapa sin mezclarlas
    con el dataset externo ni inventar variables ausentes.
    """
    rows_raw = len(records)
    if not records:
        raise ValueError("Se requiere al menos un registro de sensor para preparar.")

    df = pd.DataFrame(records).drop_duplicates().reset_index(drop=True)
    duplicates_removed = int(rows_raw - len(df))

    # Determinar únicamente las variables numéricas realmente presentes en los registros
    excluded_cols = {
        "id",
        "sensor_data_id",
        "device_id",
        "sensor_id",
        "area_id",
        "area_name",
        "tipo",
        "recibido_en",
        "timestamp",
        "alerta",
        "alerta_gases",
        "mpu6050_disponible",
        "estado",
        "estado_dispositivo",
    }
    candidate_cols = allowed_features or [
        col
        for col in df.columns
        if col not in excluded_cols
    ]

    selected_cols: list[str] = []
    numeric_df = pd.DataFrame(index=df.index)
    for col in candidate_cols:
        if col in df.columns:
            series = pd.to_numeric(df[col], errors="coerce")
            if series.notna().any():
                numeric_df[col] = series.astype(float)
                selected_cols.append(col)

    if not selected_cols:
        raise ValueError("No se encontraron variables numéricas válidas en los registros enviados.")

    nulls_imputed = {col: int(numeric_df[col].isna().sum()) for col in selected_cols}

    return PreparedDataset(
        features=numeric_df[selected_cols],
        feature_names=selected_cols,
        rows_raw=rows_raw,
        rows_clean=int(len(numeric_df)),
        duplicates_removed=duplicates_removed,
        nulls_imputed=nulls_imputed,
    )


def _series_with_fallback(df: pd.DataFrame, candidates: list[str]) -> pd.Series:
    for col in candidates:
        if col in df.columns:
            return df[col]
    return pd.Series(np.nan, index=df.index, dtype=float)


def prepare_gas_dataframe(df_raw: pd.DataFrame) -> PreparedDataset:
    """
    Prepara datos del UCI Gas Sensor Array Under Dynamic Gas Mixtures.
    Usa concentraciones de mezcla y los 16 canales del arreglo de sensores (ch_1..ch_16).
    """
    rows_raw = int(len(df_raw))
    df = df_raw.drop_duplicates().reset_index(drop=True)
    duplicates_removed = int(rows_raw - len(df))

    out = pd.DataFrame(index=df.index)
    for col in GAS_FEATURE_NAMES:
        raw_series = df[col] if col in df.columns else pd.Series(np.nan, index=df.index, dtype=float)
        out[col] = pd.to_numeric(raw_series, errors="coerce").astype(float)

    for conc_col in ("co_conc_ppm", "methane_conc_ppm", "ethylene_conc_ppm"):
        out[conc_col] = out[conc_col].where(out[conc_col] >= 0.0)

    nulls_imputed = {col: int(out[col].isna().sum()) for col in GAS_FEATURE_NAMES}
    out = out[GAS_FEATURE_NAMES]

    return PreparedDataset(
        features=out,
        feature_names=list(GAS_FEATURE_NAMES),
        rows_raw=rows_raw,
        rows_clean=int(len(out)),
        duplicates_removed=duplicates_removed,
        nulls_imputed=nulls_imputed,
    )


def prepare_gas_records(records: list[dict[str, Any]]) -> PreparedDataset:
    return prepare_gas_dataframe(pd.DataFrame(records))


def prepare_vitals_dataframe(df_raw: pd.DataFrame) -> PreparedDataset:
    """
    Prepara el dataset de monitoreo de signos vitales sin fuga de etiquetas objetivo:
    excluye Patient Number, Predicted Disease y columnas '* Alert'.
    """
    rows_raw = int(len(df_raw))
    df = df_raw.drop_duplicates().reset_index(drop=True)
    duplicates_removed = int(rows_raw - len(df))

    out = pd.DataFrame(index=df.index)
    hr = pd.to_numeric(_series_with_fallback(df, ["Heart Rate (bpm)", "heart_rate_bpm"]), errors="coerce")
    spo2 = pd.to_numeric(_series_with_fallback(df, ["SpO2 Level (%)", "spo2_pct"]), errors="coerce")
    sbp = pd.to_numeric(_series_with_fallback(df, ["Systolic Blood Pressure (mmHg)", "systolic_bp_mmhg"]), errors="coerce")
    dbp = pd.to_numeric(_series_with_fallback(df, ["Diastolic Blood Pressure (mmHg)", "diastolic_bp_mmhg"]), errors="coerce")
    temp = pd.to_numeric(_series_with_fallback(df, ["Body Temperature (°C)", "Body Temperature (Â°C)", "body_temp_c"]), errors="coerce")
    acc = pd.to_numeric(_series_with_fallback(df, ["Data Accuracy (%)", "data_accuracy_pct"]), errors="coerce")

    out["heart_rate_bpm"] = hr.where((hr >= 20.0) & (hr <= 250.0))
    out["spo2_pct"] = spo2.where((spo2 >= 40.0) & (spo2 <= 100.0))
    out["systolic_bp_mmhg"] = sbp.where((sbp >= 40.0) & (sbp <= 300.0))
    out["diastolic_bp_mmhg"] = dbp.where((dbp >= 20.0) & (dbp <= 200.0))
    out["pulse_pressure_mmhg"] = (out["systolic_bp_mmhg"] - out["diastolic_bp_mmhg"]).where(
        out["systolic_bp_mmhg"].notna() & out["diastolic_bp_mmhg"].notna()
    )
    out["body_temp_c"] = temp.where((temp >= 30.0) & (temp <= 45.0))

    fall_raw = _series_with_fallback(df, ["Fall Detection", "fall_detected"])
    out["fall_detected"] = fall_raw.astype(str).str.strip().str.lower().isin({"yes", "true", "1", "1.0"}).astype(float)
    out["data_accuracy_pct"] = acc.where((acc >= 0.0) & (acc <= 100.0))

    nulls_imputed = {col: int(out[col].isna().sum()) for col in VITALS_FEATURE_NAMES}
    out = out[VITALS_FEATURE_NAMES]

    return PreparedDataset(
        features=out,
        feature_names=list(VITALS_FEATURE_NAMES),
        rows_raw=rows_raw,
        rows_clean=int(len(out)),
        duplicates_removed=duplicates_removed,
        nulls_imputed=nulls_imputed,
    )


def prepare_vitals_records(records: list[dict[str, Any]]) -> PreparedDataset:
    return prepare_vitals_dataframe(pd.DataFrame(records))


def prepare_experimental_records(source_type: str, records: list[dict[str, Any]]) -> PreparedDataset:
    if source_type == KAGGLE_SOURCE:
        return prepare_kaggle_records(records)
    if source_type == KAGGLE_GAS_SOURCE:
        return prepare_gas_records(records)
    if source_type == KAGGLE_VITALS_SOURCE:
        return prepare_vitals_records(records)
    raise ValueError(f"Fuente experimental no soportada: {source_type}")
