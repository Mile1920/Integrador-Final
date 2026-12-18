from __future__ import annotations

import hmac
import os
from typing import Any
from fastapi import APIRouter, Depends, Header, HTTPException, Query
from pydantic import BaseModel, Field

from models.model_registry import benchmark_models_for_source, load_saved_benchmarks, run_and_save_all_benchmarks
from models.preprocessing import (
    EXPERIMENTAL_SOURCES,
    KAGGLE_GAS_SOURCE,
    KAGGLE_SOURCE,
    KAGGLE_VITALS_SOURCE,
    PORCO_AMBIENT_SOURCE,
    PORCO_GASES_SOURCE,
    PORCO_VITALS_SOURCE,
    PORCO_STRUCTURAL_SOURCE,
    PORCO_VITALS_SOURCE,
)
from services.anomaly_service import analyze_kaggle_sample
from services.prediction_service import (
    analyze_records,
    get_history,
    get_model_status,
    train_kaggle_model,
    train_sensor_profile,
)

router = APIRouter()

ALLOWED_SOURCES = {
    KAGGLE_SOURCE,
    KAGGLE_GAS_SOURCE,
    KAGGLE_VITALS_SOURCE,
    PORCO_GASES_SOURCE,
    PORCO_VITALS_SOURCE,
    PORCO_STRUCTURAL_SOURCE,
    PORCO_AMBIENT_SOURCE,
}


def verify_api_key(x_ml_api_key: str | None = Header(default=None, alias="X-ML-API-KEY")) -> None:
    expected = os.getenv("ML_API_KEY", "").strip()
    if expected:
        if not x_ml_api_key or not hmac.compare_digest(expected, x_ml_api_key):
            raise HTTPException(status_code=401, detail="API Key de Machine Learning inválida o ausente.")


def verify_admin_training(
    x_ml_admin_token: str | None = Header(default=None, alias="X-ML-ADMIN-TOKEN"),
    x_user_role: str | None = Header(default=None, alias="X-USER-ROLE"),
) -> None:
    expected = os.getenv("ML_ADMIN_TOKEN", "").strip()
    if expected:
        if not x_ml_admin_token or not hmac.compare_digest(expected, x_ml_admin_token):
            raise HTTPException(status_code=403, detail="Token administrativo inválido para entrenamiento.")
    if x_user_role is not None and x_user_role != "administrador-principal":
        raise HTTPException(status_code=403, detail="Solo el administrador-principal puede entrenar modelos.")


class AnalyzeRequest(BaseModel):
    source_type: str = Field(default=KAGGLE_SOURCE)
    records: list[dict[str, Any]] = Field(min_length=1, max_length=200)
    area_id: int | None = None
    area_name: str | None = None
    validated_rules: list[dict[str, Any]] | None = None
    persist_history: bool = True


class KaggleSampleRequest(BaseModel):
    source_type: str = Field(default=KAGGLE_SOURCE)
    limit: int = Field(default=20, ge=1, le=200)
    offset: int = Field(default=0, ge=0)


class TrainRequest(BaseModel):
    source_type: str = Field(default=KAGGLE_SOURCE)
    n_estimators: int = Field(default=200, ge=10, le=1000)
    contamination: float = Field(default=0.02, gt=0.0, le=0.5)
    random_state: int = Field(default=42, ge=0)
    records: list[dict[str, Any]] | None = None
    allowed_features: list[str] | None = None


@router.get("/health")
def health() -> dict[str, Any]:
    status = get_model_status()
    kaggle_ready = bool(status["models"].get(KAGGLE_SOURCE, {}).get("trained"))
    return {
        "status": "ok",
        "service": "mina-porco-ml-api",
        "algorithm": "IsolationForest",
        "kaggle_model_ready": kaggle_ready,
    }


@router.get("/model/status")
def model_status(_: None = Depends(verify_api_key)) -> dict[str, Any]:
    return get_model_status()


