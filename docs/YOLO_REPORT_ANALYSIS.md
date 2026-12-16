# YOLO analysis for user reports

## Current state

The repositories were audited on 16 November 2026. No YOLO weights (`.pt`/`.onnx`), training dataset, class map, training/inference script, or separate inference service was found. Existing camera flood detections are a separate feature and are not used as per-report image analysis. Therefore, no real detection result or supported disaster class is claimed yet.

Laravel now creates a `pending` `report_ai_analyses` record for each new API report, stores evidence on the existing private disk, and optionally dispatches image analysis on the `ai` queue. Only JPG/JPEG/PNG/WEBP evidence is sent; videos remain stored but are skipped by the current image service. If the service is disabled or incomplete, no job is dispatched and status stays pending. Service errors preserve the report and its evidence. Transient asynchronous failures can retry up to two total attempts. Terminal errors leave the analysis failed. A dispatched job that finds configuration unavailable records yolo_service_not_configured. A worker must consume the `ai` queue after an endpoint is configured.

Mobile history and report success show analysis and admin verification status. The admin report detail displays status, model/version, time, confidence, class, bounding box coordinates and protected image previews. The existing `reports.manage` permission gates verification. Verification does not change official report status or publish/send alerts. AI results are private to authorized admins; mobile receives only lifecycle and verification statuses.

## Configuration

Set these values in the Laravel environment only after deploying a compatible service:

```dotenv
YOLO_REPORT_ENABLED=true
YOLO_REPORT_URL=https://your-internal-yolo-service/analyze
YOLO_REPORT_TOKEN=replace-with-secret
```

Keep `YOLO_REPORT_ENABLED=false` until the endpoint is deployed and tested. Use a private HTTPS endpoint and a secret managed outside source control. Run a worker for AI jobs, for example `php artisan queue:work database --queue=ai --timeout=150 --tries=2`. The job carries its own 150-second timeout and two attempts. Install and verify PCNTL for Laravel worker timeouts, and give the process supervisor enough time to stop a running job. The sync driver runs inline without worker timeouts or retry scheduling.

Before enabling the worker, check effective retry visibility in seconds. Database, Redis and Beanstalkd require at least 180 seconds, including environment overrides for the respective `*_QUEUE_RETRY_AFTER` values. SQS requires queue-side visibility of at least 180 seconds, including settings applied per message. This leaves at least 30 seconds beyond the job timeout. The shipped setting is 180 seconds for the three configured drivers. Ensure expected retry delays and queue latency fit inside the ten-minute reconciliation grace, or review that grace before enabling recovery. Drain old AI workers before enabling the new code because older workers do not fence their writes.

## Execution and recovery

An attempt has a 120-second cooperative budget based on a monotonic clock, with the final 10 seconds reserved for finalization. Up to five supported images get at most 20 seconds each, including a connection timeout of at most 5 seconds. The remaining work budget can reduce either limit. The worker starts no new provider call with fewer than two work seconds left. File operations, response parsing and database persistence have cooperative checks or protected write boundaries, so OS-level worker deadlines still matter.

A conditional database update claims only a pending, unverified analysis, and provider calls run outside any job-created database transaction. Final state updates are fenced by the stored claim marker. Laravel's terminal callback can update only its own queue delivery. Provider transport errors, HTTP 408/429 and 5xx can return to pending for a retry. Invalid response, unsupported evidence and budget exhaustion are terminal without partial detections. Real worker timeouts use Laravel's fail-on-timeout behavior.

Schedule `reports:reconcile-ai-analysis` once a minute with overlap prevention. It terminalizes up to 100 existing claim markers per run after ten minutes without requeueing. The update rechecks the marker, age, lifecycle and verification state. Completed and human-reviewed analyses are protected. Legacy unmarked processing and initial pending dispatch recovery require separate review. Verify MySQL concurrency, supervisor termination and broker visibility in an authorized disposable rehearsal before enabling this workflow.

## Service request and response contract

Laravel sends one multipart `image` file with `report_id` and `evidence_index` fields. The image comes from private report storage and is not made public. A compatible service response has this shape (contract example only; it is not a detection result):

```json
{
  "model": {"name": "deployed-model-name", "version": "version-id"},
  "detections": [
    {"class_name": "class-from-trained-model", "confidence": 0.82,
     "bbox": {"x": 0.1, "y": 0.2, "width": 0.3, "height": 0.25}}
  ]
}
```

Each successful image response must include a model object with a name and version. Both values must be strings of at most 100 Unicode characters and cannot be blank, contain control characters, or equal the placeholder unknown after a case-insensitive whitespace check. Accepted values are stored as supplied. Metadata is compared exactly, including case and whitespace. Providers that omit either field must supply both before their responses can complete analysis, including responses with zero detections.

The first valid image response establishes the reported identity for the attempt. Missing or malformed metadata yields analysis_model_metadata_invalid. A different identity yields analysis_model_mismatch and stops further image requests. Both cases are terminal and discard accumulated detections while keeping the report and evidence. Matching metadata shows agreement among the provider's declarations. Verification of deployed weights and any provider-enforced version lock remain under IMP-08.02, with scientific validation under IMP-09.

Bounding boxes use normalized coordinates from 0 to 1. Confidence must be in the same range. The class name must come from the deployed model's trained labels; the integration does not define or translate class labels.

## Still required for real inference

- A validated YOLO model and versioned weights.
- Dataset provenance, labels, supported class list, and evaluation results for flood/water, landslide/debris, road blockage, or building damage. Only evaluated classes should be enabled.
- A secured, reachable inference endpoint implementing the contract, plus a queue worker and operational monitoring.
- Review of privacy/retention rules for sending uploaded evidence to that service.
- End-to-end test using a known, labeled image and admin verification. Until then, do not enable the integration and do not use it for alerts.

No early warning or official notification is emitted by this workflow. Any alert remains a separate action by authorized staff based on verified information.
