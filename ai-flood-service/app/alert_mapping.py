"""Laravel owns thresholds and temporal filtering; Python never declares Normal."""


def ingest_payload(claims, reference, observed_at, detector, detections, measurement, latency):
    level, confidence, waterline, reason = measurement
    return {
        'camera_source_id': claims['camera_source_id'], 'session_id': claims['session_id'],
        'external_reference': reference, 'observed_at': observed_at, 'risk_status': 'unknown',
        'is_simulation': True, 'water_level_cm': level, 'confidence': confidence,
        'model_name': detector.name, 'model_version': detector.version or None,
        'detection_metadata': {'calibration_id': claims['calibration'].get('id'), 'reason': reason,
                               'detections': detections, 'waterline_y': waterline, 'latency_ms': latency},
    }