@router.get("/models/benchmark")
def models_benchmark(
    source_type: str | None = Query(default=None),
    refresh: bool = Query(default=False),
    _: None = Depends(verify_api_key),
) -> dict[str, Any]:
    if refresh:
        data = run_and_save_all_benchmarks(max_rows=2500)
    else:
        data = load_saved_benchmarks()
    if source_type:
        if source_type not in EXPERIMENTAL_SOURCES:
            raise HTTPException(status_code=422, detail=f"Fuente no soportada para benchmark: {source_type}")
        return {
            "generated_at": data.get("generated_at"),
            "catalog": data.get("catalog", []),
            "benchmark": data.get("benchmarks_by_source", {}).get(source_type)
            or benchmark_models_for_source(source_type, max_rows=2500),
        }
    return data


@router.get("/results")
def results(
    source_type: str | None = Query(default=None),
    limit: int = Query(default=50, ge=1, le=500),
    _: None = Depends(verify_api_key),
) -> dict[str, Any]:
    if source_type and source_type not in ALLOWED_SOURCES:
        raise HTTPException(status_code=422, detail=f"Fuente no permitida: {source_type}")
    items = get_history(source_type=source_type, limit=limit)
    return {
        "total": len(items),
        "source_type": source_type,
        "results": items,
    }


@router.post("/analyze")
def analyze(
    payload: AnalyzeRequest,
    _: None = Depends(verify_api_key),
) -> dict[str, Any]:
    if payload.source_type not in ALLOWED_SOURCES:
        raise HTTPException(status_code=422, detail=f"Fuente no soportada: {payload.source_type}")
    try:
        analyzed = analyze_records(
            source_type=payload.source_type,
            records=payload.records,
            area_id=payload.area_id,
            area_name=payload.area_name,
            validated_rules=payload.validated_rules,
            persist_history=payload.persist_history,
        )
    except FileNotFoundError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc

    anomalies = sum(1 for item in analyzed if item["ml_prediction"] == -1)
    return {
        "success": True,
        "source_type": payload.source_type,
        "total_analyzed": len(analyzed),
        "normal_count": len(analyzed) - anomalies,
        "anomaly_count": anomalies,
        "results": analyzed,
    }


@router.post("/analyze/kaggle-sample")
def analyze_kaggle(
    payload: KaggleSampleRequest,
    _: None = Depends(verify_api_key),
) -> dict[str, Any]:
    if payload.source_type not in EXPERIMENTAL_SOURCES:
        raise HTTPException(status_code=422, detail=f"Fuente experimental no soportada: {payload.source_type}")
    try:
        analyzed = analyze_kaggle_sample(
            limit=payload.limit,
            offset=payload.offset,
            source_type=payload.source_type,
        )
    except FileNotFoundError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc

    anomalies = sum(1 for item in analyzed if item["ml_prediction"] == -1)
    return {
        "success": True,
        "source_type": payload.source_type,
        "origin_scope": "kaggle_experimental",
        "total_analyzed": len(analyzed),
        "normal_count": len(analyzed) - anomalies,
        "anomaly_count": anomalies,
        "results": analyzed,
    }


@router.post("/train")
def train(
    payload: TrainRequest,
    _: None = Depends(verify_api_key),
    __: None = Depends(verify_admin_training),
) -> dict[str, Any]:
    if payload.source_type not in ALLOWED_SOURCES:
        raise HTTPException(status_code=422, detail=f"Fuente no soportada: {payload.source_type}")

    try:
        if payload.source_type in EXPERIMENTAL_SOURCES:
            trained = train_kaggle_model(
                n_estimators=payload.n_estimators,
                contamination=payload.contamination,
                random_state=payload.random_state,
                source_type=payload.source_type,
            )
        else:
            if not payload.records:
                raise ValueError("Se requieren registros reales de sensores para entrenar un perfil de Porco Illapa.")
            trained = train_sensor_profile(
                source_type=payload.source_type,
                records=payload.records,
                n_estimators=payload.n_estimators,
                contamination=payload.contamination,
                random_state=payload.random_state,
                allowed_features=payload.allowed_features,
            )
    except FileNotFoundError as exc:
        raise HTTPException(status_code=404, detail=str(exc)) from exc
    except ValueError as exc:
        raise HTTPException(status_code=422, detail=str(exc)) from exc

    return {"success": True, **trained}
