from __future__ import annotations

import sys
from pathlib import Path

ML_ROOT = Path(__file__).resolve().parent.parent
if str(ML_ROOT) not in sys.path:
    sys.path.insert(0, str(ML_ROOT))

import pandas as pd
import pytest
from fastapi import HTTPException

from api.routes import (
    AnalyzeRequest,
    TrainRequest,
    analyze,
    health,
    model_status,
    models_benchmark,
    train,
    verify_admin_training,
    verify_api_key,
)
from models.expert_system import evaluate_expert_rules
from models.model_registry import benchmark_models_for_source
from models.preprocessing import (
    KAGGLE_GAS_SOURCE,
    KAGGLE_SOURCE,
    KAGGLE_VITALS_SOURCE,
    PORCO_GASES_SOURCE,
    prepare_gas_dataframe,
    prepare_kaggle_dataframe,
    prepare_vitals_dataframe,
)
from services.prediction_service import DEFAULT_KAGGLE_CSV, EXPERIMENTAL_DATASETS, train_kaggle_model, train_sensor_profile


def test_kaggle_dataset_inspection_and_null_handling():
    assert DEFAULT_KAGGLE_CSV.exists()
    df_raw = pd.read_csv(DEFAULT_KAGGLE_CSV, nrows=300)
    prepared = prepare_kaggle_dataframe(df_raw)
    assert prepared.rows_clean > 0
    assert "event_id" not in prepared.feature_names
    assert "event_time" not in prepared.feature_names
    assert set(prepared.feature_names) == set(prepared.features.columns)


def test_train_kaggle_model_and_api_routes(monkeypatch):
    monkeypatch.setenv("ML_ADMIN_TOKEN", "secret-admin-test")
    monkeypatch.setenv("ML_API_KEY", "secret-api-test")

    trained = train_kaggle_model(
        n_estimators=50,
        contamination=0.02,
        random_state=42,
        max_rows=500,
        run_experiments=False,
        persist_artifacts=False,
    )
    assert trained["summary"]["samples_trained"] == 500
    assert trained["summary"]["normal_count"] > 0
    assert trained["summary"]["anomaly_count"] > 0

    h = health()
    assert h["status"] == "ok"
    assert h["kaggle_model_ready"] is True

    # Verificar protección por API Key y rol administrativo
    with pytest.raises(HTTPException) as exc_key:
        verify_api_key(None)
    assert exc_key.value.status_code == 401

    with pytest.raises(HTTPException) as exc_role:
        verify_admin_training(x_ml_admin_token="secret-admin-test", x_user_role="tecnico")
    assert exc_role.value.status_code == 403

    verify_api_key("secret-api-test")
    verify_admin_training(x_ml_admin_token="secret-admin-test", x_user_role="administrador-principal")

    status = model_status(None)
    assert status["algorithm"] == "IsolationForest"

    # Análisis con un registro completo normal, un registro parcial y uno extremo
    data = analyze(
        AnalyzeRequest(
            source_type=KAGGLE_SOURCE,
            persist_history=False,
            records=[
                {
                    "latitude": 19.5,
                    "longitude": -99.1,
                    "fatality_count": 0,
                    "injury_count": 0,
                    "gazeteer_distance": 5.0,
                    "admin_division_population": 8000,
                    "landslide_size": "medium",
                    "event_date": "2016-07-15 10:00:00",
                    "landslide_setting": "natural_slope",
                },
                {
                    "latitude": -19.8,
                    "longitude": -65.7,
                },
                {
                    "latitude": -60.0,
                    "longitude": 175.0,
                    "fatality_count": 3500,
                    "injury_count": 250,
                    "gazeteer_distance": 180.0,
                    "admin_division_population": 10000000,
                    "landslide_size": "catastrophic",
                    "event_date": "2016-01-01 03:00:00",
                    "landslide_setting": "mine",
                },
            ],
        ),
        None,
    )
    assert data["total_analyzed"] == 3
    assert data["results"][2]["ml_prediction"] in (-1, 1)
    assert "decision_function" in data["results"][2]["technical_notes"]


