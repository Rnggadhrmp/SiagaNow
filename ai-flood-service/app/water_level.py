"""Fixed-camera calibration; water_surface boxes must label a thin waterline band."""
import math


def _number(value):
    if isinstance(value, bool) or not isinstance(value, (int, float, str)):
        raise ValueError('Expected numeric value')
    try:
        number = float(value)
    except OverflowError as exc:
        raise ValueError('Number out of range') from exc
    if not math.isfinite(number):
        raise ValueError('Expected finite value')
    return number


def gauge_tolerance(calibration):
    tolerance = _number(calibration.get('gauge_tolerance_px', 15))
    if tolerance < 0:
        raise ValueError('Gauge tolerance must be finite and non-negative')
    return tolerance


def measure(detections, calibration, minimum_confidence=0.7):
    required = ('bottom_y', 'top_y', 'min_cm', 'max_cm', 'gauge_x', 'width', 'height')
    try:
        tolerance = gauge_tolerance(calibration)
        c = {key: _number(calibration[key]) for key in required}
        if not calibration.get('id'):
            raise ValueError()
        if not (0 <= c['top_y'] < c['bottom_y'] < c['height'] and 0 <= c['gauge_x'] < c['width']
                and 0 <= c['min_cm'] < c['max_cm']):
            raise ValueError()
    except (AttributeError, KeyError, OverflowError, TypeError, ValueError):
        return None, None, None, 'CALIBRATION_NOT_CONFIGURED'
    try:
        minimum_confidence = _number(minimum_confidence)
        if not 0 <= minimum_confidence <= 1:
            raise ValueError()
    except (TypeError, ValueError):
        return None, None, None, 'CONFIDENCE_INVALID'
    valid = []
    for detection in detections:
        try:
            confidence = _number(detection['confidence'])
            if not isinstance(detection['bbox'], (tuple, list)):
                continue
            bbox = [_number(value) for value in detection['bbox']]
            if (detection['class_name'] in ('water_surface', 'staff_gauge') and len(bbox) == 4
                    and 0 <= confidence <= 1 and confidence >= minimum_confidence
                    and bbox[2] > bbox[0] and bbox[3] > bbox[1]):
                valid.append({**detection, 'confidence': confidence, 'bbox': bbox})
        except (KeyError, TypeError, ValueError):
            continue
    waters = [d for d in valid if d['class_name'] == 'water_surface']
    gauges = [d for d in valid if d['class_name'] == 'staff_gauge']
    if len(waters) != 1 or len(gauges) != 1:
        return None, None, None, 'REFERENCE_NOT_VISIBLE_OR_AMBIGUOUS'
    water, gauge = waters[0], gauges[0]
    gx1, gy1, gx2, gy2 = gauge['bbox']
    if not (gx1 <= c['gauge_x'] <= gx2 and abs(gy1-c['top_y']) <= tolerance
            and abs(gy2-c['bottom_y']) <= tolerance):
        return None, None, None, 'GAUGE_MOVED'
    x1, y1, x2, y2 = water['bbox']
    # Dataset contract: a narrow strip along the meniscus, not the entire water region.
    if not x1 <= c['gauge_x'] <= x2 or y2-y1 > 20:
        return None, None, None, 'INVALID_WATERLINE'
    y = (y1+y2)/2
    if not c['top_y'] <= y <= c['bottom_y']:
        return None, None, y, 'OUTSIDE_CALIBRATION'
    level = c['min_cm'] + (c['bottom_y']-y)/(c['bottom_y']-c['top_y'])*(c['max_cm']-c['min_cm'])
    return round(level, 3), min(water['confidence'], gauge['confidence']), y, None
