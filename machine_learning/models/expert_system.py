from __future__ import annotations

from typing import Any


# Umbrales operativos ya presentes en Esp32SensorController.php (no inventados).
EXISTING_ESP32_GAS_THRESHOLDS = {
    "mq7_co_high": 2200,
    "mq7_co_critical": 2600,
    "mq135_air_high": 2850,
    "mq135_air_critical": 3200,
    "source": "Reglas operativas ya configuradas en Esp32SensorController.php (sujetas a validación técnica/normativa)",
}


def evaluate_expert_rules(
    source_type: str,
    raw_values: dict[str, Any],
    ml_prediction: int,
    validated_rules: list[dict[str, Any]] | None = None,
) -> dict[str, Any]:
    """
    Evalúa reglas determinísticas IF-THEN separadas de Machine Learning.
    Regla clave:
      - No inventar umbrales normativos cuando no existan reglas validadas por especialistas.
      - Una anomalía estadística de ML (prediction == -1) NO equivale por sí sola a un derrumbe o accidente.
      - Las alertas basadas en umbrales validados tienen prioridad sobre el resultado estadístico.
    """
    matched_rules: list[dict[str, Any]] = []
    highest_status = "NO_EVALUADO"
    attention_level = "informativo"
    priority_over_ml = False
    normative_note = ""

    # 1. Reglas IF-THEN configuradas explícitamente desde el proyecto actual (gases ESP32 + MPU/SW-1801P)
    if source_type == "porco_sensors_gases":
        mq7 = _to_float(raw_values.get("mq7_co"))
        mq135 = _to_float(raw_values.get("mq135_aire"))
        alerta_hw = bool(raw_values.get("alerta", False))
        vib_raw = raw_values.get("vibracion_detectada")
        vibracion = bool(vib_raw) if vib_raw is not None else False

        if mq7 is None and mq135 is None and not alerta_hw and not vibracion:
            highest_status = "DATOS_INSUFICIENTES"
            normative_note = "Faltan lecturas mq7_co o mq135_aire para evaluar reglas de gases ESP32."
        else:
            normative_note = EXISTING_ESP32_GAS_THRESHOLDS["source"]
            if (
                (mq7 is not None and mq7 > EXISTING_ESP32_GAS_THRESHOLDS["mq7_co_critical"])
                or (mq135 is not None and mq135 > EXISTING_ESP32_GAS_THRESHOLDS["mq135_air_critical"])
            ):
                highest_status = "CONDICION_DE_RIESGO"
                attention_level = "critico"
                priority_over_ml = True
                matched_rules.append(
                    {
                        "rule_id": "ESP32_GAS_CRITICO",
                        "action": "GENERAR_ALERTA",
                        "reason": "Lectura supera umbral crítico configurado en Esp32SensorController (MQ-7 > 2600 o MQ-135 > 3200).",
                        "source": normative_note,
                    }
                )
            elif (
                alerta_hw
                or vibracion
                or (mq7 is not None and mq7 > EXISTING_ESP32_GAS_THRESHOLDS["mq7_co_high"])
                or (mq135 is not None and mq135 > EXISTING_ESP32_GAS_THRESHOLDS["mq135_air_high"])
            ):
                highest_status = "CONDICION_DE_RIESGO"
                attention_level = "alto"
                priority_over_ml = True
                if vibracion:
                    matched_rules.append(
                        {
                            "rule_id": "ESP32_SW1801P_VIBRACION",
                            "action": "GENERAR_ALERTA",
                            "reason": "Sensor SW-1801P detectó vibración operativa (no constituye diagnóstico de estabilidad estructural).",
                            "source": "Regla operativa SW-1801P en Esp32TelemetryService.php",
                        }
                    )
                if alerta_hw or (mq7 is not None and mq7 > EXISTING_ESP32_GAS_THRESHOLDS["mq7_co_high"]) or (mq135 is not None and mq135 > EXISTING_ESP32_GAS_THRESHOLDS["mq135_air_high"]):
                    matched_rules.append(
                        {
                            "rule_id": "ESP32_GAS_ELEVADO",
                            "action": "GENERAR_ALERTA",
                            "reason": "Lectura supera umbral elevado configurado en Esp32SensorController (MQ-7 > 2200 o MQ-135 > 2850 o bandera alerta).",
                            "source": normative_note,
                        }
                    )
            else:
                highest_status = "DENTRO_DE_RANGO_OPERATIVO"
                attention_level = "revision_ml" if ml_prediction == -1 else "normal"
                priority_over_ml = True
                matched_rules.append(
                    {
                        "rule_id": "ESP32_GAS_OPERATIVO",
                        "action": "SEGUIMIENTO_ESTADISTICO" if ml_prediction == -1 else "NINGUNA",
                        "reason": "Dentro de los umbrales operativos configurados para ESP32.",
                        "source": normative_note,
                    }
                )

    # 1c. Reglas IF-THEN para movimiento (MPU-6050) y vibración (SW-1801P)
    elif source_type == "porco_sensors_structural":
        vib_raw = raw_values.get("vibracion_detectada")
        vibracion = bool(vib_raw) if vib_raw is not None else False
        mpu_disp = raw_values.get("mpu6050_disponible")
        normative_note = "Telemetría inercial MPU-6050 y vibración SW-1801P (no constituye diagnóstico de estabilidad estructural)."
        if vib_raw is None and mpu_disp is None:
            highest_status = "DATOS_INSUFICIENTES"
        elif vibracion:
            highest_status = "CONDICION_DE_RIESGO"
            attention_level = "alto"
            priority_over_ml = True
            matched_rules.append(
                {
                    "rule_id": "ESP32_SW1801P_VIBRACION",
                    "action": "GENERAR_ALERTA",
                    "reason": "Sensor SW-1801P detectó vibración operativa; requiere verificación en galería.",
                    "source": normative_note,
                }
            )
        else:
            highest_status = "DENTRO_DE_RANGO_OPERATIVO"
            attention_level = "revision_ml" if ml_prediction == -1 else "normal"
            priority_over_ml = True
            matched_rules.append(
                {
                    "rule_id": "ESP32_MPU_SW_OPERATIVO",
                    "action": "SEGUIMIENTO_ESTADISTICO" if ml_prediction == -1 else "NINGUNA",
                    "reason": "Sin vibración detectada en SW-1801P.",
                    "source": normative_note,
                }
            )

    # 1b. Reglas IF-THEN para signos vitales reales del ESP32 N.º 2 (MAX30102)
    elif source_type == "porco_sensors_vitals":
        bpm = _to_float(raw_values.get("bpm"))
        spo2 = _to_float(raw_values.get("spo2"))
        if bpm is None and spo2 is None:
            highest_status = "DATOS_INSUFICIENTES"
            normative_note = "Faltan lecturas válidas de bpm o spo2 para evaluar signos vitales."
        else:
            normative_note = "Umbrales operativos configurados en config/esp32.php (BPM 50-120, SpO2 >= 90%)."
            if (bpm is not None and (bpm < 40 or bpm > 150)) or (spo2 is not None and spo2 < 85):
                highest_status = "CONDICION_DE_RIESGO"
                attention_level = "critico"
                priority_over_ml = True
                matched_rules.append(
                    {
                        "rule_id": "ESP32_VITAL_CRITICO",
                        "action": "GENERAR_ALERTA",
                        "reason": "Signos vitales en rango crítico (BPM < 40 o > 150, o SpO2 < 85%).",
                        "source": normative_note,
                    }
                )
            elif (bpm is not None and (bpm < 50 or bpm > 120)) or (spo2 is not None and spo2 < 90):
                highest_status = "CONDICION_DE_RIESGO"
                attention_level = "alto"
                priority_over_ml = True
                matched_rules.append(
                    {
                        "rule_id": "ESP32_VITAL_ELEVADO",
                        "action": "GENERAR_ALERTA",
                        "reason": "Signos vitales fuera de rango operativo (BPM < 50 o > 120, o SpO2 < 90%).",
                        "source": normative_note,
                    }
                )
            else:
                highest_status = "DENTRO_DE_RANGO_OPERATIVO"
                attention_level = "revision_ml" if ml_prediction == -1 else "normal"
                priority_over_ml = True
                matched_rules.append(
                    {
                        "rule_id": "ESP32_VITAL_OPERATIVO",
                        "action": "SEGUIMIENTO_ESTADISTICO" if ml_prediction == -1 else "NINGUNA",
                        "reason": "Signos vitales dentro de los rangos operativos configurados.",
                        "source": normative_note,
                    }
                )

    # 2. Reglas personalizadas previamente validadas por especialistas (inyectables vía API/config)
    elif validated_rules:
        evaluated_any = False
        for rule in validated_rules:
            var_name = str(rule.get("variable", ""))
            op = str(rule.get("operator", ">"))
            threshold = _to_float(rule.get("threshold"))
            val = _to_float(raw_values.get(var_name))
            if not var_name or threshold is None or val is None:
                continue
            evaluated_any = True
            if _compare(val, op, threshold):
                highest_status = str(rule.get("status", "CONDICION_DE_RIESGO"))
                attention_level = str(rule.get("level", "alto"))
                priority_over_ml = True
                matched_rules.append(
                    {
                        "rule_id": str(rule.get("rule_id", f"RULE_{var_name}")),
                        "action": str(rule.get("action", "GENERAR_ALERTA")),
                        "reason": f"{var_name} ({val}) cumple condición validada ({op} {threshold}).",
                        "source": str(rule.get("normative_source", "Regla validada por especialista")),
                    }
                )
        if not evaluated_any:
            highest_status = "SIN_UMBRALES_VALIDADOS"
            attention_level = "revision_tecnica" if ml_prediction == -1 else "informativo"
            normative_note = "No hubo variables coincidentes con reglas validadas."
        elif not matched_rules:
            highest_status = "DENTRO_DE_UMBRALES_VALIDADOS"
            attention_level = "revision_estadistica" if ml_prediction == -1 else "normal"
            priority_over_ml = True
            normative_note = "Evaluado según reglas validadas proporcionadas."

    # 3. Datos experimentales externos o variables sin umbrales normativos definidos aún
    else:
        highest_status = "REQUIERE_UMBRALES_VALIDADOS"
        attention_level = "revision_tecnica" if ml_prediction == -1 else "informativo"
        priority_over_ml = False
        ref_flags: list[str] = []
        if source_type == "kaggle_worker_vitals":
            if str(raw_values.get("Fall Detection", "")).strip().lower() in {"yes", "true", "1"}:
                ref_flags.append("Fall Detection=Yes (etiqueta del dataset)")
            for alert_col in ("Heart Rate Alert", "SpO2 Level Alert", "Blood Pressure Alert", "Temperature Alert"):
                val = raw_values.get(alert_col)
                if isinstance(val, str) and val.strip().upper() == "ABNORMAL":
                    ref_flags.append(f"{alert_col}=ABNORMAL")
        ref_suffix = f" Referencias del dataset: {', '.join(ref_flags)}." if ref_flags else ""
        normative_note = (
            "No existen umbrales normativos validados cargados para esta fuente/variables; "
            "no se inventan límites de seguridad minera. Si ML detecta anomalía (-1), requiere revisión técnica."
            + ref_suffix
        )

    return {
        "status": highest_status,
        "attention_level": attention_level,
        "priority_over_ml": priority_over_ml,
        "matched_rules": matched_rules,
        "normative_note": normative_note,
        "statistical_only_warning": (
            "Observación estadística atípica detectada por IsolationForest; "
            "no constituye un derrumbe ni accidente confirmado."
            if ml_prediction == -1
            else None
        ),
    }


def _to_float(val: Any) -> float | None:
    if val is None or isinstance(val, bool):
        return None
    try:
        num = float(val)
        return num
    except (TypeError, ValueError):
        return None


def _compare(val: float, op: str, threshold: float) -> bool:
    if op == ">":
        return val > threshold
    if op == ">=":
        return val >= threshold
    if op == "<":
        return val < threshold
    if op == "<=":
        return val <= threshold
    if op == "==":
        return val == threshold
    return False