def test_porco_sensors_pipeline_and_expert_system_separation():
    sensor_samples = [
        {"mq7_co": 400 + i * 10, "mq135_aire": 500 + i * 15}
        for i in range(25)
    ]
    res = train_sensor_profile(source_type=PORCO_GASES_SOURCE, records=sensor_samples, n_estimators=100, contamination=0.05)
    assert res["summary"]["source_type"] == PORCO_GASES_SOURCE

    expert_high = evaluate_expert_rules(
        source_type=PORCO_GASES_SOURCE,
        raw_values={"mq7_co": 2700, "mq135_aire": 1200, "alerta": False},
        ml_prediction=1,
    )
    assert expert_high["status"] == "CONDICION_DE_RIESGO"
    assert expert_high["priority_over_ml"] is True

    expert_kaggle = evaluate_expert_rules(
        source_type=KAGGLE_SOURCE,
        raw_values={"latitude": -19.8, "longitude": -65.7},
        ml_prediction=-1,
    )
    assert expert_kaggle["status"] == "REQUIERE_UMBRALES_VALIDADOS"
    assert expert_kaggle["priority_over_ml"] is False


def test_gas_array_and_worker_vitals_pipelines_and_leakage_exclusion():
    gas_csv = EXPERIMENTAL_DATASETS[KAGGLE_GAS_SOURCE]["dataset_path"]
    vitals_csv = EXPERIMENTAL_DATASETS[KAGGLE_VITALS_SOURCE]["dataset_path"]
    assert gas_csv.exists()
    assert vitals_csv.exists()

    df_gas = pd.read_csv(gas_csv, nrows=250)
    prep_gas = prepare_gas_dataframe(df_gas)
    assert prep_gas.rows_clean > 0
    assert "time_seconds" not in prep_gas.feature_names
    assert "ch_16" in prep_gas.feature_names

    df_vitals = pd.read_csv(vitals_csv, nrows=250)
    prep_vitals = prepare_vitals_dataframe(df_vitals)
    assert prep_vitals.rows_clean > 0
    assert "Patient Number" not in prep_vitals.feature_names
    assert "Predicted Disease" not in prep_vitals.feature_names
    assert "Heart Rate Alert" not in prep_vitals.feature_names
    assert "heart_rate_bpm" in prep_vitals.feature_names
    assert "spo2_pct" in prep_vitals.feature_names

    gas_trained = train_kaggle_model(
        source_type=KAGGLE_GAS_SOURCE,
        n_estimators=50,
        contamination=0.02,
        random_state=42,
        max_rows=300,
        run_experiments=False,
        persist_artifacts=False,
    )
    assert gas_trained["summary"]["source_type"] == KAGGLE_GAS_SOURCE

    vitals_trained = train_kaggle_model(
        source_type=KAGGLE_VITALS_SOURCE,
        n_estimators=50,
        contamination=0.02,
        random_state=42,
        max_rows=300,
        run_experiments=False,
        persist_artifacts=False,
    )
    assert vitals_trained["summary"]["source_type"] == KAGGLE_VITALS_SOURCE

    vitals_expert = evaluate_expert_rules(
        source_type=KAGGLE_VITALS_SOURCE,
        raw_values={"Heart Rate (bpm)": 135, "Fall Detection": "Yes", "Heart Rate Alert": "ABNORMAL"},
        ml_prediction=-1,
    )
    assert vitals_expert["status"] == "REQUIERE_UMBRALES_VALIDADOS"
    assert vitals_expert["priority_over_ml"] is False
    assert "Fall Detection=Yes" in vitals_expert["normative_note"]


