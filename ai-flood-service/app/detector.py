import json
import logging
import math
import os
from pathlib import Path


class Detector:
    def __init__(self):
        self.model = None
        self.status = 'MODEL_NOT_CONFIGURED'
        self.name = os.getenv('YOLO_MODEL_NAME', 'flood-waterline')
        self.version = os.getenv('YOLO_MODEL_VERSION', '')
        try:
            self.mapping = json.loads(os.getenv('YOLO_CLASS_MAPPING', '{"water_surface":"water_surface","staff_gauge":"staff_gauge"}'))
            if not isinstance(self.mapping, dict):
                raise ValueError()
        except (ValueError, TypeError):
            self.status = 'MODEL_CLASS_MAPPING_INVALID'
            return
        path = Path(os.getenv('YOLO_MODEL_PATH', 'models/flood.pt'))
        if not path.is_file():
            logging.getLogger(__name__).info('YOLO model is not configured at the configured path')
            return  # Never download generic weights or fabricate measurements.
        try:
            from ultralytics import YOLO
            self.model = YOLO(str(path))
            mapped = {self.mapping.get(name) for name in self.model.names.values()}
            if not {'water_surface', 'staff_gauge'}.issubset(mapped) or not self.version:
                self.model = None
                self.status = 'MODEL_CLASSES_OR_VERSION_INVALID'
            else:
                self.status = 'READY'
        except Exception:
            self.status = 'MODEL_LOAD_ERROR'
            logging.getLogger(__name__).exception('YOLO model failed to load')

    @staticmethod
    def normalized_box(values, width, height):
        try:
            x1, y1, x2, y2 = (float(value) for value in values)
            if not all(math.isfinite(value) for value in (x1, y1, x2, y2)):
                return None
            box = [max(0.0, min(x1, width)), max(0.0, min(y1, height)),
                   max(0.0, min(x2, width)), max(0.0, min(y2, height))]
            return box if box[2] > box[0] and box[3] > box[1] else None
        except (TypeError, ValueError):
            return None

    def infer(self, image):
        if self.model is None:
            return []
        result = self.model.predict(image, verbose=False, conf=0.1, max_det=30)[0]
        detections = []
        for box in result.boxes:
            name = self.mapping.get(result.names[int(box.cls.item())])
            confidence = float(box.conf.item())
            normalized = self.normalized_box(box.xyxy[0].tolist(), image.width, image.height)
            if name in ('water_surface', 'staff_gauge') and math.isfinite(confidence) and 0 <= confidence <= 1 and normalized:
                detections.append({'class_name': name, 'confidence': confidence, 'bbox': normalized})
        return detections
