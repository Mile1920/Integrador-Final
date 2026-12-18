# Servicio de Machine Learning — Empresa Minera Porco / Centro Minero Porco Illapa

Componente en Python (FastAPI + Scikit-learn) integrado vía API REST con Laravel.

## Estructura

- `api/main.py`, `api/routes.py`: API REST (`/health`, `/model/status`, `/analyze`, `/analyze/kaggle-sample`, `/train`, `/results`).
- `models/preprocessing.py`: Limpieza, validación y escalado independiente para el dataset experimental de Kaggle/NASA y para sensores propios de Porco Illapa.
- `models/isolation_forest.py`: Algoritmo no supervisado `IsolationForest` (`n_estimators=200`, `contamination=0.02`, `random_state=42`).
- `models/expert_system.py`: Motor de reglas IF-THEN determinísticas separado del modelo ML (sin inventar umbrales normativos).
- `services/prediction_service.py`, `services/anomaly_service.py`: Entrenamiento, inferencia, explicabilidad por desviación robusta e historial.
- `datasets/Global_Landslide_Catalog_Export.csv`: Exportación del NASA Global Landslide Catalog (fuente referenciada por `pratul007` en Kaggle).
- `outputs/`: Reporte de inspección, métricas experimentales y artefactos `.joblib`.

## Entrenamiento inicial

```bash
cd machine_learning
python inspect_dataset.py
python train_kaggle.py --n-estimators 200 --contamination 0.02 --random-state 42
```

## Ejecución de la API

```bash
cd machine_learning
uvicorn api.main:app --host 127.0.0.1 --port 8001 --reload
```

## Pruebas unitarias y de API (Python)

```bash
cd machine_learning
pytest -v
```