def test_modular_model_registry_and_honest_supervised_metrics():
    # Landslides no tiene etiquetas negativas supervisadas -> supervised_metrics_available debe ser False
    land_bench = benchmark_models_for_source(KAGGLE_SOURCE, max_rows=300)
    assert land_bench["has_reference_labels"] is False
    for m in land_bench["models"]:
        assert m["supervised_metrics_available"] is False

    # Signos vitales sí dispone de etiquetas clínicas de referencia independientes -> calcula Precision, Recall, F1, Accuracy y Matriz de Confusión
    vitals_bench = benchmark_models_for_source(KAGGLE_VITALS_SOURCE, max_rows=400)
    assert vitals_bench["has_reference_labels"] is True
    by_key = {m["model_key"]: m for m in vitals_bench["models"]}
    assert "IsolationForest" in by_key
    assert "LocalOutlierFactor" in by_key
    assert "RandomForest" in by_key
    assert "XGBoost_HistGB" in by_key
    assert by_key["RandomForest"]["supervised_metrics_available"] is True
    assert 0.0 <= by_key["RandomForest"]["f1_score"] <= 1.0
    assert "tn" in by_key["RandomForest"]["confusion_matrix"]

    api_bench = models_benchmark(source_type=KAGGLE_VITALS_SOURCE, refresh=False, _=None)
    assert "benchmark" in api_bench


def test_porco_mpu6050_and_sw1801p_isolation_forest_and_expert_rules():
    from models.preprocessing import PORCO_STRUCTURAL_SOURCE

    samples = [
        {
            "sensor_data_id": 100 + i,
            "mq7_co": 800 + i * 5,
            "mq135_aire": 200 + i * 4,
            "mpu6050_disponible": True,
            "aceleracion_x_g": 0.01 * i,
            "aceleracion_y_g": -0.02 * i,
            "aceleracion_z_g": 0.98,
            "giroscopio_x_dps": 0.5,
            "giroscopio_y_dps": -0.3,
            "giroscopio_z_dps": 0.1,
            "vibracion_detectada": 0,
        }
        for i in range(8)
    ]

    trained = train_sensor_profile(source_type=PORCO_STRUCTURAL_SOURCE, records=samples, n_estimators=50, contamination=0.05)
    assert trained["summary"]["source_type"] == PORCO_STRUCTURAL_SOURCE
    from services.prediction_service import analyze_records, load_model
    loaded_features = load_model(PORCO_STRUCTURAL_SOURCE).feature_names
    assert "sensor_data_id" not in loaded_features
    assert "aceleracion_x_g" in loaded_features
    assert "vibracion_detectada" in loaded_features

    res = analyze_records(
        source_type=PORCO_STRUCTURAL_SOURCE,
        records=samples + [
            {
                "sensor_data_id": 999,
                "aceleracion_x_g": 2.5,
                "aceleracion_y_g": -1.8,
                "aceleracion_z_g": 3.1,
                "giroscopio_x_dps": 120.0,
                "giroscopio_y_dps": -95.0,
                "giroscopio_z_dps": 80.0,
                "vibracion_detectada": 1,
                "mpu6050_disponible": True,
            }
        ],
        persist_history=False,
    )
    assert len(res) == 9
    assert res[-1]["expert_system"]["status"] == "CONDICION_DE_RIESGO"
    assert res[-1]["expert_system"]["matched_rules"][0]["rule_id"] == "ESP32_SW1801P_VIBRACION"


def test_porco_sensors_vitals_auto_initializes_model_and_analyzes():
    from models.preprocessing import PORCO_VITALS_SOURCE
    from services.prediction_service import analyze_records

    vitals_res = analyze_records(
        source_type=PORCO_VITALS_SOURCE,
        records=[
            {"bpm": 76.0, "spo2": 98.0},
            {"bpm": 145.0, "spo2": 84.0},
        ],
        persist_history=False,
    )
    assert len(vitals_res) == 2
    assert vitals_res[0]["source_type"] == PORCO_VITALS_SOURCE
    assert vitals_res[1]["expert_system"]["status"] == "CONDICION_DE_RIESGO"
