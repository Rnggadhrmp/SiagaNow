# SiagaNow AI / YOLO / computer-vision task

Read `AGENTS.md`, `SIAGANOW_CONTEXT.md`, and implementation records.

Task: [DESCRIBE MODEL / INFERENCE / CAMERA INTEGRATION]
Available evidence/data: [MODEL, DATASET, VIDEO, HARDWARE, CALIBRATION]
Out of scope: [LIST]

Before editing:
- Locate model weights/config, preprocessing, inference, postprocessing, confidence handling, thresholds, camera capture, and UI/API integration.
- Identify the model/version and actual supported classes.
- Trace frame -> preprocessing -> inference -> postprocessing -> decision -> UI/API.
- Identify whether current behavior is simulation, prototype, or validated.

Strict accuracy rules:
- Never invent model accuracy, confidence threshold, water-level threshold, precision/recall, latency, or field-validation results.
- Do not equate model confidence with flood severity or an official hazard level.
- Do not create or change warning thresholds without a documented requirement and supporting calibration evidence.
- If data/equipment is missing, preserve the current behavior and report what is unverified.
- Clearly separate demonstration/simulation behavior from validated real-world detection.
- Do not claim operational readiness for public-safety use without appropriate validation.
- Handle camera permission, unavailable camera, lifecycle, frame disposal, and user privacy.
- Do not store or upload frames unless explicitly required and authorized.

After changes, test known positive, negative, boundary, unavailable-camera, and error cases where test assets exist. Document the exact dataset/hardware used and limitations. Never fabricate test results.